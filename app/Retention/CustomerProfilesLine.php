<?php

declare(strict_types=1);

namespace App\Retention;

use App\Application\Clock;
use App\Tenancy\Tenant;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;

/**
 * A customer's profile: kept as long as the customer is (CustomersLine::gone), so it follows the
 * bookings' period. The bookings line takes the person off a booking 24 months after its last
 * segment ends, and runs before this line, so the profile goes in the run that takes the
 * customer's last booking, and a customer the business wrote down itself keeps theirs for the same
 * period without one.
 */
final readonly class CustomerProfilesLine implements TenantLine
{
    public function __construct(private DatabaseManager $db, private Clock $clock) {}

    public function table(): string
    {
        return 'customer_profiles';
    }

    public function apply(Tenant $tenant): int
    {
        return $this->db->connection()->transaction(fn (Connection $db): int => $db->delete(
            sprintf('delete from %1$s.customer_profiles profile using %1$s.customers customer where customer.id = profile.customer_id and %2$s', $tenant->schema_name, CustomersLine::gone($tenant)),
            [Cutoff::before($this->clock, CustomersLine::KEPT)],
        ));
    }
}
