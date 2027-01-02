<?php

declare(strict_types=1);

namespace App\Infrastructure\Db;

use App\Application\Checkpoint;
use App\Application\Clock;
use App\Application\Dto\BookingRecord;
use App\Domain\Availability\AvailabilityRule;
use App\Domain\Enum\BookingStatus;
use App\Tenancy\Tenant;
use Closure;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\Connection;

/**
 * A save of a member's hours, their pattern, one date's own hours, the business's opening hours or
 * the one week setup gives every member, written only once somebody has answered for the bookings it leaves outside them.
 *
 * **Which bookings are asked about.** Those AnsweredWrite counts with a service of the member's
 * that has not ended yet, which the hours held whole before the save and no longer do after it. A
 * booking already outside the hours is not this save's doing, and one the new hours still hold is
 * nobody's question. The hours are those the availability engine reads, overrides, repeat and the
 * pattern's end among them (MasksFromRows::windowsOf), so one save is compared on every date a
 * booking stands on, however far ahead.
 *
 * **How a service is compared.** On the tenant's wall clock, date by date, as the Calendar marks a
 * block outside the hours (outsideHours in calendar/model.ts): on every date it touches, its own
 * part of that date lies inside one stretch of work, windows that touch read as one.
 *
 * **Why the lock.** The save takes each member's row for update, in the order of their ids, which a booking being taken holds
 * with a key share while it reads the hours (BookingWriter::activeStaff). So a booking either
 * lands first and is among those read here, or reads the new hours. None lands unseen.
 */
