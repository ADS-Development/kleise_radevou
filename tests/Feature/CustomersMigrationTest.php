<?php

use App\Application\Clock;
use App\Infrastructure\Db\CustomerRecords;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\Support\FixedClock;
use Tests\Support\LunaFixture;
use Tests\Support\TenantMigration;

/*
 * Migration 000043 over a business that was already working: a schema taken back to the moment
 * before it, given the customers, bookings, profiles and notes of then, and migrated by the
 * command a release runs. Every address becomes one customer, whatever its case, with the name and
 * phone of their latest booking; nothing of a booking changes; an erased booking stays nobody's;
 * and the code of the release before still writes a booking by address.
 */

pest()->use(DatabaseTruncation::class);

beforeEach(function () {
    dropDemoSchemas();
    seedDemo();
    app()->instance(Clock::class, FixedClock::at('2026-11-02 06:00:00'));
    TenantMigration::takeBack('tenant_luna', TenantMigration::OTHER_EMAILS);
    TenantMigration::takeBack('tenant_luna', TenantMigration::CUSTOMERS);
});

afterEach(function () {
    dropDemoSchemas();
    DB::table('users')->delete();
    DB::table('tenants')->delete();
});

/** A booking as the release before wrote one, by address and with no customer. */
function oldBooking(?string $email, ?string $name, ?string $phone, string $day): int
{
    $id = DB::table('tenant_luna.bookings')->insertGetId([...bookingRow(), 'customer_email' => $email, 'customer_name' => $name, 'customer_phone' => $phone]);
    DB::table('tenant_luna.booking_items')->insert([...itemRow($id, LunaFixture::id('staff', 'Elena Papadaki'), $day.' 08:00:00+00', $day.' 08:45:00+00'), 'blocks' => false]);

    return $id;
}

it('makes each address of an old business one customer, with their bookings, profile and notes, and changes no booking', function () {
    $ids = [
        oldBooking('casey@example.com', 'Casey C.', '+30 210 1111111', '2026-11-03'),
        oldBooking('Casey@Example.com', 'Casey Customer', '+30 210 2222222', '2026-11-10'),
        oldBooking('ada@example.test', 'Ada North', null, '2026-11-05'),
        oldBooking(null, null, null, '2026-11-06'),
    ];
    $stamps = ['created_at' => '2026-11-01 09:00:00+00:00'];
    DB::table('tenant_luna.customer_profiles')->insert(['email' => 'casey@example.com', 'tags' => '{VIP}', 'blocked_at' => '2026-11-01 09:00:00+00:00', ...$stamps, 'updated_at' => $stamps['created_at']]);
    DB::table('tenant_luna.customer_notes')->insert(['email' => 'casey@example.com', 'body' => 'Likes it short', 'author_actor' => 'user:1', 'author_name' => 'Owner', ...$stamps]);
    $before = DB::table('tenant_luna.bookings')->orderBy('id')->get(['id', 'customer_name', 'customer_email', 'customer_phone', 'status', 'updated_at'])->all();

    expect(Artisan::call('tenant:migrate'))->toBe(0);

    $customers = DB::table('tenant_luna.customers')->orderBy('email')->get();
    $casey = $customers->first(fn (stdClass $customer): bool => $customer->name === 'Casey Customer') ?? throw new LogicException('Casey has no row.');
    $ada = $customers->first(fn (stdClass $customer): bool => $customer->email === 'ada@example.test') ?? throw new LogicException('Ada has no row.');

    expect($customers)->toHaveCount(2)
        ->and($casey->name)->toBe('Casey Customer')->and($casey->phone)->toBe('+30 210 2222222')->and($casey->kept_at)->toBeNull()
        ->and(DB::table('tenant_luna.bookings')->orderBy('id')->pluck('customer_id', 'id')->all())->toBe([$ids[0] => $casey->id, $ids[1] => $casey->id, $ids[2] => $ada->id, $ids[3] => null])
        ->and(DB::table('tenant_luna.bookings')->orderBy('id')->get(['id', 'customer_name', 'customer_email', 'customer_phone', 'status', 'updated_at'])->all())->toEqual($before)
        ->and(DB::table('tenant_luna.customer_profiles')->value('customer_id'))->toBe($casey->id)
        ->and(DB::table('tenant_luna.customer_notes')->value('customer_id'))->toBe($casey->id);

    $named = app(CustomerRecords::class)->named(LunaFixture::tenant(), 'CASEY@example.com');
    expect($named?->id)->toBe($casey->id)->and($named?->bookings)->toBe(2)->and($named?->names)->toBe(['Casey Customer', 'Casey C.']);
});

it('names the customer of a booking the release before writes after it, and takes the new one back whole', function () {
    $old = oldBooking('casey@example.com', 'Casey', null, '2026-11-03');
    Artisan::call('tenant:migrate');
    $new = oldBooking('CASEY@example.com', 'Casey', null, '2026-11-10');
    $other = oldBooking('ada@example.test', 'Ada', null, '2026-11-11');
    $of = DB::table('tenant_luna.bookings')->pluck('customer_id', 'id');

    expect($of[$new])->toBe($of[$old])->and($of[$other])->not->toBe($of[$old])->and($of[$other])->not->toBeNull();

    TenantMigration::takeBack('tenant_luna', TenantMigration::CUSTOMERS);
    expect(DB::table('tenant_luna.bookings')->count())->toBe(3);
});
