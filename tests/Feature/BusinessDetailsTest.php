<?php

use App\Application\Clock;
use App\Application\Notification\PlatformMessenger;
use App\Application\Registry\BusinessRegistry;
use App\Application\Registry\RegistryAnswer;
use App\Console\Commands\CheckBusinessesCommand;
use App\Jobs\CheckBusiness;
use App\Models\User;
use App\Retention\TenantExport;
use App\Site\SiteLanguage;
use App\Tenancy\BusinessDetails;
use App\Tenancy\BusinessRecords;
use App\Tenancy\MarketingConsent;
use App\Tenancy\MarketingList;
use App\Tenancy\TaxNumber;
use App\Tenancy\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\Jobs\FakeJob;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\FakeBusinessRegistry;
use Tests\Support\FixedClock;
use Tests\Support\RecordingPlatformMessages;
use Tests\TestCase;

pest()->use(RefreshDatabase::class);

/*
 * Who a business is to the tax office, from the signup's box to the owner's screen: the number
 * kept with the reservation, the registry asked only once the owner's email is confirmed, its
 * answer written over nothing the owner wrote and over no newer number, the owner's own screen,
 * the daily command, and the platform's news with the link that stops them.
 */

beforeEach(function () {
    $this->withoutVite();
    app()->instance(Clock::class, FixedClock::at('2026-10-09 09:00'));
});

function businessRegistry(?RegistryAnswer $answer, bool $on = true): FakeBusinessRegistry
{
    $registry = new FakeBusinessRegistry($answer, $on);
    app()->instance(BusinessRegistry::class, $registry);

    return $registry;
}

/** What business:check prints, the command having succeeded. */
function businessCheck(): string
{
    expect(Artisan::call('business:check'))->toBe(0);

    return trim(Artisan::output());
}

/** Luna as the demo builds it, with no details of its business. */
function businessLuna(?string $number = null): Tenant
{
    seedDemo();
    DB::table('business_details')->delete();
    $tenant = Tenant::query()->where('slug', 'luna')->sole();

    if ($number !== null) {
        businessSave($tenant, $number);
    }

    return $tenant;
}

/** @param  array<string, string|null>  $details */
function businessSave(Tenant $tenant, string $number, array $details = []): void
{
    app(BusinessRecords::class)->save($tenant, TaxNumber::tryFrom($number) ?? throw new LogicException('A test number that is none.'), $details);
}

function businessOf(Tenant $tenant): BusinessDetails
{
    return BusinessDetails::of($tenant) ?? throw new LogicException('The business has no row.');
}

function businessOwner(): User
{
    return User::query()->where('email', 'owner@luna.example')->sole();
}

/**
 * @param  array<string, mixed>  $body
 * @return TestResponse<Response>
 */
function businessPut(TestCase $test, string $path, array $body): TestResponse
{
    return $test->actingAs(businessOwner())->from(tenantUrl('luna', '/admin/settings/business'))->json('PUT', tenantUrl('luna', '/admin/settings/business'.$path), $body, ['X-Inertia' => 'true']);
}

/** @return array<string, string> */
function businessForm(string $number, string $name = ''): array
{
    return ['tax_id' => $number, 'legal_name' => $name, 'tax_office' => '', 'activity' => '', 'address_line' => '', 'postal_code' => '', 'city' => '', 'invoice_email' => ''];
}

it('keeps the signup\'s number with the reservation, asks the registry nothing until the email is confirmed, and then queues one check', function () {
    Queue::fake([CheckBusiness::class]);
    $seam = new RecordingPlatformMessages;
    app()->instance(PlatformMessenger::class, $seam);

    $this->post(centralUrl('/en/signup'), signupForm(['tax_id' => 'EL 094 014 201']))->assertRedirect(centralUrl('/en/signup/luna/pending'));
    $tenant = Tenant::query()->where('slug', 'luna')->sole();

    expect(businessOf($tenant)->taxId)->toBe('094014201')->and(businessOf($tenant)->country)->toBe('GR')->and(businessOf($tenant)->lookupState)->toBeNull();
    Queue::assertNothingPushed();

    $token = substr($seam->lastLink(), -64);
    $this->get(centralUrl('/en/signup/verify/'.$token));
    Queue::assertPushed(CheckBusiness::class, fn (CheckBusiness $job): bool => $job->tenantId === $tenant->id);
})->after(fn () => DB::statement('drop schema if exists tenant_luna cascade'));

