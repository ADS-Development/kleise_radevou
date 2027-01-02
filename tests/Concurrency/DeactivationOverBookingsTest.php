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
use App\Infrastructure\Db\LockedDeactivation;
use App\Infrastructure\Db\Pool;
use App\Infrastructure\HoldBookingFactory;
use App\Tenancy\DefaultWorkingWeek;
use App\Tenancy\Tenant;
use Illuminate\Support\Facades\DB;
use Tests\Concurrency\Harness\ConcurrentRun;
use Tests\Support\FixedClock;
use Tests\Support\WeeklyHours;

/*
 * A member's deactivation against a booking of theirs being taken at the same moment, two
 * processes and a real row lock. The booking holds the member's row by a key share before it is
 * validated, so either it goes first and the deactivation then lists it and is refused, or the
 * deactivation goes first and the booking finds the member gone. On acme, as the closure's own
 * race is (ClosureOverBookingsTest).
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
function deactivationRaceBook(int $serviceId, int $staffId, string $gate): Closure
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

/** A worker that deactivates the member, as an admin who has seen no list does. */
function deactivationRaceLeave(int $staffId, string $gate): Closure
{
    return function () use ($staffId, $gate): array {
        app()->instance(Clock::class, FixedClock::at('2026-09-30 12:00:00'));
        Checkpoint::reach($gate);

        try {
            app(LockedDeactivation::class)->save(Tenant::query()->where('slug', 'acme')->sole(), $staffId, ['status' => 'inactive'], null, null);

            return ['gone' => true, 'left' => []];
        } catch (BookingsInside $refused) {
            return ['gone' => false, 'left' => array_map(fn (BookingRecord $record): string => $record->snapshot->uuid, $refused->bookings)];
        }
    };
}

it('makes a deactivation wait behind a booking standing validated, then list that booking and refuse', function () {
    $run = ConcurrentRun::of([
        'book' => deactivationRaceBook($this->cut, $this->member, 'book.start'),
        'leave' => deactivationRaceLeave($this->member, 'leave.start'),
    ])->holding(HoldBooking::AFTER_VALIDATION, 'leave.start')->start();
    $run->release();
    $run->awaitCheckpoint('book', HoldBooking::AFTER_VALIDATION);
    $run->releaseCheckpoint('leave.start');
    $waiting = lockWaiter('select "status" from');
    $leftWhileBookingStood = $run->hasOutcome('leave');
    $run->releaseCheckpoint(HoldBooking::AFTER_VALIDATION);
    $outcomes = $run->wait();
    $booked = returnedArray($outcomes['book']);

    expect($waiting['wait_event'])->toBeIn(['transactionid', 'tuple'])
        ->and($leftWhileBookingStood)->toBeFalse()
        ->and(returnedArray($outcomes['leave']))->toBe(['gone' => false, 'left' => [$booked['booked']]])
        ->and(DB::table('tenant_acme.staff')->where('id', $this->member)->value('status'))->toBe('active');
});

it('makes a booking wait behind a deactivation, then find the member gone and be refused whole', function () {
    $run = ConcurrentRun::of([
        'leave' => deactivationRaceLeave($this->member, 'leave.start'),
        'book' => deactivationRaceBook($this->cut, $this->member, 'book.start'),
    ])->holding(LockedDeactivation::LOCKED, 'book.start')->start();
    $run->release();
    $run->awaitCheckpoint('leave', LockedDeactivation::LOCKED);
    $run->releaseCheckpoint('book.start');
    $waiting = lockWaiter('select id, status, is_implicit from staff');
    $bookedWhileLeaving = $run->hasOutcome('book');
    $run->releaseCheckpoint(LockedDeactivation::LOCKED);
    $outcomes = $run->wait();

    expect($waiting['wait_event'])->toBeIn(['transactionid', 'tuple'])
        ->and($bookedWhileLeaving)->toBeFalse()
        ->and(returnedArray($outcomes['leave']))->toBe(['gone' => true, 'left' => []])
        ->and($outcomes['book']->threw())->toBeTrue()
        ->and($outcomes['book']->exceptionClass)->toBe(ChainUnavailable::class)
        ->and(DB::table('tenant_acme.bookings')->count())->toBe(0);
});
