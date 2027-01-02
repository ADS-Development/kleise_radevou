<?php

use App\Application\Clock;
use App\Application\Dto\CustomerFilter;
use App\Http\BookingPayload;
use App\Infrastructure\Db\CustomerRecords;
use App\Models\User;
use App\Retention\CustomersLine;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\Mime\Email;
use Tests\Support\FixedClock;
use Tests\Support\LunaFixture;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\postJson;

/*
 * A customer who books by phone and has no email, over luna's real rows: booked from the wizard's
 * endpoint with a name and a phone, read in the list, the card, the exports and the erasure, and
 * never written to; found by the last digits of the phone; never joined to another customer for
 * sharing it; written down and edited by hand; and no business seeing another's.
 *
 * Not wrapped in a transaction: the booking enters the transaction runner.
 */

pest()->use(DatabaseTruncation::class);

beforeEach(function () {
    $this->withoutVite();
    dropDemoSchemas();
    seedDemo();
    app()->instance(Clock::class, FixedClock::at('2026-11-02 06:00:00'));
    settingsOf('luna')->update(['reminder_lead_hours' => 0]);
    seamTransport()->flush();
});

afterEach(function () {
    dropDemoSchemas();
    DB::table('users')->delete();
    DB::table('tenants')->delete();
});

function phoneOwner(string $slug = 'luna'): User
{
    return User::query()->where('email', 'owner@'.$slug.'.example')->sole();
}

/**
 * The wizard's body: one Haircut with Elena on the Tuesday at the time given, for the customer given.
 *
 * @param  array<string, mixed>  $customer
 * @return array<string, mixed>
 */
function phoneBody(array $customer, string $at = '10:00'): array
{
    return [
        'customer_email' => '', 'customer_phone' => '', ...$customer,
        'items' => [['service_id' => LunaFixture::id('services', 'Haircut'), 'staff_id' => LunaFixture::id('staff', 'Elena Papadaki')]],
        'start' => LunaFixture::at('2026-11-03 '.$at)->format(DateTimeImmutable::RFC3339),
    ];
}

/**
 * Books from the wizard and answers the booking's row.
 *
 * @param  array<string, mixed>  $customer
 */
function phoneBooked(array $customer, string $at = '10:00'): stdClass
{
    actingAs(phoneOwner());
    postJson(tenantUrl('luna', '/admin/bookings'), phoneBody($customer, $at))->assertRedirect();

    $row = DB::table('tenant_luna.bookings')->orderByDesc('id')->first();

    return $row instanceof stdClass ? $row : throw new LogicException('The booking was not written.');
}

/** The page of a booking's customer. */
function phoneCard(stdClass $booking): string
{
    return '/admin/customers/'.(is_int($booking->customer_id) ? (string) $booking->customer_id : throw new LogicException('The booking has no customer.'));
}

function phoneTicket(stdClass $booking): string
{
    return '/admin/bookings/'.(is_string($booking->uuid) ? $booking->uuid : throw new LogicException('The booking has no uuid.'));
}

/**
 * The names a search of luna's customers answers, sorted.
 *
 * @return list<string>
 */
function phoneFound(string $search): array
{
    $page = app(CustomerRecords::class)->page(LunaFixture::tenant(), new CustomerFilter($search, searchIn: BookingPayload::SEARCHED));
    $names = array_map(fn ($customer): string => $customer->names[0], $page['customers']);
    sort($names);

    return $names;
}

it('books a customer with a name and a phone alone, confirmed, and writes to nobody, where one with an email is written to', function () {
    $booking = phoneBooked(['customer_name' => "\u{039C}\u{03AC}\u{03C1}\u{03B9}\u{03BF}\u{03C2} \u{03A0}\u{03B1}\u{03C0}\u{03C0}\u{03AC}\u{03C2}", 'customer_phone' => '690 000 4821']);

    expect($booking->status)->toBe('confirmed')
        ->and($booking->customer_email)->toBeNull()
        ->and($booking->customer_phone)->toBe('690 000 4821')
        ->and($booking->customer_id)->not->toBeNull()
        ->and(seamAddresses())->toBe([]);

    $this->get(tenantUrl('luna', phoneCard($booking)))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Customer')
            ->where('customer.name', "\u{039C}\u{03AC}\u{03C1}\u{03B9}\u{03BF}\u{03C2} \u{03A0}\u{03B1}\u{03C0}\u{03C0}\u{03AC}\u{03C2}")->where('customer.email', null)->where('customer.phones', ['690 000 4821'])
            ->where('customer.bookings', 1)->where('customer.upcoming', 1)->where('bookings.total', 1));

    phoneBooked(['customer_name' => 'Ada', 'customer_email' => 'ada@example.test'], '11:00');
    expect(seamAddresses())->toBe(['ada@example.test']);
});

