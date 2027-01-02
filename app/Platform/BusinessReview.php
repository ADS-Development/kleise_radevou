<?php

declare(strict_types=1);

namespace App\Platform;

use App\Tenancy\BusinessDetails;
use App\Tenancy\BusinessRecords;
use App\Tenancy\TaxNumber;
use App\Tenancy\Tenant;
use App\Tenancy\TenantStatus;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use stdClass;
use UnexpectedValueException;

/**
 * The businesses an operator should look at, and why. Nothing here closes a door: a business whose
 * tax number the registry does not know, whose business has stopped, or whose activities are none
 * the platform is for, works as every other does until an operator decides.
 *
 * The reasons are worked out when they are read and stored nowhere, from the row, the list of
 * relevant activities as it now stands and the other businesses' numbers, so adding an activity
 * clears every business it covers at once. An operator who lets a business be takes it off the
 * list, until its number changes or the registry is asked again.
 */
final readonly class BusinessReview
{
    public const int PAGE_SIZE = 25;

    /** Every reason a business is on the list, as the screen words them. */
    public const array REASONS = ['not_found', 'inactive', 'activity', 'shared', 'abroad', 'unanswered'];

    public function __construct(private DatabaseManager $db, private BusinessRecords $records) {}

    /**
     * One page of the businesses to look at, the newest first, and how many there are in all.
     *
     * @return array{rows: list<array{slug: string, name: string, tax_id: string, legal_name: string|null, activity: string|null, reasons: list<string>}>, total: int}
     */
    public function page(int $page): array
    {
        $from = sprintf(
            'from (select d.*, t.slug, t.name, %s as reasons from business_details d join tenants t on t.id = d.tenant_id
             where d.reviewed_at is null and d.tax_id is not null and t.status not in (%s)) flagged
             where cardinality(reasons) > 0',
            self::reasonsColumn(),
            self::shut(),
        );
        $total = $this->connection()->scalar('select count(*) '.$from);
        $rows = $this->connection()->select(
            'select slug, name, country, tax_id, legal_name, activity, array_to_string(reasons, \',\') as reasons '.$from.' order by created_at desc, tenant_id desc limit ? offset ?',
            [self::PAGE_SIZE, ($page - 1) * self::PAGE_SIZE],
        );

        return [
            'rows' => array_map(self::row(...), array_values($rows)),
            'total' => is_int($total) ? $total : throw new UnexpectedValueException('The businesses to look at counted no integer.'),
        ];
    }

    /**
     * Why one business is worth a look, whether or not an operator already let it be.
     *
     * @return list<string>
     */
    public function reasons(Tenant $tenant): array
    {
        $reasons = $this->connection()->scalar('select array_to_string('.self::reasonsColumn().', \',\') from business_details d where d.tenant_id = ? and d.tax_id is not null', [$tenant->id]);

        return is_string($reasons) ? self::listed($reasons) : [];
    }

    /** How many open businesses have given no tax number yet, the ones from before it was asked for. */
    public function missing(): int
    {
        $missing = $this->connection()->scalar(sprintf(
            'select count(*) from tenants t where t.status not in (%s) and not exists (select 1 from business_details d where d.tenant_id = t.id and d.tax_id is not null)',
            self::shut(),
        ));

        return is_int($missing) ? $missing : 0;
    }

    /** The operator lets the business be. False where somebody already had, or there is nothing to look at. */
    public function letBe(Tenant $tenant, int $operatorId): bool
    {
        return $this->recorded($tenant, $operatorId, PlatformAuditAction::BusinessReviewed, $this->records->review(...));
    }

    /** The operator has the registry asked again. False where the business holds no Greek number. */
    public function askAgain(Tenant $tenant, int $operatorId): bool
    {
        return $this->recorded($tenant, $operatorId, PlatformAuditAction::BusinessRechecked, $this->records->askAgain(...));
    }

    /** @param  callable(Connection, int): bool  $write */
    private function recorded(Tenant $tenant, int $operatorId, PlatformAuditAction $action, callable $write): bool
    {
        return $this->connection()->transaction(function (Connection $db) use ($tenant, $operatorId, $action, $write): bool {
            if (! $write($db, $tenant->id)) {
                return false;
            }

            PlatformAudit::record($db, $operatorId, new PlatformAuditEntry($action), $tenant->id);

            return true;
        });
    }

    /**
     * The reasons of a business_details row aliased d, a text[] in REASONS' order. An activity
     * counts as relevant where any of the business's codes starts with a listed one, since a
     * salon's second activity is as good as its first.
     */
    private static function reasonsColumn(): string
    {
        return sprintf(
            "array_remove(array[
                case when d.lookup_state = '%s' then 'not_found' end,
                case when d.active = false then 'inactive' end,
                case when d.active and not exists (
                    select 1 from relevant_activities r, unnest(d.activity_codes) held (code) where starts_with(held.code, r.code)
                ) then 'activity' end,
                case when exists (
                    select 1 from business_details o join tenants ot on ot.id = o.tenant_id
                    where o.country = d.country and o.tax_id = d.tax_id and o.tenant_id <> d.tenant_id and ot.status not in (%s)
                ) then 'shared' end,
                case when d.country <> '%s' then 'abroad' end,
                case when d.country = '%3\$s' and d.lookup_state is null and d.lookups >= %d then 'unanswered' end
            ]::text[], null)",
            BusinessDetails::NOT_FOUND,
            self::shut(),
            TaxNumber::GREECE,
            BusinessRecords::LOOKUPS_MAX,
        );
    }

    /** The statuses of a row that is no open business: a signup nobody confirmed, and a closed one. */
    private static function shut(): string
    {
        return implode(', ', array_map(fn (TenantStatus $status): string => "'".$status->value."'", TenantStatus::schemaless()));
    }

    /** @return array{slug: string, name: string, tax_id: string, legal_name: string|null, activity: string|null, reasons: list<string>} */
    private static function row(mixed $row): array
    {
        if (! $row instanceof stdClass || ! is_string($row->slug) || ! is_string($row->name) || ! is_string($row->country) || ! is_string($row->tax_id) || ! is_string($row->reasons)) {
            throw new UnexpectedValueException('A business to look at came back in a shape this reader does not know.');
        }

        return [
            'slug' => $row->slug,
            'name' => $row->name,
            'tax_id' => TaxNumber::shown($row->country, $row->tax_id),
            'legal_name' => is_string($row->legal_name) ? $row->legal_name : null,
            'activity' => is_string($row->activity) ? $row->activity : null,
            'reasons' => self::listed($row->reasons),
        ];
    }

    /** @return list<string> */
    private static function listed(string $reasons): array
    {
        return array_values(array_intersect(self::REASONS, explode(',', $reasons)));
    }

    private function connection(): Connection
    {
        return $this->db->connection();
    }
}
