<?php

declare(strict_types=1);

namespace App\Infrastructure\Db;

use App\Application\Checkpoint;
use App\Application\Dto\BookingRecord;
use App\Domain\Booking\LockKey;
use App\Domain\Booking\LockKeySet;
use App\Tenancy\Tenant;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\Connection;

/**
 * A closure added the way the admin adds one over time that may already hold bookings: the
 * closure written and the bookings inside it read back in one transaction, under the same
 * staff-day locks a new booking takes, so no booking lands inside the closure without being
 * among those read.
 *
 * **Which bookings count.** Those AnsweredWrite counts, once however many of their services
 * overlap: for a person's closure, any of a booking's services held by that person; for the
 * business's, any service.
 * Overlap is half-open, in the tenant's zone: a booking that ends exactly when the closed time
 * starts, or starts exactly when it ends, is outside it. Every date of the run is closed, the
 * window applied on each, or the whole day with no window.
 *
 * **Why the locks.** A new booking locks the staff-days its blocks touch and only then reads the
 * closures in its way, so a closure that holds the same locks while it writes and reads either
 * goes first, and the booking then sees it and is refused, or goes second, and then reads the
 * booking. The person's days for a person's closure; every staff member's days for the
 * business's. Taking the locks bumps each staff-day's revision, as a booking's locks do.
 *
 * What was seen, the transaction and its failures are AnsweredWrite's.
 */
final readonly class LockedClosures
{
    /** Reached once the locks are held and before anything is written. */
    public const string LOCKED = 'closure.locked';

    public function __construct(
        private AnsweredWrite $answered,
        private LockManager $locks,
    ) {}

    /**
     * Writes the closure on every date from $date to $until inclusive and answers the bookings
     * inside it, soonest first; or writes nothing and throws BookingsInside when the bookings
     * inside differ from those seen, null meaning no list was seen at all.
     *
     * @param  list<array{uuid: string, status: string}>|null  $seen
     * @return list<BookingRecord>
     *
     * @throws BookingsInside
     * @throws Busy when a lock was not granted in time
     * @throws RetriesExhausted when the add lost to a concurrent transaction, by a deadlock or a serialization failure
     * @throws BudgetExceeded when a statement was cancelled past its time
     * @throws PreconditionFailed when the transaction is not at read committed, or the path did not land on the tenant's schema
     */
    public function add(Tenant $tenant, ?int $staffId, string $date, ?string $until, ?string $start, ?string $end, ?string $reason, ?array $seen): array
    {
        $dates = BlackoutRecords::dates($date, $until);

        return $this->answered->run($tenant, $seen, function (Connection $connection) use ($tenant, $staffId, $dates, $start, $end, $reason): array {
            $keys = [];

            foreach ($this->staffOf($connection, $tenant, $staffId) as $member) {
                foreach ($dates as $day) {
                    $keys[] = new LockKey($member, $day);
                }
            }

            if ($keys !== []) {
                $this->locks->lock($connection, LockKeySet::of(...$keys));
            }

            Checkpoint::reach(self::LOCKED);

            $connection->table($tenant->schema_name.'.blackouts')->insert(array_map(fn (string $day): array => [
                'staff_id' => $staffId,
                'date' => $day,
                'start_time' => $start,
                'end_time' => $end,
                'reason' => $reason,
            ], $dates));

            return self::inside($connection, $tenant, $staffId, $dates, $start, $end);
        });
    }

    /**
     * The staff members whose days the closure locks: the one for a person's closure, every one
     * for the business's.
     *
     * @return list<int>
     */
    private function staffOf(Connection $connection, Tenant $tenant, ?int $staffId): array
    {
        if ($staffId !== null) {
            return [$staffId];
        }

        $shape = RowShape::of('staff', $tenant);

        return array_values(array_map(
            fn (mixed $row): int => $shape->int($shape->row($row)->id ?? null),
            $connection->select(sprintf('select id from %s.staff order by id', $tenant->schema_name)),
        ));
    }

    /**
     * The bookings inside the closure, each by its id and its status, soonest first.
     *
     * @param  list<string>  $dates
     * @return list<array{uuid: string, status: string}>
     */
    private static function inside(Connection $connection, Tenant $tenant, ?int $staffId, array $dates, ?string $start, ?string $end): array
    {
        [$starts, $ends] = self::windows($dates, $start, $end);
        $zone = $tenant->zone()->getName();
        $bindings = [$starts, $ends, $zone, $zone];
        $person = '';

        if ($staffId !== null) {
            $person = ' and item.staff_id = ?';
            $bindings[] = $staffId;
        }

        return AnsweredWrite::holding(
            $connection,
            $tenant,
            'join unnest(?::timestamp[], ?::timestamp[]) as closed(starts, ends)'
            .' on item.start_utc < (closed.ends at time zone ?) and item.end_utc > (closed.starts at time zone ?)'
            .' where item.booking_id = booking.id'.$person,
            $bindings,
        );
    }

    /**
     * The closed time of each date as two arrays of wall-clock instants, the starts and the
     * ends, spelled as the database reads a timestamp array: the window on each date, or the
     * whole date with none, an end of 24:00 being the next date's midnight.
     *
     * @param  list<string>  $dates
     * @return array{string, string}
     */
    private static function windows(array $dates, ?string $start, ?string $end): array
    {
        // Wall-clock times with no zone of their own; the statement puts them in the tenant's.
        $naive = new DateTimeZone('UTC');
        $starts = [];
        $ends = [];

        foreach ($dates as $day) {
            $midnight = new DateTimeImmutable($day.' 00:00:00', $naive);
            $starts[] = $start === null ? $midnight : new DateTimeImmutable($day.' '.$start.':00', $naive);
            $ends[] = $end === null || $end === '24:00' ? $midnight->add(new DateInterval('P1D')) : new DateTimeImmutable($day.' '.$end.':00', $naive);
        }

        return [self::timestamps($starts), self::timestamps($ends)];
    }

    /**
     * @param  list<DateTimeImmutable>  $instants
     */
    private static function timestamps(array $instants): string
    {
        return '{'.implode(',', array_map(fn (DateTimeImmutable $instant): string => '"'.$instant->format('Y-m-d H:i:s').'"', $instants)).'}';
    }
}
