<?php

use App\Application\Clock;
use App\Http\ConsoleSession;
use App\Platform\Operator;
use App\Platform\PaymentList;
use App\Tenancy\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\FixedClock;
use Tests\TestCase;

pest()->use(RefreshDatabase::class);

beforeEach(fn () => app()->instance(Clock::class, FixedClock::at('2026-10-20 09:00')));

/*
 * The console's payments list and its file: the rows latest paid first on the console's clock, the
 * filters, the pages, and the CSV of everything the same filters match.
 */

/**
 * @param  array<string, mixed>  $over
 */
function listedPayment(string $invoice, string $utc, ?Tenant $tenant = null, array $over = []): void
{
    DB::table('subscription_payments')->insert([
        'tenant_id' => $tenant?->id, 'business' => $tenant->name ?? 'Gone Salon', 'provider_invoice_id' => $invoice, 'number' => 'NO-'.$invoice,
        'customer_name' => 'Acme IKE', 'customer_email' => 'owner@acme.example', 'tax_id' => 'EL123456789', 'address' => "Ermou 10\n105 63 Athens\nGR", 'plan' => 'Team',
        'period_start' => $utc.'+00', 'period_end' => '2026-11-14 21:30:00+00', 'currency' => 'EUR',
        'net_minor' => 2495, 'tax_minor' => 599, 'total_minor' => 3094, 'paid_minor' => 3094, 'paid_at' => $utc.'+00', 'live' => true,
        ...$over,
    ]);
}

/**
 * @param  array<string, string>  $query
 * @return TestResponse<Response>
 */
function paymentsScreen(TestCase $test, array $query = [], string $path = '/payments', ?Operator $operator = null): TestResponse
{
    return $test->actingAs($operator ?? Operator::query()->first() ?? addOperator(), ConsoleSession::GUARD)
        ->withSession(freshConsoleSession())
        ->get(consoleUrl($path.($query === [] ? '' : '?'.http_build_query($query))));
}

/**
 * @param  TestResponse<Response>  $response
 * @return list<mixed>
 */
function paymentNumbers(TestResponse $response): array
{
    $page = $response->assertOk()->viewData('page');
    assert(is_array($page) && is_array($page['props']) && is_array($page['props']['payments']) && is_array($page['props']['payments']['rows']));

    return array_column($page['props']['payments']['rows'], 'number');
}

/**
 * The file's cells, read back behind its byte order mark.
 *
 * @param  TestResponse<Response>  $response
 * @return list<list<string|null>>
 */
function paymentCells(TestResponse $response): array
{
    return array_map(fn (string $line): array => str_getcsv($line, ',', '"', ''), explode("\n", trim(substr($response->assertOk()->streamedContent(), 3))));
}

it('lists the payments latest first, every instant and day on the console\'s clock and the business linked while it is open', function () {
    $acme = Tenant::factory()->create(['slug' => 'acme', 'name' => 'Acme Hair']);
    listedPayment('in_1', '2026-10-13 09:00:00');
    listedPayment('in_2', '2026-10-14 21:30:00', $acme, ['paid_minor' => 2000, 'live' => false]);

    expect(paymentNumbers(paymentsScreen($this)))->toBe(['NO-in_2', 'NO-in_1']);

    paymentsScreen($this)->assertInertia(fn (Assert $page) => $page->component('console/Payments')
        ->where('filters', ['search' => '', 'from' => '', 'to' => ''])
        ->where('payments.total', 2)->where('payments.page', 1)->where('payments.page_size', PaymentList::PAGE_SIZE)
        ->where('payments.rows.0', fn (Collection $row): bool => $row->except('id')->all() === [
            'paid_at' => 'Thursday 15 October 2026 at 00:30', 'number' => 'NO-in_2', 'business' => 'Acme Hair', 'detail' => '/tenants/acme',
            'customer' => 'Acme IKE', 'tax_id' => 'EL123456789', 'address' => ['Ermou 10', '105 63 Athens', 'GR'], 'email' => 'owner@acme.example',
            'plan' => 'Team', 'period_from' => '15/10/2026', 'period_to' => '14/11/2026', 'net' => '24.95', 'tax' => '5.99', 'total' => '30.94',
            'charged' => '20.00', 'currency' => 'EUR', 'live' => false,
        ])
        ->where('payments.rows.1.detail', null)->where('payments.rows.1.charged', null));
});

