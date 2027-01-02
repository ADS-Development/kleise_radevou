<?php

declare(strict_types=1);

namespace App\Infrastructure\Db;

use App\Application\Checkpoint;
use App\Tenancy\Tenant;
use Closure;
use Illuminate\Database\Connection;

/**
 * A save that may bring a member into service, a new one or one coming back. The first active
 * member takes the place of the business's own row (BusinessRow), and with it the bookings that
 * row still has to come (BusinessRowBookings), in the transaction that writes the member: so the
 * time a customer already holds stays taken.
 *
 * **Why the lock.** A booking being taken on the business's row holds it with a key share until it
 * lands, and lands only while no member is active (BookingWriter::activeStaff). This write takes
 * that row for update before it reads what is on it: so a booking either lands first and is handed
 * over with the rest, or finds the member there and is refused. None is left behind.
 */
final readonly class LockedActivation
{
    /** Reached once the business's row is locked and before anything is written. */
    public const string LOCKED = 'activation.locked';

    public function __construct(
        private AnsweredWrite $answered,
        private StaffRecords $staff,
        private BusinessRowBookings $bookings,
    ) {}

    /**
     * Inserts a member and answers the id, StaffRecords::insert's.
     *
     * @param  array<string, mixed>  $columns
     * @param  list<int>  $serviceIds
     *
     * @throws Busy when the lock was not granted in time
     * @throws RetriesExhausted when the save lost to a concurrent transaction
     * @throws BudgetExceeded when a statement was cancelled past its time
     */
    public function insert(Tenant $tenant, array $columns, array $serviceIds): int
    {
        $id = 0;
        $this->write($tenant, function () use ($tenant, $columns, $serviceIds, &$id): int {
            return $id = $this->staff->insert($tenant, $columns, $serviceIds);
        });

        return $id;
    }

    /**
     * Saves a member and answers whether they exist, StaffRecords::update's.
     *
     * @param  array<string, mixed>  $columns
     * @param  list<int>|null  $serviceIds
     *
     * @throws Busy when the lock was not granted in time
     * @throws RetriesExhausted when the save lost to a concurrent transaction
     * @throws BudgetExceeded when a statement was cancelled past its time
     */
    public function update(Tenant $tenant, int $id, array $columns, ?array $serviceIds): bool
    {
        $found = false;
        $this->write($tenant, function () use ($tenant, $id, $columns, $serviceIds, &$found): int {
            $found = $this->staff->update($tenant, $id, $columns, $serviceIds);

            return $id;
        });

        return $found;
    }

    /**
     * @param  Closure(): int  $save  the member written, answered by id
     */
    private function write(Tenant $tenant, Closure $save): void
    {
        $this->answered->run($tenant, null, function (Connection $connection) use ($tenant, $save): array {
            $row = $this->bookings->row($connection, $tenant);

            if ($row !== null && ! $this->bookings->team($connection, $tenant)) {
                $this->bookings->reserve($connection, $tenant, $row);
            }

            $connection->table($tenant->schema_name.'.staff')->where('id', $row)->lockForUpdate()->value('id');
            Checkpoint::reach(self::LOCKED);

            $served = $this->bookings->team($connection, $tenant);
            $member = $save();

            if ($row !== null && ! $served && $this->bookings->team($connection, $tenant)) {
                $this->bookings->pass($connection, $tenant, $row, $member);
            }

            return [];
        });
    }
}
