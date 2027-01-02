<?php

use App\Application\Clock;
use App\Console\Commands\ReportBusinessRowsCommand;
use App\Http\OpeningWeek;
use App\Infrastructure\Cache\StaffDayMaskCache;
use App\Infrastructure\Db\BlackoutRecords;
use App\Infrastructure\Db\LockedActivation;
use App\Infrastructure\Db\LockedDeactivation;
use App\Infrastructure\Db\StaffRecords;
use App\Models\User;
use App\Tenancy\Tenant;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\PendingCommand;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\FixedClock;
use Tests\Support\WeeklyHours;
use Tests\TestCase;

/*
 * The business's own row beside a team, on the public wire: a shop is open when its members work
 * and has room for as many customers at once as it has members free, whatever week and links the
 * implicit row still holds; and the row serves again, as it did, once no member is active. Where
 * the two change places the bookings still to come go along, so no time is sold twice.
 *
 * A hold enters the transaction runner, so the file truncates rather than wrapping each test in a
 * transaction. acme's implicit row works the default week, Monday to Friday, 09:00 to 17:00 in
 * Athens, and performs the one service, an hour long. The clock stands on Monday 2026-11-02 at
 * 08:00 Athens; 2026-11-03 is a Tuesday.
 */

pest()->use(DatabaseTruncation::class);

beforeEach(function () {
    DB::statement('drop schema if exists tenant_acme cascade');
    provisionTenant('acme', [], ['staff']);
    app()->instance(StaffDayMaskCache::class, coldMaskCache());
    app()->instance(Clock::class, FixedClock::at('2026-11-02 06:00:00'));
    $this->cut = DB::table('tenant_acme.services')->insertGetId(serviceRow('Cut', ['duration_min' => 60, 'price_minor' => 2500]));
    DB::table('tenant_acme.service_staff')->insert(['service_id' => $this->cut, 'staff_id' => businessRowId()]);
});

afterEach(function () {
    DB::statement('drop schema if exists tenant_acme cascade');
    DB::table('users')->delete();
    DB::table('tenants')->delete();
});

function businessRowId(): int
{
    $id = DB::table('tenant_acme.staff')->where('is_implicit', true)->value('id');
    assert(is_int($id));

    return $id;
}

/** The command run, answering the one line given. */
function businessRowReport(TestCase $test, string $line): void
{
    $command = $test->artisan(ReportBusinessRowsCommand::class);
    assert($command instanceof PendingCommand);
    $command->expectsOutput($line)->assertSuccessful();
    $command->run();
}

function businessRowShop(): Tenant
{
    return Tenant::query()->where('slug', 'acme')->sole();
}

/**
 * A member added as the Staff screen adds one, then given the week named, or left with the week
 * they start with.
 *
 * @param  list<int>  $services
 * @param  list<array{int, string, string}>|null  $week
 */
function businessRowMember(string $name, array $services, ?array $week = null, string $status = 'active'): int
{
    $id = app(StaffRecords::class)->insert(businessRowShop(), ['name' => $name, 'status' => $status], $services);

    if ($week !== null) {
        WeeklyHours::week('tenant_acme', $id, $week);
    }

    return $id;
}

/**
 * The starts offered on a date, on the shop's wall clock.
 *
 * @return list<string>
 */
