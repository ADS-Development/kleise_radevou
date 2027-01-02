<?php

use App\Application\ChainUnavailable;
use App\Application\Checkpoint;
use App\Application\Clock;
use App\Application\Dto\Customer;
use App\Application\Dto\HoldRequest;
use App\Application\Dto\Intake;
use App\Application\Dto\SegmentChoice;
use App\Application\HoldBooking;
use App\Domain\Audit\Actor;
use App\Domain\Enum\BookingSource;
use App\Infrastructure\Db\LockedActivation;
use App\Infrastructure\Db\Pool;
use App\Infrastructure\HoldBookingFactory;
use App\Tenancy\Tenant;
use Illuminate\Support\Facades\DB;
use Tests\Concurrency\Harness\ConcurrentRun;
use Tests\Support\FixedClock;

/*
 * The first member coming into service against a booking being taken on the business's own row at
 * the same moment, two processes and a real row lock. The booking holds that row by a key share
 * before it is validated, so either it goes first and passes to the member with the rest, or the
 * member goes first and the booking finds the row taking none. Either way one person never has two
 * customers at the same time. On acme, as the deactivation's own race is.
 */

beforeEach(function () {
    DB::statement('drop schema if exists tenant_acme cascade');
    provisionTenant('acme');
    $this->cut = DB::table('tenant_acme.services')->insertGetId(serviceRow('Cut', ['duration_min' => 60, 'price_minor' => 2500]));
    DB::table('tenant_acme.service_staff')->insert(['service_id' => $this->cut, 'staff_id' => activationRaceRow()]);
});

afterEach(function () {
    ConcurrentRun::abandonAll();
    DB::statement('drop schema if exists tenant_acme cascade');
});

/** The business's own row, by id. */
function activationRaceRow(): int
{
    $id = DB::table('tenant_acme.staff')->where('is_implicit', true)->value('id');
    assert(is_int($id));

    return $id;
}

/** A worker that books the Cut on the business's own row by hand. */
function activationRaceBook(int $serviceId, int $staffId, string $gate): Closure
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

/** A worker that adds the first member, who does the Cut. */
function activationRaceJoin(int $serviceId, string $gate): Closure
{
    return function () use ($serviceId, $gate): array {
        app()->instance(Clock::class, FixedClock::at('2026-09-30 12:00:00'));
        Checkpoint::reach($gate);

        return ['joined' => app(LockedActivation::class)->insert(Tenant::query()->where('slug', 'acme')->sole(), ['name' => 'The Owner', 'status' => 'active'], [$serviceId])];
    };
}

it('makes the first member wait behind a booking standing validated on the business\'s row, then take it over', function () {
    $run = ConcurrentRun::of([
        'book' => activationRaceBook($this->cut, activationRaceRow(), 'book.start'),
        'join' => activationRaceJoin($this->cut, 'join.start'),
    ])->holding(HoldBooking::AFTER_VALIDATION, 'join.start')->start();
    $run->release();
    $run->awaitCheckpoint('book', HoldBooking::AFTER_VALIDATION);
    $run->releaseCheckpoint('join.start');
    $waiting = lockWaiter('select "id" from');
    $joinedWhileBookingStood = $run->hasOutcome('join');
    $run->releaseCheckpoint(HoldBooking::AFTER_VALIDATION);
    $outcomes = $run->wait();
    $joined = returnedArray($outcomes['join']);

    expect($waiting['wait_event'])->toBeIn(['transactionid', 'tuple'])
        ->and($joinedWhileBookingStood)->toBeFalse()
        ->and(returnedArray($outcomes['book'])['booked'])->toBe(DB::table('tenant_acme.bookings')->value('uuid'))
        ->and(DB::table('tenant_acme.booking_items')->pluck('staff_id')->all())->toBe([$joined['joined']]);
});

it('makes a booking on the business\'s row wait behind the first member, then find the row taking none and be refused whole', function () {
    $run = ConcurrentRun::of([
        'join' => activationRaceJoin($this->cut, 'join.start'),
        'book' => activationRaceBook($this->cut, activationRaceRow(), 'book.start'),
    ])->holding(LockedActivation::LOCKED, 'book.start')->start();
    $run->release();
    $run->awaitCheckpoint('join', LockedActivation::LOCKED);
    $run->releaseCheckpoint('book.start');
    $waiting = lockWaiter('select id, status, is_implicit from staff');
    $bookedWhileJoining = $run->hasOutcome('book');
    $run->releaseCheckpoint(LockedActivation::LOCKED);
    $outcomes = $run->wait();

    expect($waiting['wait_event'])->toBeIn(['transactionid', 'tuple'])
        ->and($bookedWhileJoining)->toBeFalse()
        ->and(returnedArray($outcomes['join'])['joined'])->toBeInt()
        ->and($outcomes['book']->threw())->toBeTrue()
        ->and($outcomes['book']->exceptionClass)->toBe(ChainUnavailable::class)
        ->and(DB::table('tenant_acme.bookings')->count())->toBe(0);
});
