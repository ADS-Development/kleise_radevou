<?php

use App\Application\Clock;
use App\Billing\BillingNotice;
use App\Billing\BillingWebhook;
use App\Billing\NoticeKind;
use App\Billing\PaidInvoice;
use App\Billing\StripeBillingProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\DB;
use Psr\Log\LoggerInterface;
use Tests\Support\FakeBillingProvider;
use Tests\Support\FixedClock;
use Tests\Support\SeamLog;

pest()->use(RefreshDatabase::class);

/*
 * The payments record: a paid invoice as the Stripe adapter reads it from the signed event, and
 * the row the webhook writes for it, one per invoice however often it is heard of, whatever the
 * subscription it is of now stands at.
 */

beforeEach(function () {
    app()->instance(Clock::class, FixedClock::at('2026-10-01 09:00'));
    $this->log = new SeamLog;
    app()->instance(LoggerInterface::class, $this->log);

    billingTenant('luna');
    billingFake()->script(billingSnapshot('sub_luna', 'cus_luna', 'active', ['price_staff_test']));
});

/**
 * An invoice as Stripe renders it from basil: 24,95 net and 24% on it, for the staff plan.
 *
 * @param  array<string, mixed>  $over
 * @return array<string, mixed>
 */
function paidStripeInvoice(array $over = []): array
{
    return [
        'id' => 'in_1', 'object' => 'invoice', 'customer' => 'cus_luna', 'number' => 'KLEISE-0001', 'currency' => 'eur',
        'customer_name' => 'Luna Hair Studio IKE', 'customer_email' => 'owner@luna.example',
        'customer_address' => ['line1' => 'Ermou 10', 'line2' => null, 'postal_code' => '105 63', 'city' => 'Athens', 'state' => '', 'country' => 'GR'],
        'customer_tax_ids' => [['type' => 'eu_vat', 'value' => 'EL123456789']],
        'total' => 3094, 'total_excluding_tax' => 2495, 'amount_paid' => 3094,
        'status_transitions' => ['paid_at' => 1790683200],
        'parent' => ['type' => 'subscription_details', 'subscription_details' => ['subscription' => 'sub_luna']],
        'lines' => ['object' => 'list', 'data' => [stripeInvoiceLine('price_staff_test', 2495, 1790683200, 1793275200)]],
        ...$over,
    ];
}

/**
 * @return array<string, mixed>
 */
function stripeInvoiceLine(string $price, int $amount, int $start, int $end): array
{
    return ['object' => 'line_item', 'amount' => $amount, 'period' => ['start' => $start, 'end' => $end], 'pricing' => ['type' => 'price_details', 'price_details' => ['price' => $price]]];
}

/**
 * The invoice through the adapter's own verification, as a signed invoice.paid.
 *
 * @param  array<string, mixed>  $invoice
 */
function paidStripeNotice(array $invoice, bool $live = true): BillingNotice
{
    $body = json_encode(['id' => 'evt_1', 'object' => 'event', 'type' => 'invoice.paid', 'created' => 1790683260, 'livemode' => $live, 'data' => ['object' => $invoice]], JSON_THROW_ON_ERROR);
    $adapter = new StripeBillingProvider(new Factory, FixedClock::at('2026-09-29 12:00'), 'sk_test_made_up', 'whsec_made_up', false);
    $at = FixedClock::at('2026-09-29 12:00')->now()->getTimestamp();

    return $adapter->verify($body, 't='.$at.',v1='.hash_hmac('sha256', $at.'.'.$body, 'whsec_made_up'));
}

/** The webhook handed the notice as the adapter read it, under an event id of its own. */
function receivePaid(PaidInvoice $invoice, string $event = 'evt_1', string $customer = 'cus_luna', string $subscription = 'sub_luna'): void
{
    app(BillingWebhook::class)->receive(new BillingNotice($event, 'invoice.paid', NoticeKind::ChargeSucceeded, $customer, $subscription, $invoice), '{}');
}

/** @return list<array<array-key, mixed>> */
function paymentRows(): array
{
    return array_values(DB::table('subscription_payments')->orderBy('id')->get()->map(fn (stdClass $row): array => (array) $row)->all());
}

/** @param  array<string, mixed>  $over */
function readInvoice(array $over = [], bool $live = true): PaidInvoice
{
    return paidStripeNotice(paidStripeInvoice($over), $live)->invoice ?? throw new LogicException('The invoice was not read.');
}

it('records what the tax document needs from a paid invoice, the business and the plan named on the row', function () {
    receivePaid(readInvoice());

    expect(paymentRows())->toHaveCount(1)
        ->and(paymentRows()[0])->toMatchArray([
            'tenant_id' => DB::table('tenants')->where('slug', 'luna')->value('id'), 'business' => DB::table('tenants')->where('slug', 'luna')->value('name'),
            'provider_invoice_id' => 'in_1', 'number' => 'KLEISE-0001', 'customer_name' => 'Luna Hair Studio IKE', 'customer_email' => 'owner@luna.example',
            'tax_id' => 'EL123456789', 'address' => "Ermou 10\n105 63 Athens\nGR", 'plan' => 'Team', 'currency' => 'EUR',
            'net_minor' => 2495, 'tax_minor' => 599, 'total_minor' => 3094, 'paid_minor' => 3094, 'live' => true,
        ])
        ->and($this->log->records)->toBe([]);
});