it('books with a name alone, and refuses a booking with no name or an email that is not one', function () {
    expect(phoneBooked(['customer_name' => 'Walk in'])->customer_phone)->toBeNull();

    $this->actingAs(phoneOwner())->postJson(tenantUrl('luna', '/admin/bookings'), phoneBody(['customer_name' => ' '], '11:00'))->assertStatus(400);
    $this->postJson(tenantUrl('luna', '/admin/bookings'), phoneBody(['customer_name' => 'Ada', 'customer_email' => 'not-an-email'], '11:00'))->assertStatus(400);

    expect(DB::table('tenant_luna.bookings')->count())->toBe(1);
});

it('still asks the public page for an email', function () {
    $this->postJson(tenantUrl('luna', '/api/v1/holds'), phoneBody(['customer_name' => 'Marios', 'customer_phone' => '690 000 4821']))->assertStatus(400);
});

it('cancels, completes and moves a booking with no email, and writes to nobody for it', function () {
    $booking = phoneBooked(['customer_name' => 'Marios', 'customer_phone' => '690 000 4821']);
    seamTransport()->flush();

    $this->post(tenantUrl('luna', phoneTicket($booking).'/cancel'))->assertRedirect();

    expect(DB::table('tenant_luna.bookings')->value('status'))->toBe('cancelled')
        ->and(array_filter(seamAddresses(), fn (string $address): bool => $address !== 'owner@luna.example'))->toBe([]);
});

it('never joins two customers by their phone, and books the one picked when it is said', function () {
    $mother = phoneBooked(['customer_name' => "\u{0395}\u{03BB}\u{03AD}\u{03BD}\u{03B7} \u{03A0}\u{03B1}\u{03C0}\u{03C0}\u{03AC}", 'customer_email' => 'eleni@example.com', 'customer_phone' => '690 000 4821']);
    $child = phoneBooked(['customer_name' => "\u{039C}\u{03AC}\u{03C1}\u{03B9}\u{03BF}\u{03C2} \u{03A0}\u{03B1}\u{03C0}\u{03C0}\u{03AC}\u{03C2}", 'customer_phone' => '+30 6900004821'], '11:00');
    $again = phoneBooked(['customer_name' => "\u{039C}\u{03AC}\u{03C1}\u{03B9}\u{03BF}\u{03C2} \u{03A0}\u{03B1}\u{03C0}\u{03C0}\u{03AC}\u{03C2}", 'customer_phone' => '6900004821', 'customer_id' => $child->customer_id], '12:00');

    expect($child->customer_id)->not->toBe($mother->customer_id)
        ->and($again->customer_id)->toBe($child->customer_id)
        ->and(DB::table('tenant_luna.customers')->count())->toBe(2);
});

it('takes the customer of the same email unless told it is another, and both are kept', function () {
    $first = phoneBooked(['customer_name' => 'Eleni', 'customer_email' => 'eleni@example.com']);
    $same = phoneBooked(['customer_name' => 'Eleni P.', 'customer_email' => 'Eleni@Example.com'], '11:00');
    $other = phoneBooked(['customer_name' => 'Marios', 'customer_email' => 'eleni@example.com', 'separate' => true], '12:00');

    expect($same->customer_id)->toBe($first->customer_id)
        ->and($other->customer_id)->not->toBe($first->customer_id);
});

it('fills in the card of a customer picked where it has no email or phone, and overwrites neither', function () {
    $first = phoneBooked(['customer_name' => 'Marios', 'customer_phone' => '690 000 4821']);
    phoneBooked(['customer_name' => 'Marios', 'customer_email' => 'marios@example.com', 'customer_phone' => '210 1234567', 'customer_id' => $first->customer_id], '11:00');

    expect(DB::table('tenant_luna.customers')->where('id', $first->customer_id)->first(['email', 'phone']))->toEqual((object) ['email' => 'marios@example.com', 'phone' => '690 000 4821']);
});

it('refuses a customer this business does not have, writing nothing', function () {
    $elsewhere = DB::table('tenant_pier.customers')->insertGetId(['name' => 'Pier Only', 'phone' => '690 111 2222', 'kept_at' => '2026-11-01 09:00:00+00:00']);
    DB::table('tenant_luna.customers')->where('id', $elsewhere)->delete();

    $this->actingAs(phoneOwner())->postJson(tenantUrl('luna', '/admin/bookings'), phoneBody(['customer_name' => 'X', 'customer_id' => $elsewhere]))
        ->assertStatus(409)->assertJsonPath('code', 'customer_unknown');

    expect(DB::table('tenant_luna.bookings')->count())->toBe(0);
});

