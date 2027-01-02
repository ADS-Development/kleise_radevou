<?php

declare(strict_types=1);

namespace App\Platform;

use App\Application\Clock;
use App\Infrastructure\Db\SqlText;
use App\Tenancy\Tenant;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;

/**
 * The console's switch of a tenant's own-domain add-on, the row and its audit row in one
 * transaction. It gives the add-on free of charge, apart from the one a business
 * pays for itself (App\OwnDomain\DomainSubscriptions), which this never touches. Off, a connected domain is kept and leads its visitors to the subdomain, so switching it
 * on again brings it back. A switch already where it is asked to be writes nothing.
 */
final readonly class OwnDomainAddon
{
    public function __construct(private DatabaseManager $db, private Clock $clock) {}

    public function change(Tenant $tenant, Operator $operator, bool $on): void
    {
        $this->db->connection()->transaction(function (Connection $db) use ($tenant, $operator, $on): void {
            $changed = $db->update(
                'update tenants set own_domain_since = ?::timestamptz, updated_at = now() where id = ? and (own_domain_since is not null) <> ?::boolean',
                [$on ? SqlText::instant($this->clock->now()) : null, $tenant->id, $on ? 'true' : 'false'],
            );

            if ($changed === 1) {
                PlatformAudit::record($db, $operator->id, new PlatformAuditEntry(PlatformAuditAction::OwnDomainChanged, [PlatformAuditKey::OwnDomain->value => $on]), $tenant->id);
            }
        });
    }
}