it('narrows by what is searched, its wildcards literal, and by the days on the console\'s clock, To inclusive', function (string $query, array $numbers) {
    $acme = Tenant::factory()->create(['slug' => 'acme', 'name' => 'Hair 100%']);
    listedPayment('in_1', '2026-10-13 20:59:59', $acme);
    listedPayment('in_2', '2026-10-13 21:00:00', null, ['tax_id' => 'EL999999999', 'customer_name' => null, 'customer_email' => null]);
    listedPayment('in_3', '2026-10-14 21:00:00', null, ['tax_id' => null]);

    expect(paymentNumbers(paymentsScreen($this, path: '/payments?'.$query)))->toBe($numbers);
})->with([
    'the business' => ['search=gone', ['NO-in_3', 'NO-in_2']],
    'the slug' => ['search=acme', ['NO-in_3', 'NO-in_1']],
    'a wildcard' => ['search=%25', ['NO-in_1']],
    'the tax id' => ['search=9999', ['NO-in_2']],
    'the invoice number' => ['search=no-in_3', ['NO-in_3']],
    'one day' => ['from=2026-10-14&to=2026-10-14', ['NO-in_2']],
    'from a day' => ['from=2026-10-14', ['NO-in_3', 'NO-in_2']],
    'dates the wrong way round read as none' => ['from=2026-10-15&to=2026-10-14', ['NO-in_3', 'NO-in_2', 'NO-in_1']],
    'a page past the last' => ['page=2', []],
]);

it('writes every payment the filters match as a file, whatever the page, the running number first', function () {
    foreach (range(1, PaymentList::PAGE_SIZE + 1) as $day) {
        listedPayment('in_'.$day, sprintf('2026-10-%02d 09:00:00', $day), null, $day === 26 ? ['customer_name' => '=SUM(A1)', 'tax_id' => null, 'number' => null, 'plan' => null, 'period_start' => null] : []);
    }

    $response = paymentsScreen($this, ['from' => '2026-10-02', 'page' => '2'], '/payments/csv');
    $cells = paymentCells($response);

    expect($response->headers->get('Content-Disposition'))->toBe('attachment; filename=payments-from-2026-10-02.csv')
        ->and(count($cells))->toBe(26)
        ->and($cells[0])->toBe(['No.', 'Paid on', 'Invoice number', 'Business', 'Invoiced to', 'Tax ID', 'Address', 'Email', 'Plan', 'Period from', 'Period to', 'Net', 'VAT', 'Total', 'Charged to card', 'Currency', 'Payment', 'Provider reference'])
        ->and($cells[1])->toBe(['1', '2026-10-26', '', 'Gone Salon', "'=SUM(A1)", '', 'Ermou 10, 105 63 Athens, GR', 'owner@acme.example', '', '', '2026-11-14', '24.95', '5.99', '30.94', '30.94', 'EUR', 'Real', 'in_26'])
        ->and($cells[25][0] ?? null)->toBe('25')
        ->and($cells[25][17] ?? null)->toBe('in_2');
});

it('sends a visitor with no operator session from the list and its file to the door', function (string $path) {
    listedPayment('in_1', '2026-10-13 09:00:00');

    $this->get(consoleUrl($path))->assertRedirect(consoleUrl('/login'));
})->with(['/payments', '/payments/csv']);

it('lights Payments on the rail', function () {
    paymentsScreen($this)->assertInertia(fn (Assert $page) => $page->where('nav.1.key', 'payments')->where('nav.1.current', true)->where('nav.0.current', false));
});
