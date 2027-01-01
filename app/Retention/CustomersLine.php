<?php

declare(strict_types=1);

namespace App\Retention;

use App\Application\Clock;
use App\Tenancy\Tenant;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;

/**
 * A customer's row: kept while a booking is theirs and deleted once none is, so it follows the
 * bookings' period. A customer the business wrote down itself, added, edited or imported, is kept
 * as long without a booking, 24 months from when it last did, and then goes the same way. Run
 * after the bookings line, which takes the person off a booking, and after the profiles' and the
 * notes' lines, which take what hangs on the customer by the same rule (gone()).
 */
final readonly class CustomersLine implements TenantLine
{
    /** How long a customer the business wrote down is kept with no booking: the bookings' period. */
    public const string KEPT = BookingCustomersLine::KEPT;

    public function __construct(private DatabaseManager $db, private Clock $clock) {}

    public function table(): string
    {
        return 'customers';
    }

    public function apply(Tenant $tenant): int
    {
        return $this->db->connection()->transaction(fn (Connection $db): int => $db->delete(
            sprintf('delete from %s.customers customer where %s', $tenant->schema_name, self::gone($tenant)),
            [Cutoff::before($this->clock, self::KEPT)],
        ));
    }

    /**
     * Whether the customer aliased customer is kept no longer; it binds the cutoff.
     */
    public static function gone(Tenant $tenant): string
    {
        return sprintf(
            '(customer.kept_at is null or customer.kept_at < ?::timestamptz) and not exists (select 1 from %s.bookings booking where booking.customer_id = customer.id)',
            $tenant->schema_name,
        );
    }
}
