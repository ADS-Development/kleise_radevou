<?php

use App\Application\Clock;
use App\Billing\BillingProviderFailed;
use App\Billing\NoticeKind;
use App\Billing\PaidInvoice;
use App\Models\User;
use App\OwnDomain\DomainSubscriptions;
use App\OwnDomain\OwnDomains;
use App\Platform\AccountClose;
use App\Platform\OwnerClose;
use App\Tenancy\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\FakeBillingProvider;
use Tests\Support\FixedClock;
use Tests\Support\SeamLog;
use Tests\TestCase;

pest()->use(RefreshDatabase::class);

/*
 * The one thing charged for while the product is free: a business buying its own domain, what every
 * turn of that payment does to the domain, and that none of them touches the account.
 */

beforeEach(function () {
    $this->withoutVite();
    config(['own_domains.provider' => 'local', 'billing.plans_sold' => false]);
    app()->instance(Clock::class, FixedClock::at('2026-10-01 09:00'));
    $this->log = new SeamLog;
    app()->instance(LoggerInterface::class, $this->log);
    seedDemo();
    $this->tenant = Tenant::query()->where('slug', 'luna')->sole();
    DB::insert("insert into own_domains (tenant_id, host, status, provider_ref) values (?, 'www.luna.gr', 'live', 'ref-1')", [$this->tenant->id]);
});

/**
 * @return TestResponse<Response>
 */
function payDomain(TestCase $test, string $path = '/buy', string $email = 'owner@luna.example'): TestResponse
{
    return $test->actingAs(User::query()->where('email', $email)->sole())->post(tenantUrl('luna', '/admin/settings/domain'.$path));
}

function hearDomain(TestCase $test, string $event, NoticeKind $kind, string $status, string $subscription = 'sub_domain', string $customer = 'cus_fake_1'): void
{
    billingFake()->script(billingSnapshot($subscription, $customer, $status, ['price_domain_test']));
    deliverBillingNotice($test, FakeBillingProvider::notice($event, $kind, $customer, $subscription))->assertOk();
}

/** @return array<array-key, mixed> */
function accountColumns(): array
{
    return (array) DB::selectOne("select status, subscription_state, entitlements, plan_ref, grace_ends_at, trial_ends_at, closing_at from tenants where slug = 'luna'");
}

function domainServes(): bool
{
    return app(OwnDomains::class)->officialOf('luna') !== null;
}

it('sells the domain and takes the card on the provider\'s page, and only the notification switches it on', function () {
    expect(domainServes())->toBeFalse();
    payDomain($this)->assertRedirectContains('fake_checkout=cus_fake_1');
    $asked = billingFake()->asked[0][1];

    expect($asked)->toMatchArray(['plan' => 'own_domain', 'price' => 'price_domain_test', 'customer' => null, 'email' => 'owner@luna.example', 'success' => tenantUrl('luna', '/admin/settings/domain')])
        ->and(domainServes())->toBeFalse();

    // A second press goes to the same page rather than to a second payment.
    payDomain($this)->assertRedirectContains('fake_checkout=cus_fake_1');
    expect(array_filter(billingFake()->asked, fn (array $question): bool => $question[0] === 'startCheckout'))->toHaveCount(1);

    hearDomain($this, 'evt_1', NoticeKind::CheckoutCompleted, 'active');
    expect(domainServes())->toBeTrue()->and(DB::table('subscriptions')->exists())->toBeFalse();

    payDomain($this)->assertRedirect(tenantUrl('luna', '/admin/settings/domain'))->assertSessionHas('flash.message', __('admin/domain.billing.refusals.running'));
    payDomain($this, '/payment')->assertRedirect('https://billing.test/portal/cus_fake_1');
});

it('leaves the account as it is through a failed card, the end of its grace, a recovery and a cancellation', function () {
    payDomain($this);
    $account = accountColumns();
    hearDomain($this, 'evt_1', NoticeKind::CheckoutCompleted, 'active');

    hearDomain($this, 'evt_2', NoticeKind::ChargeFailed, 'past_due');
    expect(domainServes())->toBeTrue()
        ->and(DB::scalar("select grace_ends_at = '2026-10-08 09:00:00+00'::timestamptz from own_domain_subscriptions"))->toBeTrue();

    // A second failure inside the grace does not lengthen it.
    app()->instance(Clock::class, FixedClock::at('2026-10-05 09:00'));
    hearDomain($this, 'evt_3', NoticeKind::ChargeFailed, 'past_due');
    Artisan::call('domains:check');
    expect(domainServes())->toBeTrue();

    app()->instance(Clock::class, FixedClock::at('2026-10-08 09:00'));
    Artisan::call('domains:check');
    Artisan::call('billing:lapse');
    expect(domainServes())->toBeFalse();

    // Nor does one after it.
    hearDomain($this, 'evt_4', NoticeKind::ChargeFailed, 'past_due');
    expect(domainServes())->toBeFalse();

    hearDomain($this, 'evt_5', NoticeKind::ChargeSucceeded, 'active');
    expect(domainServes())->toBeTrue();

    hearDomain($this, 'evt_6', NoticeKind::SubscriptionDeleted, 'canceled');
    expect(domainServes())->toBeFalse()->and(accountColumns())->toBe($account);

    app()->instance(Clock::class, FixedClock::at('2026-12-20 09:00'));
    Artisan::call('billing:lapse');
    Artisan::call('retention:sweep');
    expect(accountColumns())->toBe($account);
});