it('refuses a signup whose tax number is {typed}, on the field, and reserves nothing', function (string $typed, string $key) {
    $this->from(centralUrl('/en/signup'))->post(centralUrl('/en/signup'), signupForm(['tax_id' => $typed]))->assertSessionHasErrors(['tax_id' => signupSentence($key)]);

    expect(DB::table('tenants')->where('slug', 'luna')->exists())->toBeFalse();
})->with(['missing' => ['', 'errors.tax_id_missing'], 'wrong' => ['094014202', 'errors.tax_id']]);

it('puts on the news the owner who ticked the box and nobody who did not', function (string $ticked, bool $asked) {
    app()->instance(PlatformMessenger::class, new RecordingPlatformMessages);
    $this->post(centralUrl('/en/signup'), signupForm(['marketing' => $ticked]))->assertRedirect();
    $owner = User::query()->where('email', 'owner@luna.example')->sole();

    expect(app(MarketingList::class)->holds($owner->id))->toBe($asked)
        ->and(DB::table('users')->where('id', $owner->id)->value('marketing_consent_version'))->toBe($asked ? (new MarketingConsent)->version : null)
        // Not before the email is confirmed.
        ->and(app(MarketingList::class)->count())->toBe(0);
})->with(['ticked' => ['1', true], 'left alone' => ['', false]]);

it('fills what the owner left empty and nothing they wrote', function () {
    businessRegistry(FakeBusinessRegistry::salon());
    $tenant = businessLuna();
    businessSave($tenant, '094014201', ['legal_name' => 'Luna', 'city' => 'Athens']);

    CheckBusiness::dispatchSync($tenant->id);
    $read = businessOf($tenant);

    expect($read->legalName)->toBe('Luna')->and($read->city)->toBe('Athens')
        ->and($read->taxOffice)->toBe('CHALANDRIOU')->and($read->postalCode)->toBe('15234')
        ->and($read->lookupState)->toBe(BusinessDetails::FOUND)->and($read->active)->toBeTrue()->and($read->activityCodes)->toBe(['96211000'])
        ->and($read->checkedAt)->toEqual(instantAt('2026-10-09 09:00'))->and($read->lookups)->toBe(1);
});

it('keeps an unknown number as one not found, with no time of confirmation', function () {
    businessRegistry(new RegistryAnswer(null));
    $tenant = businessLuna('094014201');
    CheckBusiness::dispatchSync($tenant->id);

    expect(businessOf($tenant)->lookupState)->toBe(BusinessDetails::NOT_FOUND)->and(businessOf($tenant)->checkedAt)->toBeNull();
});

it('asks nothing about {case}', function (Closure $arrange) {
    $registry = businessRegistry(FakeBusinessRegistry::salon());
    $arrange($tenant = businessLuna(), $registry);
    CheckBusiness::dispatchSync($tenant->id);

    expect($registry->asked)->toBe([]);
})->with([
    'a business with no number' => [fn (Tenant $tenant) => null],
    'a number from Cyprus' => [fn (Tenant $tenant) => businessSave($tenant, '10259033P')],
    'an answered number' => [function (Tenant $tenant): void {
        businessSave($tenant, '094014201');
        app(BusinessRecords::class)->settle($tenant->id, '094014201', new RegistryAnswer(null));
    }],
    'a business at its limit' => [function (Tenant $tenant): void {
        businessSave($tenant, '094014201');
        DB::table('business_details')->update(['lookups' => BusinessRecords::LOOKUPS_MAX]);
    }],
    'any while the registry is off' => [function (Tenant $tenant, FakeBusinessRegistry $registry): void {
        businessSave($tenant, '094014201');
        $registry->on = false;
    }],
]);