it('records an invoice once, whichever of the provider\'s events names it and however often', function () {
    receivePaid(readInvoice());
    receivePaid(readInvoice());
    receivePaid(readInvoice(), 'evt_2');

    expect(paymentRows())->toHaveCount(1);
});

it('records a payment of a subscription the row has moved on from, and one the provider holds past due', function () {
    billingFake()->script(billingSnapshot('sub_before', 'cus_luna', 'canceled', ['price_staff_test']));
    receivePaid(readInvoice(), subscription: 'sub_before');
    billingFake()->script(billingSnapshot('sub_luna', 'cus_luna', 'past_due', ['price_staff_test']));
    receivePaid(readInvoice(['id' => 'in_2']), 'evt_2');

    expect(array_column(paymentRows(), 'provider_invoice_id'))->toBe(['in_1', 'in_2']);
});

it('records nothing for an invoice of nothing, of a credit, or of a customer no tenant answers to', function (int $total, string $customer) {
    receivePaid(readInvoice(['total' => $total, 'total_excluding_tax' => $total, 'amount_paid' => max($total, 0)]), customer: $customer);

    expect(paymentRows())->toBe([]);
})->with([
    'nothing' => [0, 'cus_luna'],
    'a credit' => [-500, 'cus_luna'],
    'a stranger' => [3094, 'cus_nobody'],
]);

it('reads the plan\'s own line beside the lines of a plan change, and what a credit left the card to pay', function () {
    $invoice = readInvoice([
        'amount_paid' => 2000,
        'lines' => ['data' => [
            stripeInvoiceLine('price_floor_test', -700, 1789000000, 1790683200),
            stripeInvoiceLine('price_staff_test', 2495, 1790683200, 1793275200),
            stripeInvoiceLine('price_staff_test', 1100, 1789000000, 1790683200),
        ]],
    ]);

    expect([$invoice->priceId, $invoice->periodStart?->getTimestamp(), $invoice->periodEnd?->getTimestamp(), $invoice->totalMinor, $invoice->paidMinor])
        ->toBe(['price_staff_test', 1790683200, 1793275200, 3094, 2000]);
});

it('reads an invoice from before basil, one holding no customer details, one with no time paid, and a test payment', function () {
    $older = readInvoice(['lines' => ['data' => [['amount' => 2495, 'period' => ['start' => 1, 'end' => 2], 'price' => ['id' => 'price_floor_test']]]]]);
    $bare = readInvoice(['number' => null, 'customer_name' => null, 'customer_email' => '', 'customer_address' => null, 'customer_tax_ids' => [], 'total_excluding_tax' => null, 'lines' => null, 'status_transitions' => null], live: false);

    expect($older->priceId)->toBe('price_floor_test')
        ->and([$bare->number, $bare->customerName, $bare->customerEmail, $bare->taxId, $bare->address, $bare->priceId, $bare->periodEnd])->toBe([null, null, null, null, [], null, null])
        ->and([$bare->netMinor, $bare->taxMinor, $bare->live, $bare->paidAt->getTimestamp()])->toBe([3094, 0, false, 1790683260]);
});

it('handles the charge and logs an error where the invoice cannot be read', function () {
    $notice = paidStripeNotice(paidStripeInvoice(['currency' => null]));

    app(BillingWebhook::class)->receive($notice, '{}');

    expect([$notice->invoice, $notice->invoiceUnread])->toBe([null, true])
        ->and(paymentRows())->toBe([])
        ->and($this->log->records)->toContain(['level' => 'error', 'message' => BillingWebhook::INVOICE_UNREAD, 'context' => ['event' => 'evt_1', 'customer' => 'cus_luna']])
        ->and(DB::table('webhook_events')->whereNotNull('processed_at')->count())->toBe(1);
});

it('records the payment through the route the provider calls', function () {
    billingFake()->invoices['evt_route'] = readInvoice();

    deliverBillingNotice($this, FakeBillingProvider::notice('evt_route', NoticeKind::ChargeSucceeded, 'cus_luna', 'sub_luna'))->assertOk();

    expect(array_column(paymentRows(), 'provider_invoice_id'))->toBe(['in_1']);
});

it('keeps the payment, and the business\'s name on it, once the tenant row is gone', function () {
    receivePaid(readInvoice());
    $name = paymentRows()[0]['business'];

    DB::table('subscriptions')->delete();
    DB::table('tenants')->where('slug', 'luna')->delete();

    expect(paymentRows()[0])->toMatchArray(['tenant_id' => null, 'business' => $name]);
});
