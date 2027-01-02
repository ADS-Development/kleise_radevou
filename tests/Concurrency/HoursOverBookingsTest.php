<?php

use App\Application\ChainUnavailable;
use App\Application\Checkpoint;
use App\Application\Clock;
use App\Application\Dto\BookingRecord;
use App\Application\Dto\Customer;
use App\Application\Dto\HoldRequest;
use App\Application\Dto\Intake;
use App\Application\Dto\SegmentChoice;
use App\Application\HoldBooking;
use App\Domain\Audit\Actor;
use App\Domain\Enum\BookingSource;
use App\Infrastructure\Db\BookingsInside;
use App\Infrastructure\Db\LockedHours;
use App\Infrastructure\Db\Pool;
use App\Infrastructure\Db\ShiftRecords;
use App\Infrastructure\HoldBookingFactory;
use App\Tenancy\DefaultWorkingWeek;
use App\Tenancy\Tenant;
use Illuminate\Support\Facades\DB;
use Tests\Concurrency\Harness\ConcurrentRun;
use Tests\Support\FixedClock;
use Tests\Support\WeeklyHours;

/*
 * A day taken off against a booking being taken on it at the same moment, two processes and a
 * real row lock. The booking holds the member's row by a key share before it reads their hours,
 * so either it goes first and the save then lists it and is refused, or the save goes first and
 * the booking reads the new hours and finds no room. On acme, as the closure's own race is
 * (ClosureOverBookingsTest).
 */

beforeEach(function () {
    DB::statement('drop schema if exists tenant_acme cascade');
    provisionTenant('acme');
    $this->cut = DB::table('tenant_acme.services')->insertGetId(serviceRow('Cut', ['duration_min' => 60, 'price_minor' => 2500]));
    $this->member = DB::table('tenant_acme.staff')->insertGetId(['name' => 'Second Person', 'status' => 'active', 'sort' => 1]);
    DB::table('tenant_acme.service_staff')->insert(['service_id' => $this->cut, 'staff_id' => $this->member]);
    WeeklyHours::week('tenant_acme', $this->member, array_map(fn (array $window): array => [$window['weekday'], $window['start'], $window['end']], DefaultWorkingWeek::windows()));
});

afterEach(function () {
    ConcurrentRun::abandonAll();
    DB::statement('drop schema if exists tenant_acme cascade');
});

/** A worker that books the Cut on the member by hand. */
function hoursRaceBook(int $serviceId, int $staffId, string $gate): Closure
{
    return function () use ($serviceId, $staffId, $gate): array {
        app()->instance(Clock::class, FixedClock::at('2026-09-30 12:00:00'));
        Checkpoint::reach($gate);
        $tenant = Tenant::query()->where('slug', 'acme')->sole();
        $owner = DB::table('users')->where('tenant_id', $tenant->id)->value('id');
        $booked = app(HoldBookingFactory::class)->for($tenant, Pool::Whole)->book(new HoldRequest(
            new Customer('Casey Customer', 'casey@example.com'),
            [new SegmentChoice($serviceId, $staffId)],
            new DateTimeImmutable('2026-10-01 09:00', new DateTimeZone('UTC')),
            new Intake(BookingSource::Admin),
        ), Actor::user(is_int($owner) ? $owner : 0));

        return ['booked' => $booked->uuid];
    };
}

/** A worker that takes the member's day off, as an admin who has seen no list does. */
function hoursRaceSave(int $staffId, string $gate): Closure
{
    return function () use ($staffId, $gate): array {
        app()->instance(Clock::class, FixedClock::at('2026-09-30 12:00:00'));
        Checkpoint::reach($gate);

        try {
            $tenant = Tenant::query()->where('slug', 'acme')->sole();
            app(LockedHours::class)->save($tenant, $staffId, null, fn (): bool => app(ShiftRecords::class)->replaceDay($tenant, $staffId, '2026-10-01', []));

            return ['saved' => true, 'left' => []];
        } catch (BookingsInside $refused) {
            return ['saved' => false, 'left' => array_map(fn (BookingRecord $record): string => $record->snapshot->uuid, $refused->bookings)];
        }
    };
}

it('makes a day taken off wait behind a booking standing validated, then list that booking and refuse', function () {
    $run = ConcurrentRun::of([
        'book' => hoursRaceBook($this->cut, $this->member, 'book.start'),
        'save' => hoursRaceSave($this->member, 'save.start'),
    ])->holding(HoldBooking::AFTER_VALIDATION, 'save.start')->start();
    $run->release();
    $run->awaitCheckpoint('book', HoldBooking::AFTER_VALIDATION);
    $run->releaseCheckpoint('save.start');
    $waiting = lockWaiter('select "id" from');
    $savedWhileBookingStood = $run->hasOutcome('save');
    $run->releaseCheckpoint(HoldBooking::AFTER_VALIDATION);
    $outcomes = $run->wait();
    $booked = returnedArray($outcomes['book']);

    expect($waiting['wait_event'])->toBeIn(['transactionid', 'tuple'])
        ->and($savedWhileBookingStood)->toBeFalse()
        ->and(returnedArray($outcomes['save']))->toBe(['saved' => false, 'left' => [$booked['booked']]])
        ->and(DB::table('tenant_acme.shift_overrides')->count())->toBe(0);
});

it('makes a booking wait behind a day being taken off, then read the new hours and be refused whole', function () {
    $run = ConcurrentRun::of([
        'save' => hoursRaceSave($this->member, 'save.start'),
        'book' => hoursRaceBook($this->cut, $this->member, 'book.start'),
    ])->holding(LockedHours::LOCKED, 'book.start')->start();
    $run->release();
    $run->awaitCheckpoint('save', LockedHours::LOCKED);
    $run->releaseCheckpoint('book.start');
    $waiting = lockWaiter('select id, status, is_implicit from staff');
    $bookedWhileSaving = $run->hasOutcome('book');
    $run->releaseCheckpoint(LockedHours::LOCKED);
    $outcomes = $run->wait();

    expect($waiting['wait_event'])->toBeIn(['transactionid', 'tuple'])
        ->and($bookedWhileSaving)->toBeFalse()
        ->and(returnedArray($outcomes['save']))->toBe(['saved' => true, 'left' => []])
        ->and($outcomes['book']->threw())->toBeTrue()
        ->and($outcomes['book']->exceptionClass)->toBe(ChainUnavailable::class)
        ->and(DB::table('tenant_acme.bookings')->count())->toBe(0);
});
