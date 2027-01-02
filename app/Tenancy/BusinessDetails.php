<?php

declare(strict_types=1);

namespace App\Tenancy;

use App\Infrastructure\Db\SqlText;
use App\Infrastructure\Db\TextArray;
use DateTimeImmutable;
use stdClass;

/**
 * Who a business is to the tax office, as business_details holds it: the one reader of the row for
 * every screen and for billing. A business that has given nothing has no row, and reads as null;
 * one that gave its number alone reads with the rest null. Nothing here is asked of the registry:
 * App\Jobs\CheckBusiness does that and writes what it learns through BusinessRecords.
 *
 * checkedAt is when the registry confirmed the number held, null for one it has not confirmed.
 * A found number may still be one that stopped its business, which active says.
 */
final readonly class BusinessDetails
{
    public const string FOUND = 'found';

    public const string NOT_FOUND = 'not_found';

    /** @param  list<string>  $activityCodes */
    public function __construct(
        public ?string $taxId,
        public string $country,
        public ?string $legalName,
        public ?string $taxOffice,
        public ?string $activity,
        public ?string $addressLine,
        public ?string $postalCode,
        public ?string $city,
        public ?string $invoiceEmail,
        public ?DateTimeImmutable $checkedAt,
        public ?string $lookupState,
        public int $lookups,
        public ?bool $active,
        public array $activityCodes,
        public ?DateTimeImmutable $reviewedAt,
    ) {}

    public static function of(Tenant $tenant): ?self
    {
        $row = $tenant->getConnection()->selectOne(
            sprintf(
                'select tax_id, country, legal_name, tax_office, activity, address_line, postal_code, city, invoice_email,
                        %s as checked_at, lookup_state, lookups, active, activity_codes::text as activity_codes, %s as reviewed_at
                 from business_details where tenant_id = ?',
                SqlText::instantColumn('checked_at'),
                SqlText::instantColumn('reviewed_at'),
            ),
            [$tenant->id],
        );

        if (! $row instanceof stdClass) {
            return null;
        }

        $text = fn (string $column): ?string => is_string($row->{$column} ?? null) ? $row->{$column} : null;
        $instant = fn (string $column): ?DateTimeImmutable => ($value = $text($column)) === null ? null : SqlText::readInstant($value);

        return new self(
            taxId: $text('tax_id'),
            country: $text('country') ?? TaxNumber::GREECE,
            legalName: $text('legal_name'),
            taxOffice: $text('tax_office'),
            activity: $text('activity'),
            addressLine: $text('address_line'),
            postalCode: $text('postal_code'),
            city: $text('city'),
            invoiceEmail: $text('invoice_email'),
            checkedAt: $instant('checked_at'),
            lookupState: $text('lookup_state'),
            lookups: is_int($row->lookups ?? null) ? $row->lookups : 0,
            active: is_bool($row->active ?? null) ? $row->active : null,
            activityCodes: TextArray::decode($text('activity_codes') ?? '{}'),
            reviewedAt: $instant('reviewed_at'),
        );
    }

    /** The number as its country writes it, or null where the business gave none. */
    public function shownTaxId(): ?string
    {
        return $this->taxId === null ? null : TaxNumber::shown($this->country, $this->taxId);
    }

    /** Whether the registry is still to be asked about the number held: Greek, unanswered and under the limit. */
    public function awaitsRegistry(): bool
    {
        return $this->taxId !== null && $this->country === TaxNumber::GREECE && $this->lookupState === null && $this->lookups < BusinessRecords::LOOKUPS_MAX;
    }
}