function businessRowStarts(TestCase $test, int $service, string $date, ?int $staff = null): array
{
    $query = ['items' => (string) json_encode([['service_id' => $service, 'staff_id' => $staff]]), 'from' => $date, 'to' => (new DateTimeImmutable($date, new DateTimeZone('Europe/Athens')))->modify('+1 day')->format('Y-m-d')];
    $starts = [];

    foreach ((array) $test->getJson(tenantUrl('acme', '/api/v1/availability?'.http_build_query($query)))->assertOk()->json($date) as $start) {
        assert(is_string($start));
        $starts[] = (new DateTimeImmutable($start, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Europe/Athens'))->format('H:i');
    }

    return $starts;
}

/**
 * One hour held on the Tuesday as a customer holds it.
 *
 * @return TestResponse<Response>
 */
function businessRowHold(TestCase $test, int $service, string $time, ?int $staff = null): TestResponse
{
    return $test->postJson(tenantUrl('acme', '/api/v1/holds'), [
        'customer_name' => 'Casey Customer', 'customer_email' => 'casey@example.com',
        'items' => [['service_id' => $service, 'staff_id' => $staff]],
        'start' => (new DateTimeImmutable('2026-11-03 '.$time, new DateTimeZone('Europe/Athens')))->format(DateTimeImmutable::RFC3339),
    ]);
}

/**
 * The member each booked hour of the Tuesday is with, by its start on the shop's clock.
 *
 * @return array<mixed>
 */
function businessRowHolders(): array
{
    return DB::table('tenant_acme.booking_items')->where('blocks', true)->orderBy('start_utc')
        ->selectRaw("to_char(start_utc at time zone 'Europe/Athens', 'HH24:MI') as at, staff_id")->pluck('staff_id', 'at')->all();
}

it('offers a shop with a team the hours its members work alone: nothing before the first comes in, nothing after the last leaves, nothing on a day nobody works', function () {
    businessRowMember('Ann', [$this->cut], [[2, '12:00', '15:00']]);
    $starts = businessRowStarts($this, $this->cut, '2026-11-03');

    expect($starts[0] ?? null)->toBe('12:00')
        ->and(end($starts))->toBe('14:00')
        // A Wednesday the business's own row still works.
        ->and(businessRowStarts($this, $this->cut, '2026-11-04'))->toBe([])
        ->and(app(OpeningWeek::class)->read(businessRowShop(), '2026-11-02'))->toBe([2 => [['12:00', '15:00']]]);
});

it('has room for as many customers at once as there are members, one and not two, and takes no booking on the business\'s own row though its id is sent', function () {
    businessRowMember('Ann', [$this->cut], [[2, '12:00', '15:00']]);

    expect(businessRowHold($this, $this->cut, '12:00', businessRowId())->status())->toBeGreaterThanOrEqual(400)->toBeLessThan(500)
        ->and(businessRowHold($this, $this->cut, '09:00')->status())->toBe(409)
        ->and(businessRowHold($this, $this->cut, '12:00')->status())->toBe(201)
        ->and(businessRowHold($this, $this->cut, '12:00')->status())->toBe(409)
        ->and(DB::table('tenant_acme.bookings')->count())->toBe(1)
        ->and(DB::table('tenant_acme.booking_items')->where('staff_id', businessRowId())->count())->toBe(0);
});

it('serves from the business\'s own row as before on a shop with no member, and again, its week and links as they were, once the last active member leaves', function () {
    $before = businessRowStarts($this, $this->cut, '2026-11-03');
    $ann = businessRowMember('Ann', [$this->cut], [[2, '12:00', '15:00']]);
    $beside = businessRowStarts($this, $this->cut, '2026-11-03');
    DB::table('tenant_acme.staff')->where('id', $ann)->update(['status' => 'inactive']);

    expect($before[0] ?? null)->toBe('09:00')
        ->and(end($before))->toBe('16:00')
        ->and($beside)->not->toBe($before)
        ->and(businessRowStarts($this, $this->cut, '2026-11-03'))->toBe($before)
        ->and(businessRowHold($this, $this->cut, '09:00')->status())->toBe(201)
        ->and(DB::table('tenant_acme.booking_items')->value('staff_id'))->toBe(businessRowId());
});

it('starts the first active member on the business\'s usual week, so the shop stays as open as it was, and every later one, and one added inactive, with no hours', function () {
    $before = businessRowStarts($this, $this->cut, '2026-11-03');
    $away = businessRowMember('Zoe', [$this->cut], null, 'inactive');
    $ann = businessRowMember('Ann', [$this->cut]);
    $bob = businessRowMember('Bob', [$this->cut]);
    $patterns = DB::table('tenant_acme.shift_patterns')->pluck('windows', 'staff_id')->all();

    expect(businessRowStarts($this, $this->cut, '2026-11-03', $ann))->toBe($before)
        ->and($patterns[$ann] ?? null)->toBe($patterns[businessRowId()] ?? '')
        ->and(array_key_exists($bob, $patterns))->toBeFalse()
        ->and(array_key_exists($away, $patterns))->toBeFalse();
});

it('offers a service no active member performs to nobody, whether it was made before the team or after it, until a member is linked', function () {
    $ann = businessRowMember('Ann', [], [[2, '12:00', '15:00']]);
    $colour = DB::table('tenant_acme.services')->insertGetId(serviceRow('Colour', ['duration_min' => 60, 'price_minor' => 2500]));
    DB::table('tenant_acme.service_staff')->insert(['service_id' => $colour, 'staff_id' => businessRowId()]);

    expect(businessRowStarts($this, $this->cut, '2026-11-03'))->toBe([])
        ->and(businessRowStarts($this, $colour, '2026-11-03'))->toBe([]);

    DB::table('tenant_acme.service_staff')->insert(['service_id' => $colour, 'staff_id' => $ann]);

    expect(businessRowStarts($this, $colour, '2026-11-03')[0] ?? null)->toBe('12:00');
});

it('reports the shops with a team that need a look, the coming bookings on the business\'s own row, the services with no member and the members with no hours, and writes nothing', function () {
    $booking = DB::table('tenant_acme.bookings')->insertGetId(bookingRow());
    DB::table('tenant_acme.booking_items')->insert([...itemRow($booking, businessRowId(), '2026-11-03 08:00+00', '2026-11-03 09:00+00'), 'service_id' => $this->cut]);
    $past = DB::table('tenant_acme.bookings')->insertGetId(bookingRow());
    DB::table('tenant_acme.booking_items')->insert([...itemRow($past, businessRowId(), '2026-10-20 08:00+00', '2026-10-20 09:00+00'), 'service_id' => $this->cut]);

    // No member yet: the row serves as it always did, so there is nothing to report.
    businessRowReport($this, ReportBusinessRowsCommand::NONE);

    businessRowMember('Ann', []);
    businessRowMember('Bob', []);
    $rows = fn (): array => array_map(fn (string $table): int => DB::table('tenant_acme.'.$table)->count(), ['bookings', 'booking_items', 'service_staff', 'shift_patterns', 'audit_log']);
    $before = $rows();

    businessRowReport($this, sprintf(ReportBusinessRowsCommand::LINE, 'acme', 1, 1, 1));

    expect($rows())->toBe($before);
});

it('keeps the time of a booking taken before the team taken after it: an owner adding themselves on the Staff screen takes over the coming bookings, and the same hour is refused', function () {
    $owner = User::query()->where('tenant_id', businessRowShop()->id)->sole();
    businessRowHold($this, $this->cut, '10:00')->assertCreated();
    $past = DB::table('tenant_acme.bookings')->insertGetId(bookingRow());
    DB::table('tenant_acme.booking_items')->insert([...itemRow($past, businessRowId(), '2026-10-20 08:00+00', '2026-10-20 09:00+00'), 'service_id' => $this->cut]);
    $revision = DB::table('tenant_acme.staff_days')->where('staff_id', businessRowId())->value('rev');
    assert(is_int($revision));

    $this->actingAs($owner)->from(tenantUrl('acme', '/admin/staff/new'))
        ->json('POST', tenantUrl('acme', '/admin/staff'), ['name' => 'The Owner', 'user_id' => $owner->id, 'status' => 'active', 'online' => true, 'service_ids' => [$this->cut]], ['X-Inertia' => 'true'])
        ->assertRedirect();
    $me = DB::table('tenant_acme.staff')->where('user_id', $owner->id)->value('id');

    expect(DB::table('tenant_acme.booking_items')->where('booking_id', '<>', $past)->value('staff_id'))->toBe($me)
        // What is over stays where it was done, and the cached masks of the row's day are dropped.
        ->and(DB::table('tenant_acme.booking_items')->where('booking_id', $past)->value('staff_id'))->toBe(businessRowId())
        ->and(DB::table('tenant_acme.staff_days')->where('staff_id', businessRowId())->value('rev'))->toBeGreaterThan($revision)
        ->and(businessRowStarts($this, $this->cut, '2026-11-03'))->not->toContain('10:00')->toContain('11:00')
        ->and(businessRowHold($this, $this->cut, '10:00')->status())->toBe(409)
        ->and(businessRowHold($this, $this->cut, '11:00')->status())->toBe(201);
});

it('hands the coming bookings to the first member to become active alone, never to one added inactive or beside another', function () {
    businessRowHold($this, $this->cut, '10:00')->assertCreated();
    $shop = businessRowShop();
    $add = fn (string $name, string $status): int => app(LockedActivation::class)->insert($shop, ['name' => $name, 'status' => $status], [$this->cut]);

    $ann = $add('Ann', 'inactive');
    expect(businessRowHolders())->toBe(['10:00' => businessRowId()]);

    expect(app(LockedActivation::class)->update($shop, $ann, ['status' => 'active'], null))->toBeTrue()
        ->and(businessRowHolders())->toBe(['10:00' => $ann]);

    $add('Bob', 'active');
    expect(businessRowHolders())->toBe(['10:00' => $ann])
        ->and(app(LockedActivation::class)->update($shop, 999999, ['status' => 'active'], null))->toBeFalse();
});

it('hands the bookings kept with the last active member to the business\'s own row as it serves again, and to nobody while another member is active', function () {
    $shop = businessRowShop();
    $ann = app(LockedActivation::class)->insert($shop, ['name' => 'Ann', 'status' => 'active'], [$this->cut]);
    $bob = businessRowMember('Bob', [$this->cut], [[2, '09:00', '17:00']]);
    businessRowHold($this, $this->cut, '10:00', $ann)->assertCreated();
    businessRowHold($this, $this->cut, '11:00', $bob)->assertCreated();
    DB::table('tenant_acme.bookings')->update(['status' => 'confirmed', 'hold_class' => null, 'hold_expires_at' => null]);
    $seen = fn (int $member): array => array_values(DB::table('tenant_acme.bookings')->whereIn('id', DB::table('tenant_acme.booking_items')->where('staff_id', $member)->select('booking_id'))
        ->get(['uuid', 'status'])->map(fn (stdClass $row): array => ['uuid' => BlackoutRecords::string($row->uuid), 'status' => BlackoutRecords::string($row->status)])->all());

    app(LockedDeactivation::class)->save($shop, $ann, ['status' => 'inactive'], null, $seen($ann));
    expect(businessRowHolders())->toBe(['10:00' => $ann, '11:00' => $bob]);

    app(LockedDeactivation::class)->save($shop, $bob, ['status' => 'inactive'], null, $seen($bob));
    expect(businessRowHolders())->toBe(['10:00' => $ann, '11:00' => businessRowId()])
        ->and(businessRowHold($this, $this->cut, '11:00')->status())->toBe(409)
        ->and(businessRowHold($this, $this->cut, '12:00')->status())->toBe(201);
});

it('leaves on the business\'s own row a booking that falls over one the member already has, and hands over the rest', function () {
    $ann = businessRowMember('Ann', [$this->cut], null, 'inactive');

    foreach ([[businessRowId(), '08:00', '09:00'], [businessRowId(), '10:00', '11:00'], [$ann, '08:30', '09:30']] as [$holder, $start, $end]) {
        $booking = DB::table('tenant_acme.bookings')->insertGetId(bookingRow());
        DB::table('tenant_acme.booking_items')->insert([...itemRow($booking, $holder, '2026-11-03 '.$start.'+00', '2026-11-03 '.$end.'+00'), 'service_id' => $this->cut]);
    }

    app(LockedActivation::class)->update(businessRowShop(), $ann, ['status' => 'active'], null);

    expect(businessRowHolders())->toBe(['10:00' => businessRowId(), '10:30' => $ann, '12:00' => $ann]);
});