it('is bought again after it ended, and a late word of the old one changes nothing', function () {
    payDomain($this);
    hearDomain($this, 'evt_1', NoticeKind::CheckoutCompleted, 'active');
    hearDomain($this, 'evt_2', NoticeKind::SubscriptionDeleted, 'canceled');
    payDomain($this)->assertRedirectContains('fake_checkout=cus_fake_1');
    hearDomain($this, 'evt_3', NoticeKind::SubscriptionChanged, 'active', 'sub_second');
    expect(domainServes())->toBeTrue();
    hearDomain($this, 'evt_4', NoticeKind::SubscriptionDeleted, 'canceled');
    expect(domainServes())->toBeTrue()->and(DB::table('own_domain_subscriptions')->value('provider_subscription_id'))->toBe('sub_second');
});

it('keeps an open checkout when the old subscription is heard of again', function () {
    payDomain($this);
    hearDomain($this, 'evt_1', NoticeKind::CheckoutCompleted, 'active');
    hearDomain($this, 'evt_2', NoticeKind::SubscriptionDeleted, 'canceled');
    payDomain($this);
    hearDomain($this, 'evt_3', NoticeKind::SubscriptionChanged, 'canceled');
    expect(DB::table('own_domain_subscriptions')->value('checkout_url'))->not->toBeNull();
});

it('says so when a business pays twice, and keeps the first', function () {
    payDomain($this);
    hearDomain($this, 'evt_1', NoticeKind::CheckoutCompleted, 'active');
    hearDomain($this, 'evt_2', NoticeKind::CheckoutCompleted, 'active', 'sub_second');
    expect(DB::table('own_domain_subscriptions')->value('provider_subscription_id'))->toBe('sub_domain')
        ->and(array_column($this->log->records, 'message'))->toContain(DomainSubscriptions::SECOND);
});

it('records each payment for the ERP under the domain\'s name', function () {
    payDomain($this);
    billingFake()->invoices['evt_1'] = new PaidInvoice('in_1', 'NO-1', 'Luna IKE', 'owner@luna.example', 'EL123456789', ['Ermou 10'], 'price_domain_test', new DateTimeImmutable('2026-10-01', new DateTimeZone('UTC')), new DateTimeImmutable('2026-11-01', new DateTimeZone('UTC')), 'EUR', 2500, 600, 3100, 3100, new DateTimeImmutable('2026-10-01', new DateTimeZone('UTC')), true);
    hearDomain($this, 'evt_1', NoticeKind::ChargeSucceeded, 'active');
    expect((array) DB::table('subscription_payments')->select('tenant_id', 'plan', 'tax_id', 'total_minor')->sole())
        ->toBe(['tenant_id' => $this->tenant->id, 'plan' => 'Own domain', 'tax_id' => 'EL123456789', 'total_minor' => 3100]);
});

it('is sold to an owner alone, and not where no price, no provider or the demo is', function (Closure $set) {
    $set();
    payDomain($this)->assertRedirect(tenantUrl('luna', '/admin/settings/domain'))->assertSessionHas('flash.message', __('admin/domain.billing.refusals.closed'));
    expect(billingFake()->asked)->toBe([]);
})->with([
    'no price' => [fn () => config(['own_domains.price_id' => ''])],
    'no way to add VAT' => [fn () => config(['own_domains.tax_rate' => ''])],
    'no provider of domains' => [fn () => config(['own_domains.provider' => ''])],
    'the demo' => [fn () => config(['site.demo_slug' => 'luna'])],
]);

it('refuses a manager and answers a provider that fails in words', function () {
    billingFake()->checkoutFails = BillingProviderFailed::unreachable('start a checkout', 'timeout');
    payDomain($this)->assertSessionHas('flash.message', __('admin/domain.billing.refusals.failed'));
    expect(DB::table('own_domain_subscriptions')->exists())->toBeFalse();
    payDomain($this, '/payment')->assertSessionHas('flash.message', __('admin/domain.billing.refusals.nothing'));

    DB::table('users')->where('email', 'owner@luna.example')->update(['role' => 'manager']);
    payDomain($this)->assertForbidden();
    payDomain($this, '/payment')->assertForbidden();
});

