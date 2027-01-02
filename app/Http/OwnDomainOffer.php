<?php

declare(strict_types=1);

namespace App\Http;

use App\OwnDomain\OwnDomains;
use App\Tenancy\Permission;
use App\Tenancy\Tenant;
use Illuminate\Container\Attributes\Config;
use Illuminate\Database\DatabaseManager;

/**
 * The offer of the own-domain add-on inside the admin, a banner leading to the Own domain screen.
 * It is made to whoever holds manageBilling, where this deployment can connect a domain, the
 * business has not bought the add-on, and nobody closed the offer. Closed, it never comes back;
 * the screen itself stays under Settings.
 */
final readonly class OwnDomainOffer
{
    /**
     * @param  array{amount: int, currency: string}  $price
     */
    public function __construct(
        private OwnDomains $domains,
        private DatabaseManager $db,
        #[Config('own_domains.price')] private array $price,
    ) {}

    /**
     * What the add-on costs a month, for the banner to say, or null where no offer is made.
     *
     * @return array{amount: int, currency: string}|null
     */
    public function to(Tenant $tenant, ?Principal $viewer): ?array
    {
        if ($viewer === null || ! $viewer->holds(Permission::ManageBilling) || ! $this->domains->open()) {
            return null;
        }

        return $this->stands($tenant) ? $this->price : null;
    }

    public function close(Tenant $tenant): void
    {
        $this->db->connection()->update('update tenants set own_domain_offer_closed_at = now() where id = ? and own_domain_offer_closed_at is null', [$tenant->id]);
    }

    private function stands(Tenant $tenant): bool
    {
        return ! $this->domains->bought($tenant)
            && $this->db->connection()->scalar('select own_domain_offer_closed_at is null from tenants where id = ?', [$tenant->id]) === true;
    }
}