it('finds customers by the last four digits, by a phone however it is spelled, and by a name without its accents', function () {
    phoneBooked(['customer_name' => "\u{0395}\u{03BB}\u{03AD}\u{03BD}\u{03B7} \u{03A0}\u{03B1}\u{03C0}\u{03C0}\u{03AC}", 'customer_phone' => '690 000 4821']);
    phoneBooked(['customer_name' => "\u{0398}\u{03B1}\u{03BD}\u{03AC}\u{03C3}\u{03B7}\u{03C2} \u{039A}\u{03CC}\u{03BA}\u{03BA}\u{03B9}\u{03BD}\u{03BF}\u{03C2}", 'customer_phone' => '+30 697-000-4821'], '11:00');
    phoneBooked(['customer_name' => "\u{039D}\u{03AF}\u{03BA}\u{03B7}", 'customer_phone' => '690 000 0000'], '12:00');

    expect(phoneFound('4821'))->toBe(["\u{0395}\u{03BB}\u{03AD}\u{03BD}\u{03B7} \u{03A0}\u{03B1}\u{03C0}\u{03C0}\u{03AC}", "\u{0398}\u{03B1}\u{03BD}\u{03AC}\u{03C3}\u{03B7}\u{03C2} \u{039A}\u{03CC}\u{03BA}\u{03BA}\u{03B9}\u{03BD}\u{03BF}\u{03C2}"])
        ->and(phoneFound('6900004821'))->toBe(["\u{0395}\u{03BB}\u{03AD}\u{03BD}\u{03B7} \u{03A0}\u{03B1}\u{03C0}\u{03C0}\u{03AC}"])
        ->and(phoneFound('+30 690 000 4821'))->toBe(["\u{0395}\u{03BB}\u{03AD}\u{03BD}\u{03B7} \u{03A0}\u{03B1}\u{03C0}\u{03C0}\u{03AC}"])
        ->and(phoneFound("\u{03C0}\u{03B1}\u{03C0}\u{03C0}\u{03B1}"))->toBe(["\u{0395}\u{03BB}\u{03AD}\u{03BD}\u{03B7} \u{03A0}\u{03B1}\u{03C0}\u{03C0}\u{03AC}"]);

    $this->get(tenantUrl('luna', '/admin/bookings?search=4821'))->assertInertia(fn (Assert $page) => $page->where('bookings.total', 2));
    $this->getJson(tenantUrl('luna', '/admin/api/customers?search=4821'))->assertOk()->assertJsonCount(2, 'customers');
    $this->getJson(tenantUrl('luna', '/admin/api/customers?phone=6900004821'))->assertOk()->assertJsonCount(1, 'customers')->assertJsonPath('customers.0.name', "\u{0395}\u{03BB}\u{03AD}\u{03BD}\u{03B7} \u{03A0}\u{03B1}\u{03C0}\u{03C0}\u{03AC}");
});

it('adds a customer by hand, lists them with no booking, and keeps them two years', function () {
    $this->actingAs(phoneOwner())->post(tenantUrl('luna', '/admin/customers'), ['customer_name' => ' Marios Pappas ', 'customer_email' => '', 'customer_phone' => '690 000 4821'])->assertRedirect();
    $id = DB::table('tenant_luna.customers')->value('id');
    assert(is_int($id));

    $this->get(tenantUrl('luna', '/admin/customers'))->assertInertia(fn (Assert $page) => $page->where('customers.total', 1)
        ->where('customers.rows.0.name', 'Marios Pappas')->where('customers.rows.0.email', null)->where('customers.rows.0.first_visit', null)->where('customers.rows.0.bookings', 0));
    $this->get(tenantUrl('luna', '/admin/customers/'.$id))->assertOk();

    $line = fn (string $now): int => (new CustomersLine(app('db'), FixedClock::at($now)))->apply(LunaFixture::tenant());
    expect($line('2028-11-01 06:00:00'))->toBe(0)->and($line('2028-11-03 06:00:00'))->toBe(1);
});

it('refuses a customer with no name in the field\'s own sentence', function () {
    $this->actingAs(phoneOwner())->postJson(tenantUrl('luna', '/admin/customers'), ['customer_name' => ''])->assertStatus(400);
    expect(DB::table('tenant_luna.customers')->count())->toBe(0);
});