final readonly class LockedHours
{
    /** Reached once the member's row is locked and before anything is written. */
    public const string LOCKED = 'hours.locked';

    /** What a wall-clock date ends at, in the spelling the comparison uses. */
    private const string MIDNIGHT = '24:00:00';

    public function __construct(private AnsweredWrite $answered, private Clock $clock) {}

    /**
     * Runs the save, which answers whether the member it names exists, and answers the bookings it
     * left outside the hours, soonest first, or null where there is no such member. A list is the
     * members one save gives the same week to, and null is the implicit member, the one the
     * opening hours belong to.
     *
     * @param  int|list<int>|null  $staff
     * @param  list<array{uuid: string, status: string}>|null  $seen
     * @param  Closure(): bool  $write
     * @return list<BookingRecord>|null
     *
     * @throws BookingsInside when the bookings left outside differ from those seen; nothing is written
     * @throws Busy when the lock was not granted in time
     * @throws RetriesExhausted when the save lost to a concurrent transaction
     * @throws BudgetExceeded when a statement was cancelled past its time
     */
    public function save(Tenant $tenant, int|array|null $staff, ?array $seen, Closure $write): ?array
    {
        $found = true;

        $left = $this->answered->run($tenant, $seen, function (Connection $connection) use ($tenant, $staff, $write, &$found): array {
            $rows = $connection->table($tenant->schema_name.'.staff');
            $members = array_values(array_filter(
                ($staff === null ? $rows->where('is_implicit', true) : $rows->whereIn('id', (array) $staff))->orderBy('id')->lockForUpdate()->pluck('id')->all(),
                is_int(...),
            ));
            Checkpoint::reach(self::LOCKED);

            $held = [];

            foreach ($members as $member) {
                $services = $this->services($connection, $tenant, $member);
                $before = $this->hours($connection, $tenant, $member, self::dates($services));
                $held[$member] = array_filter($services, fn (array $parts): bool => self::held($parts, $before));
            }

            $found = $write();
            $outside = [];

            foreach ($held as $member => $services) {
                $after = $this->hours($connection, $tenant, $member, self::dates($services));
                array_push($outside, ...array_keys(array_filter($services, fn (array $parts): bool => ! self::held($parts, $after))));
            }

            return $outside === [] ? [] : AnsweredWrite::holding(
                $connection,
                $tenant,
                'where item.booking_id = booking.id and item.id = any(?::bigint[])',
                [SqlText::bigintArray($outside)],
            );
        });

        return $found ? $left : null;
    }

    /**
     * The member's services not yet over, by item id, each as the part of every date it touches on
     * the tenant's wall clock.
     *
     * @return array<int, array<string, array{string, string}>>
     */
    private function services(Connection $connection, Tenant $tenant, int $staffId): array
    {
        $statuses = implode(', ', array_map(SqlText::literal(...), [BookingStatus::Confirmed, BookingStatus::AwaitingApproval, BookingStatus::AwaitingPayment]));
        $rows = $connection->select(
            'select item.id, item.start_utc::text as start_utc, item.end_utc::text as end_utc'
                .' from '.$tenant->schema_name.'.booking_items item'
                .' join '.$tenant->schema_name.'.bookings booking on booking.id = item.booking_id'
                .' where item.staff_id = ? and item.end_utc > ?::timestamptz and booking.status in ('.$statuses.')',
            [$staffId, SqlText::instant($this->clock->now())],
        );
        $shape = RowShape::of('booking_items', $tenant);
        $zone = $tenant->zone();
        $services = [];

        foreach ($rows as $row) {
            $row = $shape->row($row);
            $services[$shape->int($row->id ?? null)] = self::parts(
                SqlText::readInstant($shape->string($row->start_utc ?? null))->setTimezone($zone),
                SqlText::readInstant($shape->string($row->end_utc ?? null))->setTimezone($zone),
            );
        }

        return $services;
    }

    /**
     * A range of the wall clock cut at midnight: by date, where it starts and where it ends there.
     *
     * @return array<string, array{string, string}>
     */
    private static function parts(DateTimeImmutable $start, DateTimeImmutable $end): array
    {
        $parts = [];
        $last = $end->format('Y-m-d');
        $utc = new DateTimeZone('UTC');

        for ($date = $start->format('Y-m-d'); $date <= $last; $date = (new DateTimeImmutable($date, $utc))->modify('+1 day')->format('Y-m-d')) {
            $from = $date === $start->format('Y-m-d') ? $start->format('H:i:s') : '00:00:00';
            $to = $date === $last ? $end->format('H:i:s') : self::MIDNIGHT;

            if ($from < $to) {
                $parts[$date] = [$from, $to];
            }
        }

        return $parts;
    }

    /**
     * @param  array<int, array<string, array{string, string}>>  $services
     * @return list<string>
     */
    private static function dates(array $services): array
    {
        $dates = array_keys(array_merge([], ...array_values($services)));
        sort($dates);

        return $dates;
    }

    /**
     * The member's stretches of work on each date, windows that touch read as one.
     *
     * @param  list<string>  $dates
     * @return array<string, list<array{string, string}>>
     */
    private function hours(Connection $connection, Tenant $tenant, int $staffId, array $dates): array
    {
        $windows = MasksFromRows::forSchema($connection, $tenant->schema_name)->windowsOf([$staffId], $dates)[$staffId] ?? [];

        return array_map(function (array $rules): array {
            $stretches = [];
            $ordered = array_map(fn (AvailabilityRule $rule): array => [$rule->start->format(), $rule->end->format()], $rules);
            sort($ordered);

            foreach ($ordered as [$start, $end]) {
                $at = count($stretches) - 1;

                if ($at >= 0 && $start <= $stretches[$at][1]) {
                    $stretches[$at][1] = max($end, $stretches[$at][1]);
                } else {
                    $stretches[] = [$start, $end];
                }
            }

            return $stretches;
        }, $windows);
    }

    /**
     * Whether the hours hold every part of a service whole.
     *
     * @param  array<string, array{string, string}>  $parts
     * @param  array<string, list<array{string, string}>>  $hours
     */
    private static function held(array $parts, array $hours): bool
    {
        return array_all($parts, fn (array $part, string $date): bool => array_any(
            $hours[$date] ?? [],
            fn (array $stretch): bool => $stretch[0] <= $part[0] && $part[1] <= $stretch[1],
        ));
    }
}
