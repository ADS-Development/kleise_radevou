<?php

declare(strict_types=1);

namespace App\Infrastructure\Db;

use App\Application\Clock;
use App\Application\Dto\CustomerRecord;
use App\Tenancy\Tenant;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use LogicException;

/**
 * The customers the business writes down itself: one added by hand, and the name, address and phone
 * of one it has, edited. Either stamps kept_at with the Clock's instant, so the row leads over what
 * the bookings say and is kept without one (tenant migration 000043).
 *
 * An edit reaches the customer's bookings still ahead: where one carries the name, the address or
 * the phone the customer showed before the edit, or carries no address or phone, it takes the new
 * one, so the calendar shows the corrected name and a message goes to the corrected address. A
 * booking made under another name or address keeps it, and a booking already past keeps what it
 * was made with. Nothing is mailed by an edit.
 */
final readonly class CustomerCards
{
    public function __construct(private DatabaseManager $db, private Clock $clock) {}

    /** Writes a new customer down and answers their id. */
    public function add(Tenant $tenant, string $name, ?string $email, ?string $phone): int
    {
        $now = SqlText::instant($this->clock->now());
        $id = $this->db->connection()->scalar(
            sprintf('insert into %s.customers (name, email, phone, kept_at, created_at, updated_at) values (?, ?, ?, ?::timestamptz, ?::timestamptz, ?::timestamptz) returning id', $tenant->schema_name),
            [$name, $email, $phone, $now, $now, $now],
        );

        return is_int($id) ? $id : throw new LogicException('The customer insert answered no id.');
    }

    /** Writes a customer's name, address and phone, and carries them to the bookings ahead. */
    public function edit(Tenant $tenant, CustomerRecord $was, string $name, ?string $email, ?string $phone): void
    {
        $schema = $tenant->schema_name;
        $now = SqlText::instant($this->clock->now());
        $ahead = implode(', ', array_map(SqlText::literal(...), BookingRecords::AHEAD));

        $this->db->connection()->transaction(function (Connection $db) use ($schema, $now, $ahead, $was, $name, $email, $phone): void {
            $db->update(
                sprintf('update %s.customers set name = ?, email = ?, phone = ?, kept_at = ?::timestamptz, import_id = null, updated_at = ?::timestamptz where id = ?', $schema),
                [$name, $email, $phone, $now, $now, $was->id],
            );
            $db->update(
                sprintf(
                    'update %1$s.bookings booking set'
                    .' customer_name = case when customer_name = ? then ? else customer_name end,'
                    .' customer_email = case when customer_email is null or customer_email = ?::citext then ?::citext else customer_email end,'
                    .' customer_phone = case when customer_phone is null or customer_phone = ? then ? else customer_phone end'
                    .' where booking.customer_id = ? and booking.status in (%2$s)'
                    .' and exists (select 1 from %1$s.booking_items item where item.booking_id = booking.id and item.start_utc > ?::timestamptz)',
                    $schema,
                    $ahead,
                ),
                [$was->names[0], $name, $was->email, $email, $was->phones[0] ?? null, $phone, $was->id, $now],
            );

            foreach (['customer_profiles', 'customer_notes'] as $table) {
                $db->update(sprintf('update %s.%s set email = lower(?) where customer_id = ?', $schema, $table), [$email, $was->id]);
            }
        });
    }
}
