<?php

declare(strict_types=1);

namespace App\OwnDomain;

use App\Application\Clock;
use App\Infrastructure\Db\SqlText;
use App\Notifications\DomainNotice;
use App\Platform\AccountOwners;
use App\Tenancy\Tenant;
use App\Tenancy\TenantUrls;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\UniqueConstraintViolationException;
use Psr\Log\LoggerInterface;
use stdClass;

/**
 * The businesses' own domains: connecting one, letting it go and, every few minutes, checking it.
 *
 * A new domain waits until its DNS record names the value given to this business alone, then until
 * the provider has its certificate and it opens our page from outside; only then does it serve. The
 * record is the owner's word for which business the domain is for. One that serves is opened again at every check, and after the third miss
 * in a row, so one slow answer changes nothing, its visitors on the subdomain are kept there and
 * the owners are told. It keeps serving whoever does reach it, and is live again at the first
 * answer. No call to the provider is made inside a transaction, and each change of state is one
 * guarded statement, so two checks at once tell the owners once.
 *
 * A removed row stays until the provider has let the host go. A host another business typed and
 * never opened in a week holds nobody back.
 */
final readonly class OwnDomains
{
    /** The misses in a row that stop a live domain. */
    public const int MISSES = 3;

    /** Whether the console gives the add-on or the business pays for it, over tenants t. */
    private const string BOUGHT = '(t.own_domain_since is not null or '.OwnDomain::PURCHASED.')';

    private const string FROM = ' from own_domains d join tenants t on t.id = d.tenant_id ';

    public function __construct(
        private DatabaseManager $db,
        private Clock $clock,
        private HostnameProvider $provider,
        private DomainRecord $record,
        private DomainProof $proof,
        private TenantUrls $urls,
        private DomainNotice $notice,
        private LoggerInterface $log,
    ) {}

    /** The row of a host, removed or not. */
    public function byHost(string $host): ?OwnDomain
    {
        return $this->one('d.host = ?', [$host]);
    }

    /** The domain a tenant holds, or null. */
    public function of(Tenant $tenant): ?OwnDomain
    {
        return $this->one('d.tenant_id = ? and d.removed_at is null', [$tenant->id]);
    }

    /** The domain that answers for the public pages of the slug given, or null where none does. */
    public function officialOf(string $slug): ?OwnDomain
    {
        $domain = $this->one("t.slug = ? and d.removed_at is null and d.status = 'live'", [$slug]);

        return $domain !== null && $domain->official() ? $domain : null;
    }

    /** What the business writes as the value of its CNAME record, a name under the platform's wildcard. */
    public function target(OwnDomain $domain): string
    {
        return 'connect-'.$domain->key.'.'.$this->urls->centralHost();
    }

    /** Whether a domain can be connected on this deployment at all. */
    public function open(): bool
    {
        return $this->provider->open();
    }

    public function bought(Tenant $tenant): bool
    {
        return $this->connection()->scalar('select '.self::BOUGHT.' from tenants t where t.id = ?', [$tenant->id]) === true;
    }

    /** Whether the console gives the add-on free of charge. */
    public function given(Tenant $tenant): bool
    {
        return $this->connection()->scalar('select own_domain_since is not null from tenants where id = ?', [$tenant->id]) === true;
    }

    /**
     * Records the domain and asks for it at once; a provider that cannot be reached is asked again
     * by the next check.
     *
     * @throws DomainRefused
     */
    public function connect(Tenant $tenant, HostName $host): OwnDomain
    {
        if (! $this->open()) {
            throw new DomainRefused(DomainRefused::CLOSED);
        }

        try {
            $this->connection()->transaction(function (Connection $db) use ($tenant, $host): void {
                $bought = $db->scalar('select '.self::BOUGHT.' from tenants t where t.id = ? for update of t', [$tenant->id]);

                if ($bought !== true) {
                    throw new DomainRefused(DomainRefused::NOT_BOUGHT);
                }

                if ($db->table('own_domains')->where('tenant_id', $tenant->id)->whereNull('removed_at')->exists()) {
                    throw new DomainRefused(DomainRefused::HOLDS_ONE);
                }

                $now = SqlText::instant($this->clock->now());
                // The provider's own copy is taken over by name when the host is registered.
                $db->delete(
                    "delete from own_domains where host = ? and (removed_at is not null or (status = 'pending' and created_at < ?::timestamptz - interval '7 days'))",
                    [$host->value, $now],
                );
                $db->insert('insert into own_domains (tenant_id, host, created_at) values (?, ?, ?::timestamptz)', [$tenant->id, $host->value, $now]);
            });
        } catch (UniqueConstraintViolationException) {
            throw new DomainRefused(DomainRefused::TAKEN);
        }

        $domain = $this->of($tenant) ?? throw new DomainRefused(DomainRefused::TAKEN);

        return $this->check($domain);
    }

    /** Stops the tenant's domain at once; the provider lets it go at the next check. */
    public function remove(Tenant $tenant): ?OwnDomain
    {
        $domain = $this->of($tenant);

        if ($domain !== null) {
            $this->connection()->update(
                'update own_domains set removed_at = ?::timestamptz where id = ? and removed_at is null',
                [SqlText::instant($this->clock->now()), $domain->id],
            );
        }

        return $domain;
    }

    /**
     * The domains a run checks: every paid one, one still waiting after three days once an hour.
     *
     * @return list<OwnDomain>
     */
    public function due(): array
    {
        $now = SqlText::instant($this->clock->now());
        $rows = $this->connection()->select(
            'select '.OwnDomain::COLUMNS.self::FROM.'where d.removed_at is null and '.self::BOUGHT." and t.slug is not null
                and (d.status <> 'pending' or d.created_at > ?::timestamptz - interval '3 days' or d.checked_at is null or d.checked_at < ?::timestamptz - interval '55 minutes')
             order by d.id",
            [$now, $now],
        );

        return array_values(array_filter(array_map(OwnDomain::of(...), $rows), fn (OwnDomain $domain): bool => $domain->paid));
    }

    /**
     * Checks one domain and answers it as it now stands. $again asks the provider to look at once
     * rather than at its own next turn, which an owner's press does.
     */
    public function check(OwnDomain $domain, bool $again = false): OwnDomain
    {
        // A domain that serves is asked nothing of the provider while it answers.
        if ($domain->status !== OwnDomainStatus::Pending && $this->answers($domain)) {
            return $this->answered($domain);
        }

        if ($domain->status === OwnDomainStatus::Pending && $this->provider->probed()) {
            $named = $this->record->names($domain->host, $this->target($domain));

            if ($named !== true) {
                return $this->waits($domain, $named === null ? DomainProblem::Unknown : DomainProblem::Record);
            }
        }

        $state = $this->stateOf($domain, $again);
        $problem = $state->ready ? DomainProblem::Unreachable : ($state->problem ?? DomainProblem::Unknown);

        if ($domain->status !== OwnDomainStatus::Pending) {
            return $this->missed($domain, $problem);
        }

        return $state->ready && $this->answers($domain) ? $this->answered($domain) : $this->waits($domain, $problem);
    }

    /**
     * Lets go at the provider every removed host, and forgets it. Answers how many went.
     */
    public function release(): int
    {
        $released = 0;

        foreach ($this->connection()->select('select '.OwnDomain::COLUMNS.self::FROM.'where d.removed_at is not null order by d.id') as $row) {
            $domain = OwnDomain::of($row);

            try {
                $this->provider->release($domain->host, $domain->providerRef);
            } catch (ProviderFailed $failure) {
                $this->log->warning('An own domain could not be let go; the next run tries again.', ['domain' => $domain->id, 'reason' => $failure->getMessage()]);

                continue;
            }

            $released += $this->connection()->delete('delete from own_domains where id = ? and removed_at is not null', [$domain->id]);
        }

        return $released;
    }

    private function answers(OwnDomain $domain): bool
    {
        return ! $this->provider->probed() || $this->proof->holds($domain->host);
    }

    /** What the provider says of the host, registering it first where it has not been. */
    private function stateOf(OwnDomain $domain, bool $again): HostnameState
    {
        try {
            $ref = $domain->providerRef;

            if ($ref === null) {
                $ref = $this->provider->register($domain->host);
                $this->connection()->update('update own_domains set provider_ref = ? where id = ?', [$ref, $domain->id]);
            }

            return $this->provider->state($ref, $again);
        } catch (ProviderFailed $failure) {
            if ($failure->gone) {
                // Registered again at the next check.
                $this->connection()->update('update own_domains set provider_ref = null where id = ?', [$domain->id]);
            }

            $this->log->warning('The own domains\' provider did not answer.', ['domain' => $domain->id, 'reason' => $failure->getMessage()]);

            return HostnameState::waiting(DomainProblem::Unknown);
        }
    }

    private function answered(OwnDomain $domain): OwnDomain
    {
        $now = SqlText::instant($this->clock->now());
        $turned = $this->connection()->update(
            "update own_domains set status = 'live', live_since = ?::timestamptz where id = ? and status <> 'live' and removed_at is null",
            [$now, $domain->id],
        );
        $this->connection()->update(
            'update own_domains set problem = null, failed_checks = 0, checked_at = ?::timestamptz where id = ?',
            [$now, $domain->id],
        );

        if ($turned === 1) {
            $this->tell($domain, true);
        }

        return $this->again($domain);
    }

    private function missed(OwnDomain $domain, DomainProblem $problem): OwnDomain
    {
        $this->connection()->update(
            'update own_domains set failed_checks = failed_checks + 1, problem = ?, checked_at = ?::timestamptz where id = ?',
            [$problem->value, SqlText::instant($this->clock->now()), $domain->id],
        );
        $turned = $this->connection()->update(
            "update own_domains set status = 'failing' where id = ? and status = 'live' and failed_checks >= ? and removed_at is null",
            [$domain->id, self::MISSES],
        );

        if ($turned === 1) {
            $this->tell($domain, false);
        }

        return $this->again($domain);
    }

    private function waits(OwnDomain $domain, DomainProblem $problem): OwnDomain
    {
        $this->connection()->update(
            'update own_domains set problem = ?, checked_at = ?::timestamptz where id = ?',
            [$problem->value, SqlText::instant($this->clock->now()), $domain->id],
        );

        return $this->again($domain);
    }

    private function tell(OwnDomain $domain, bool $ready): void
    {
        $tenant = Tenant::query()->find($domain->tenantId);
        $row = $this->connection()->selectOne('select slug, name, timezone from tenants where id = ? and slug is not null', [$domain->tenantId]);

        if ($tenant !== null && $row instanceof stdClass) {
            $this->notice->send(AccountOwners::read($this->connection(), $tenant, $row, 'The own domains'), $domain->host, $ready);
        }
    }

    private function again(OwnDomain $domain): OwnDomain
    {
        return $this->one('d.id = ?', [$domain->id]) ?? $domain;
    }

    /**
     * @param  list<int|string>  $bindings
     */
    private function one(string $where, array $bindings): ?OwnDomain
    {
        $row = $this->connection()->selectOne('select '.OwnDomain::COLUMNS.self::FROM.'where '.$where, $bindings);

        return $row === null ? null : OwnDomain::of($row);
    }

    private function connection(): Connection
    {
        return $this->db->connection();
    }
}
