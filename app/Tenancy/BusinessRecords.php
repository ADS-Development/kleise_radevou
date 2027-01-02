<?php

declare(strict_types=1);

namespace App\Tenancy;

use App\Application\Clock;
use App\Application\Registry\RegistryAnswer;
use App\Infrastructure\Db\SqlText;
use App\Infrastructure\Db\TextArray;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;

/**
 * The writes to business_details, each one statement: the number a signup gave, the owner's own
 * corrections, the registry's answer, and an operator asking again or letting a flagged business
 * be.
 *
 * What the registry said belongs to the number it was asked about. A save that changes the number
 * forgets the answer and the operator's look with it, and an answer lands only while the row still
 * holds the number asked for and no answer yet, so a slow one never describes a newer number. The
 * registry fills the details the owner left empty and never one they wrote.
 */
final readonly class BusinessRecords
{
    /**
     * The registry's answers one business may use before an operator asks again by hand: each
     * counts against the platform's monthly limit and tells the number's holder who looked, so a
     * business may not walk through other people's numbers.
     */
    public const int LOOKUPS_MAX = 5;

    /** The details an owner writes beside the number, in the form's order. */
    public const array DETAILS = ['legal_name', 'tax_office', 'activity', 'address_line', 'postal_code', 'city', 'invoice_email'];

    /** The details the registry can fill. */
    private const array REGISTERED = ['legal_name', 'tax_office', 'activity', 'address_line', 'postal_code', 'city'];

    public function __construct(private DatabaseManager $db, private Clock $clock) {}

    /** The number a signup gave, written in the reservation's own transaction. */
    public function open(Connection $db, int $tenantId, TaxNumber $number): void
    {
        $now = $this->now();
        $db->insert(
            'insert into business_details (tenant_id, tax_id, country, created_at, updated_at) values (?, ?, ?, ?::timestamptz, ?::timestamptz)',
            [$tenantId, $number->number, $number->country, $now, $now],
        );
    }

    /**
     * The owner's save: the number and every detail as the form held them.
     *
     * @param  array<string, string|null>  $details  by DETAILS
     */
    public function save(Tenant $tenant, TaxNumber $number, array $details): void
    {
        $now = $this->now();
        $columns = implode(', ', self::DETAILS);
        $values = array_map(fn (string $column): ?string => $details[$column] ?? null, self::DETAILS);
        $same = '(business_details.tax_id is not distinct from excluded.tax_id and business_details.country = excluded.country)';
        $kept = implode(', ', array_map(fn (string $column): string => sprintf('%1$s = case when %2$s then business_details.%1$s end', $column, $same), ['checked_at', 'lookup_state', 'active', 'reviewed_at']));

        $this->db->connection()->insert(
            sprintf(
                'insert into business_details (tenant_id, tax_id, country, %s, created_at, updated_at)
                 values (?, ?, ?, %s, ?::timestamptz, ?::timestamptz)
                 on conflict (tenant_id) do update set tax_id = excluded.tax_id, country = excluded.country, %s, %s,
                    activity_codes = case when %s then business_details.activity_codes else \'{}\' end, updated_at = excluded.updated_at',
                $columns,
                implode(', ', array_fill(0, count(self::DETAILS), '?')),
                implode(', ', array_map(fn (string $column): string => $column.' = excluded.'.$column, self::DETAILS)),
                $kept,
                $same,
            ),
            [$tenant->id, $number->number, $number->country, ...$values, $now, $now],
        );
    }

    /** The registry's answer about a number, landing only where the row still waits for it. */
    public function settle(int $tenantId, string $number, RegistryAnswer $answer): bool
    {
        $now = $this->now();
        $business = $answer->business;
        $landing = ' where tenant_id = ? and tax_id = ? and country = ? and lookup_state is null';
        $row = [$tenantId, $number, TaxNumber::GREECE];

        if ($business === null) {
            return $this->db->connection()->update(
                'update business_details set lookup_state = ?, lookups = lookups + 1, updated_at = ?::timestamptz'.$landing,
                [BusinessDetails::NOT_FOUND, $now, ...$row],
            ) === 1;
        }

        $filled = implode(', ', array_map(fn (string $column): string => sprintf('%1$s = coalesce(%1$s, ?)', $column), self::REGISTERED));

        return $this->db->connection()->update(
            'update business_details set lookup_state = ?, lookups = lookups + 1, checked_at = ?::timestamptz, active = ?::boolean,
                activity_codes = ?::text[], '.$filled.', updated_at = ?::timestamptz'.$landing,
            [
                BusinessDetails::FOUND, $now, $business->active ? 'true' : 'false', TextArray::encode($business->activityCodes),
                $business->legalName, $business->taxOffice, $business->activity, $business->addressLine, $business->postalCode, $business->city,
                $now, ...$row,
            ],
        ) === 1;
    }

    /** An operator's wish to ask the registry again: the answer held is forgotten and the count starts over. */
    public function askAgain(Connection $db, int $tenantId): bool
    {
        return $db->update(
            'update business_details set lookup_state = null, checked_at = null, active = null, activity_codes = \'{}\', lookups = 0, reviewed_at = null, updated_at = ?::timestamptz
             where tenant_id = ? and tax_id is not null and country = ?',
            [$this->now(), $tenantId, TaxNumber::GREECE],
        ) === 1;
    }

    /** An operator looked at the business and lets it be. */
    public function review(Connection $db, int $tenantId): bool
    {
        $now = $this->now();

        return $db->update(
            'update business_details set reviewed_at = ?::timestamptz, updated_at = ?::timestamptz where tenant_id = ? and reviewed_at is null',
            [$now, $now, $tenantId],
        ) === 1;
    }

    /**
     * The businesses still to be asked about, oldest first: open, Greek, unanswered and under the
     * limit.
     *
     * @return list<int>
     */
    public function awaiting(int $limit): array
    {
        $ids = $this->db->connection()->table('business_details as d')
            ->join('tenants as t', 't.id', '=', 'd.tenant_id')
            ->where('t.status', TenantStatus::Active->value)
            ->whereNotNull('d.tax_id')
            ->where('d.country', TaxNumber::GREECE)
            ->whereNull('d.lookup_state')
            ->where('d.lookups', '<', self::LOOKUPS_MAX)
            ->orderBy('d.created_at')
            ->orderBy('d.tenant_id')
            ->limit($limit)
            ->pluck('d.tenant_id')
            ->all();

        return array_values(array_filter($ids, is_int(...)));
    }

    private function now(): string
    {
        return SqlText::instant($this->clock->now());
    }
}
