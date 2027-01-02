<?php

declare(strict_types=1);

namespace App\Infrastructure\Db;

use App\Application\Checkpoint;
use App\Application\Clock;
use App\Application\Dto\BookingRecord;
use App\Tenancy\Tenant;
use DateTimeZone;
use Illuminate\Database\Connection;

/**
 * A save that deactivates a member, written only once somebody has answered for the bookings the
 * member still holds: those AnsweredWrite counts with a service of the member's that has not
 * ended yet. A member already inactive is asked about nothing again, since those bookings were
 * answered for when the member went.
 *
 * With the last active member the business's own row serves again (BusinessRow), and the bookings
 * still to come pass to it (BusinessRowBookings), so their time stays taken there.
 *
 * **Why the lock.** A booking being taken reads its members' rows with a key share, and lands
 * only while each is active (BookingWriter::activeStaff). This write takes the member's row for
 * update, which that share waits for and which waits for it: so a booking either lands first and
 * is among those read here, or finds the member gone and is refused. None lands unseen.
 * The business's row is taken before it, as every save that swaps the two takes it.
 */
final readonly class LockedDeactivation
{
    /** Reached once the member's row is locked and before anything is written. */
    public const string LOCKED = 'deactivation.locked';

    public function __construct(
        private AnsweredWrite $answered,
        private StaffRecords $staff,
        private BusinessRowBookings $bookings,
        private Clock $clock,
    ) {}

    /**
     * Saves the member and answers the bookings left with them, soonest first, or null where no
     * such member exists.
     *
     * @param  array<string, mixed>  $columns
     * @param  list<int>|null  $serviceIds
     * @param  list<array{uuid: string, status: string}>|null  $seen
     * @return list<BookingRecord>|null
     *
     * @throws BookingsInside when the bookings left differ from those seen; nothing is written
     * @throws Busy when the lock was not granted in time
     * @throws RetriesExhausted when the save lost to a concurrent transaction
     * @throws BudgetExceeded when a statement was cancelled past its time
     */
    public function save(Tenant $tenant, int $id, array $columns, ?array $serviceIds, ?array $seen): ?array
    {
        $found = true;

        $left = $this->answered->run($tenant, $seen, function (Connection $connection) use ($tenant, $id, $columns, $serviceIds, &$found): array {
            $row = $this->bookings->row($connection, $tenant);

            if ($row !== null && ! $this->bookings->team($connection, $tenant, $id)) {
                $this->bookings->reserve($connection, $tenant, $id);
            }

            $connection->table($tenant->schema_name.'.staff')->where('id', $row)->lockForUpdate()->value('id');
            $status = $connection->table($tenant->schema_name.'.staff')->where('id', $id)->lockForUpdate()->value('status');
            Checkpoint::reach(self::LOCKED);
            $found = $this->staff->update($tenant, $id, $columns, $serviceIds);

            if (! $found || $status !== 'active') {
                return [];
            }

            $left = AnsweredWrite::holding(
                $connection,
                $tenant,
                'where item.booking_id = booking.id and item.staff_id = ? and item.end_utc > ?::timestamptz',
                [$id, $this->clock->now()->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s.uP')],
            );

            if ($row !== null && $row !== $id && ! $this->bookings->team($connection, $tenant)) {
                $this->bookings->pass($connection, $tenant, $id, $row);
            }

            return $left;
        });

        return $found ? $left : null;
    }
}