it('drops an answer about a number the business no longer holds', function () {
    $tenant = businessLuna('094014201');
    businessSave($tenant, '000000050');

    expect(app(BusinessRecords::class)->settle($tenant->id, '094014201', FakeBusinessRegistry::salon()))->toBeFalse()
        ->and(businessOf($tenant)->lookupState)->toBeNull();
});

it('tries again later where the registry did not answer, and gives up after its last try', function (int $attempt, ?int $pause) {
    businessRegistry(null);
    $tenant = businessLuna('094014201');
    $job = new CheckBusiness($tenant->id);
    $fake = new FakeJob;
    $fake->attempts = $attempt;
    $job->setJob($fake);
    app()->call([$job, 'handle']);

    expect($fake->isReleased())->toBe($pause !== null)->and($fake->isReleased() ? $fake->releaseDelay : null)->toBe($pause)->and(businessOf($tenant)->lookups)->toBe(0);
})->with([[1, 60], [2, 600], [3, 3600], [4, null]]);

it('forgets the registry\'s answer and the operator\'s look when the number changes, and keeps them when it does not', function () {
    $tenant = businessLuna('094014201');
    app(BusinessRecords::class)->settle($tenant->id, '094014201', FakeBusinessRegistry::salon());
    DB::table('business_details')->update(['reviewed_at' => '2026-10-09 10:00+00']);

    businessSave($tenant, '094014201', ['legal_name' => 'Luna']);
    expect(businessOf($tenant)->lookupState)->toBe(BusinessDetails::FOUND)->and(businessOf($tenant)->reviewedAt)->not->toBeNull()->and(businessOf($tenant)->activityCodes)->toBe(['96211000']);

    businessSave($tenant, '000000050');
    expect(businessOf($tenant)->lookupState)->toBeNull()->and(businessOf($tenant)->reviewedAt)->toBeNull()
        ->and(businessOf($tenant)->active)->toBeNull()->and(businessOf($tenant)->activityCodes)->toBe([])->and(businessOf($tenant)->lookups)->toBe(1);
});

it('queues once a day the businesses still unanswered, and none while the registry is off', function () {
    Queue::fake([CheckBusiness::class]);
    $registry = businessRegistry(null, false);
    $tenant = businessLuna('094014201');

    expect(businessCheck())->toBe(CheckBusinessesCommand::OFF);
    Queue::assertNothingPushed();

    $registry->on = true;
    expect(businessCheck())->toBe('Queued the registry check for 1 business.');
    Queue::assertPushed(CheckBusiness::class, fn (CheckBusiness $job): bool => $job->tenantId === $tenant->id);

    DB::table('tenants')->where('id', $tenant->id)->update(['status' => 'suspended', 'suspended_at' => now(), 'suspension_reason' => 'x']);
    expect(businessCheck())->toBe('Queued the registry check for 0 businesses.');
});

