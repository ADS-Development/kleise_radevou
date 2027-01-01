<?php

declare(strict_types=1);

namespace App\Retention;

use App\Application\Clock;
use App\Tenancy\Tenant;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;

/**
 * A customer's notes: kept as long as the customer is, as their profile is (CustomerProfilesLine),
 * whether or not a profile row was ever written. Run after the bookings line, so the notes go in
 * the run that takes the customer's last booking. A note may hold health data, which is why it is
 * kept no longer than the person.
 */
final readonly class CustomerNotesLine implements TenantLine
{
    public function __construct(private DatabaseManager $db, private Clock $clock) {}

    public function table(): string
    {
        return 'customer_notes';
    }

    public function apply(Tenant $tenant): int
    {
        return $this->db->connection()->transaction(fn (Connection $db): int => $db->delete(
            sprintf('delete from %1$s.customer_notes note using %1$s.customers customer where customer.id = note.customer_id and %2$s', $tenant->schema_name, CustomersLine::gone($tenant)),
            [Cutoff::before($this->clock, CustomersLine::KEPT)],
        ));
    }
}
