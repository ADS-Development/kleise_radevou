<?php

declare(strict_types=1);

namespace App\Infrastructure\Db;

use App\Application\Clock;
use App\Domain\Booking\LockKeySet;
use App\Domain\Booking\StaffBlock;
use App\Tenancy\Tenant;
use Illuminate\Database\Connection;

/**
 * The bookings still to come, handed over when the business's own row and its team take each
 * other's place (BusinessRow): to the first member to become active, and back to the row once the
 * last one goes. Time is refused per staff row, by the masks and by the exclusion constraint, so a
 * booking left on a row that no longer serves would stop nobody taking the same time again on the
 * one that does, and one person would have two customers at once.
 *
 * Only the staff id of a blocking item changes; its time, its price and the booking stand, and
 * nobody is written to. An item over, or no longer blocking, stays where it was done. One that
 * falls over a booking the new row already holds stays too, since one row cannot hold both.
 *
 * **The locks.** Whoever swaps the two takes the business's row for update first, so no two swaps
 * cross. A booking being taken locks its staff-days and then its member's row, so the days of the
 * bookings to hand over are locked before the row (reserve), and again with the days they arrive
 * on once the row is held, by when no booking can be landing on either. Locking a day also moves
 * its revision, which is what drops the masks a cache holds of it.
 */
final readonly class BusinessRowBookings
{
    /** A row's blocking items not yet over. */
    private const string COMING = 'item.staff_id = ? and item.blocks and item.block_end_utc > ?::timestamptz';

    public function __construct(private LockManager $locks, private Clock $clock) {}

    /** The business's own row, by id, or null where a business has none. Nothing is locked. */
    public function row(Connection $connection, Tenant $tenant): ?int
    {
        $id = $connection->table($tenant->schema_name.'.staff')->where('is_implicit', true)->value('id');

        return is_int($id) ? $id : null;
    }

    /** Whether any member is active, the one given left out. */
    public function team(Connection $connection, Tenant $tenant, ?int $without = null): bool
    {
        return $connection->table($tenant->schema_name.'.staff')
            ->where('is_implicit', false)
            ->where('status', 'active')
            ->when($without !== null, fn ($query) => $query->where('id', '<>', $without))
            ->exists();
    }

    /** Locks the days of the bookings a row may be about to hand over. */
    public function reserve(Connection $connection, Tenant $tenant, int $from): void
    {
        $this->lock($connection, $tenant, $this->coming($connection, $tenant, $from), [$from]);
    }

    /** Hands the coming bookings of one row to the other. */
    public function pass(Connection $connection, Tenant $tenant, int $from, int $to): void
    {
        $coming = $this->coming($connection, $tenant, $from);

        if ($coming === []) {
            return;
        }

        $this->lock($connection, $tenant, $coming, [$from, $to]);
        $connection->update(
            'update '.$tenant->schema_name.'.booking_items item set staff_id = ?, updated_at = now() where '.self::COMING
                .' and not exists (select 1 from '.$tenant->schema_name.'.booking_items taken where taken.staff_id = ? and taken.blocks and taken.block_span && item.block_span)',
            [$to, $from, $this->now(), $to],
        );
    }

    /**
     * @return list<StaffBlock>
     */
    private function coming(Connection $connection, Tenant $tenant, int $from): array
    {
        $shape = RowShape::of('booking_items', $tenant);
        $rows = $connection->select(
            'select item.block_start_utc::text as block_start, item.block_end_utc::text as block_end from '.$tenant->schema_name.'.booking_items item where '.self::COMING,
            [$from, $this->now()],
            false,
        );

        return array_values(array_map(function (mixed $row) use ($shape, $from): StaffBlock {
            $row = $shape->row($row);

            return new StaffBlock($from, SqlText::readInstant($shape->string($row->block_start ?? null)), SqlText::readInstant($shape->string($row->block_end ?? null)));
        }, $rows));
    }

    /**
     * Locks the days of the blocks for each of the rows, in the one order every writer takes.
     *
     * @param  list<StaffBlock>  $blocks
     * @param  list<int>  $staffIds
     */
    private function lock(Connection $connection, Tenant $tenant, array $blocks, array $staffIds): void
    {
        if ($blocks === []) {
            return;
        }

        $each = array_map(fn (int $id): array => array_map(fn (StaffBlock $block): StaffBlock => new StaffBlock($id, $block->start, $block->end), $blocks), $staffIds);
        $this->locks->lock($connection, LockKeySet::forBlocks(array_merge(...$each), $tenant->zone()));
    }

    private function now(): string
    {
        return SqlText::instant($this->clock->now());
    }
}