it('shows an owner from before the tax number the empty screen and a line on Home until they give one', function () {
    Queue::fake([CheckBusiness::class]);
    businessLuna();
    $owner = businessOwner();

    $this->actingAs($owner)->get(tenantUrl('luna', '/admin'))->assertInertia(fn (Assert $page) => $page->where('tax_id_missing', true)->etc());
    $this->actingAs($owner)->get(tenantUrl('luna', '/admin/settings/business'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('BusinessDetails')->where('details.tax_id', null)->where('state', null)->where('news', false)->etc());

    businessPut($this, '', businessForm('094014201'))->assertRedirect(tenantUrl('luna', '/admin/settings/business'));
    Queue::assertPushed(CheckBusiness::class, 1);

    // The same number again asks nothing more.
    businessPut($this, '', businessForm('094014201', 'Luna'))->assertRedirect();
    Queue::assertPushed(CheckBusiness::class, 1);

    $this->actingAs($owner)->get(tenantUrl('luna', '/admin'))->assertInertia(fn (Assert $page) => $page->where('tax_id_missing', false)->etc());
    $this->actingAs($owner)->get(tenantUrl('luna', '/admin/settings/business'))
        ->assertInertia(fn (Assert $page) => $page->where('details.tax_id', '094014201')->where('details.legal_name', 'Luna')->etc());
});

it('clears the former number\'s details the owner left as they were, where the registry will fill the new one\'s', function () {
    Queue::fake([CheckBusiness::class]);
    businessRegistry(null);
    $tenant = businessLuna();
    businessSave($tenant, '094014201', ['legal_name' => 'Former', 'city' => 'Athens']);

    businessPut($this, '', [...businessForm('000000050', 'Former'), 'city' => 'Patra'])->assertRedirect();

    expect(businessOf($tenant)->legalName)->toBeNull()->and(businessOf($tenant)->city)->toBe('Patra');
});

it('keeps the screen and its writes to the owner', function () {
    businessLuna('094014201');
    addTenantUser('manager@luna.example', 'manager');
    $manager = User::query()->where('email', 'manager@luna.example')->sole();

    $this->actingAs($manager)->get(tenantUrl('luna', '/admin/settings/business'))->assertForbidden();
    $this->actingAs($manager)->put(tenantUrl('luna', '/admin/settings/business'), businessForm('000000050'))->assertForbidden();
    $this->actingAs($manager)->put(tenantUrl('luna', '/admin/settings/business/news'), ['news' => true])->assertForbidden();
    $this->actingAs($manager)->get(tenantUrl('luna', '/admin'))->assertInertia(fn (Assert $page) => $page->where('tax_id_missing', false)->etc());
});

it('carries the details in the business\'s own export', function () {
    $tenant = businessLuna('094014201');
    businessSave($tenant, '094014201', ['legal_name' => 'Luna Ltd', 'invoice_email' => 'books@luna.example']);

    $manifest = json_decode(app(TenantExport::class)->archive($tenant)['entries']['export.json'], true, 512, JSON_THROW_ON_ERROR);

    expect($manifest)->toMatchArray(['business_details' => [
        'tax_id' => '094014201', 'legal_name' => 'Luna Ltd', 'tax_office' => null, 'activity' => null, 'address_line' => null,
        'postal_code' => null, 'city' => null, 'invoice_email' => 'books@luna.example', 'checked_at' => null,
    ]]);
});

it('takes the owner\'s yes and no to the news from their screen', function () {
    businessLuna();
    $owner = businessOwner();
    DB::table('users')->where('id', $owner->id)->update(['email_verified_at' => '2026-10-01 09:00+00']);
    $news = app(MarketingList::class);

    businessPut($this, '/news', ['news' => true])->assertRedirect();
    expect($news->holds($owner->id))->toBeTrue()->and($news->count())->toBe(1);

    businessPut($this, '/news', ['news' => false])->assertRedirect();
    expect($news->holds($owner->id))->toBeFalse()->and($news->count())->toBe(0)
        ->and(DB::table('users')->where('id', $owner->id)->value('marketing_consented_at'))->not->toBeNull();
});

it('stops the news from the mail\'s own link in {language}, by its button and never by being opened', function (SiteLanguage $language) {
    businessLuna();
    $owner = businessOwner();
    $news = app(MarketingList::class);
    $news->join($owner->id, new MarketingConsent);
    $link = $news->stopLink($owner->id, $language);

    $this->get($link)->assertOk()->assertSee(siteSentence('news.stop', $language));
    expect($news->holds($owner->id))->toBeTrue();

    $this->post($link)->assertOk()->assertSee(siteSentence('news.stopped.heading', $language));
    expect($news->holds($owner->id))->toBeFalse();
    $this->post($link)->assertOk();
})->with(SiteLanguage::cases());

it('refuses a link that stops the news of somebody it was not signed for', function () {
    businessLuna();
    $owner = businessOwner();
    $news = app(MarketingList::class);
    $news->join($owner->id, new MarketingConsent);
    $forged = str_replace('/stop/'.($owner->id + 1), '/stop/'.$owner->id, $news->stopLink($owner->id + 1, SiteLanguage::English));

    $this->get($forged)->assertNotFound();
    $this->post($forged)->assertNotFound();
    expect($news->holds($owner->id))->toBeTrue();
});