it('cancels the payment when the account closes, and one finished after that', function () {
    payDomain($this);
    hearDomain($this, 'evt_1', NoticeKind::CheckoutCompleted, 'active');
    app(AccountClose::class)->close($this->tenant, app(OwnerClose::class));
    expect(DB::table('own_domain_subscriptions')->value('status'))->toBe('canceled')->and(domainServes())->toBeFalse();

    hearDomain($this, 'evt_2', NoticeKind::CheckoutCompleted, 'active', 'sub_late');
    expect(billingFake()->asked)->toContain(['cancel', ['subscription' => 'sub_late']])
        ->and(DB::table('own_domain_subscriptions')->value('status'))->toBe('canceled')
        ->and(array_column($this->log->records, 'message'))->toContain(DomainSubscriptions::AFTER_CLOSE);
});

function giveTaxDetails(int $tenantId, ?string $taxId = '094014201', ?string $legalName = 'Luna Hair Ltd', string $country = 'GR'): void
{
    DB::table('business_details')->updateOrInsert(['tenant_id' => $tenantId], [
        'tax_id' => $taxId, 'country' => $country, 'legal_name' => $legalName, 'address_line' => 'Ermou 10', 'postal_code' => '10563', 'city' => 'Athens',
        'invoice_email' => 'books@luna.example', 'created_at' => '2026-10-01 08:00+00', 'updated_at' => '2026-10-01 08:00+00',
    ]);
}

/** @return list<string> */
function domainQuestions(): array
{
    return array_column(billingFake()->asked, 0);
}

it('hands the provider the tax details given at signup, so its page does not ask for them again', function () {
    giveTaxDetails($this->tenant->id);
    payDomain($this)->assertRedirectContains('fake_checkout=cus_fake_1');

    expect(billingFake()->asked[0])->toBe(['identify', ['customer' => null, 'email' => 'books@luna.example', 'name' => 'Luna Hair Ltd', 'vat' => 'EL094014201']])
        ->and(billingFake()->asked[1][1])->toMatchArray(['customer' => 'cus_fake_1', 'email' => 'books@luna.example', 'identified' => true]);
});

it('leaves the provider\'s page to ask where the details are not whole, are not of the EU, or are refused', function (?string $taxId, ?string $legalName, string $country, bool $refused, array $questions) {
    giveTaxDetails($this->tenant->id, $taxId, $legalName, $country);
    billingFake()->taxNumberRefused = $refused;
    payDomain($this)->assertRedirectContains('fake_checkout=cus_fake_1');

    expect(domainQuestions())->toBe($questions)
        ->and(billingFake()->asked[count($questions) - 1][1])->not->toHaveKey('identified')
        ->and(in_array(DomainSubscriptions::NUMBER_REFUSED, array_column($this->log->records, 'message'), true))->toBe($refused);
})->with([
    'no number' => [null, 'Luna Hair Ltd', 'GR', false, ['startCheckout']],
    'no legal name' => ['094014201', null, 'GR', false, ['startCheckout']],
    'a number from outside the EU' => ['094014201', 'Luna Hair Ltd', 'GB', false, ['startCheckout']],
    'a number the provider refuses' => ['094014201', 'Luna Hair Ltd', 'GR', true, ['identify', 'startCheckout']],
]);

it('closes an open checkout and opens another once the owner corrects the tax details', function () {
    giveTaxDetails($this->tenant->id);
    payDomain($this);
    payDomain($this);
    expect(domainQuestions())->toBe(['identify', 'startCheckout']);

    giveTaxDetails($this->tenant->id, '090000045');
    payDomain($this)->assertRedirectContains('fake_checkout=cus_fake_1');
    expect(domainQuestions())->toBe(['identify', 'startCheckout', 'expireCheckout', 'identify', 'startCheckout'])
        ->and(billingFake()->asked[2][1])->toBe(['session' => 'cs_fake_1'])
        ->and(billingFake()->asked[3][1])->toMatchArray(['customer' => 'cus_fake_1', 'vat' => 'EL090000045'])
        ->and(DB::table('own_domain_subscriptions')->value('checkout_session_id'))->toBe('cs_fake_2');
});

it('hands out the same checkout when the provider will not close it, so two are never open', function () {
    payDomain($this);
    giveTaxDetails($this->tenant->id);
    billingFake()->expireFails = BillingProviderFailed::refused('expire a checkout', 400, 'none', 'Only open sessions can be expired.');
    payDomain($this)->assertRedirectContains('fake_checkout=cus_fake_1');
    expect(domainQuestions())->toBe(['startCheckout', 'expireCheckout'])
        ->and(DB::table('own_domain_subscriptions')->value('checkout_session_id'))->toBe('cs_fake_1');
});