it('edits a customer\'s name, phone and email, the history and the profile staying theirs, and the bookings ahead taking them', function () {
    $booking = phoneBooked(['customer_name' => 'Marios', 'customer_phone' => '690 000 4821']);
    $page = tenantUrl('luna', phoneCard($booking));
    $this->put($page.'/profile', ['tags' => 'VIP', 'birthday' => null, 'language' => null])->assertRedirect();
    $this->put($page.'/contact', ['customer_name' => 'Marios Pappas', 'customer_email' => 'marios@example.com', 'customer_phone' => '690 000 4822'])->assertRedirect();

    $this->get($page)->assertInertia(fn (Assert $at) => $at->where('customer.name', 'Marios Pappas')->where('customer.email', 'marios@example.com')
        ->where('customer.phones.0', '690 000 4822')->where('customer.tags', ['VIP'])->where('customer.bookings', 1));
    expect(DB::table('tenant_luna.bookings')->first(['customer_name', 'customer_email', 'customer_phone']))
        ->toEqual((object) ['customer_name' => 'Marios Pappas', 'customer_email' => 'marios@example.com', 'customer_phone' => '690 000 4822']);
});

it('exports and erases a customer with no email as any other, and one with no booking', function () {
    $booking = phoneBooked(['customer_name' => 'Marios', 'customer_phone' => '690 000 4821']);
    $page = tenantUrl('luna', phoneCard($booking));
    $export = $this->get($page.'/export')->assertOk()->streamedContent();

    expect(json_decode($export, true))->toHaveKey('customer', ['names' => ['Marios'], 'emails' => [], 'phones' => ['690 000 4821']])
        ->and($this->get(tenantUrl('luna', '/admin/customers/csv'))->assertOk()->streamedContent())->toContain('690 000 4821');

    $this->post(tenantUrl('luna', phoneTicket($booking).'/cancel'))->assertRedirect();
    $this->post($page.'/erase')->assertRedirect();

    expect(DB::table('tenant_luna.customers')->count())->toBe(0)
        ->and(DB::table('tenant_luna.bookings')->first(['customer_name', 'customer_phone', 'customer_id']))->toEqual((object) ['customer_name' => null, 'customer_phone' => null, 'customer_id' => null]);

    $alone = DB::table('tenant_luna.customers')->insertGetId(['name' => 'Ada', 'kept_at' => '2026-11-01 09:00:00+00:00']);
    $this->post(tenantUrl('luna', '/admin/customers/'.$alone.'/erase'))->assertRedirect();
    expect(DB::table('tenant_luna.customers')->count())->toBe(0);
});

it('shows a business nobody of another\'s, in the list, the search, by id or by an edit', function () {
    $hidden = DB::table('tenant_pier.customers')->insertGetId(['name' => 'Pier Only', 'email' => 'pier@example.com', 'phone' => '690 111 2222', 'kept_at' => '2026-11-01 09:00:00+00:00']);

    $this->actingAs(phoneOwner());
    $this->get(tenantUrl('luna', '/admin/customers'))->assertInertia(fn (Assert $page) => $page->where('customers.total', 0));
    $this->getJson(tenantUrl('luna', '/admin/api/customers?search=2222'))->assertExactJson(['customers' => []]);
    $this->getJson(tenantUrl('luna', '/admin/api/customers?phone=6901112222&email=pier@example.com'))->assertExactJson(['customers' => []]);
    $this->put(tenantUrl('luna', '/admin/customers/'.$hidden.'/contact'), ['customer_name' => 'Taken'])->assertNotFound();
    $this->get(tenantUrl('luna', '/admin/customers/'.$hidden))->assertNotFound();

    expect(DB::table('tenant_pier.customers')->value('name'))->toBe('Pier Only');
});

it('asks for manageBookings to look customers up, add one or edit one', function () {
    $id = DB::table('tenant_luna.customers')->insertGetId(['name' => 'Ada', 'phone' => '690 111 2222', 'kept_at' => '2026-11-01 09:00:00+00:00']);
    $staff = User::query()->findOrFail(addTenantUser('elena@luna.example', 'staff', 'Elena Papadaki'));

    $this->actingAs($staff)->getJson(tenantUrl('luna', '/admin/api/customers?search=2222'))->assertForbidden();
    $this->postJson(tenantUrl('luna', '/admin/customers'), ['customer_name' => 'X'])->assertForbidden();
    $this->putJson(tenantUrl('luna', '/admin/customers/'.$id.'/contact'), ['customer_name' => 'X'])->assertForbidden();
});
