<?php

declare(strict_types=1);

namespace App\Infrastructure\Db;

use App\Tenancy\PageDesign;
use App\Tenancy\ShopPage;
use App\Tenancy\Tenant;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Query\Builder;

/**
 * The business page's own two columns of the settings row, read for the page and its admin screen
 * and written whole by that screen's save, which carries the profile's contact fields too, the
 * same columns Settings writes. The table is named by schema and nothing is set on the
 * connection, as SettingsReader explains.
 */
final readonly class ShopPageRecords
{
    public function __construct(private DatabaseManager $db) {}

    /**
     * The page as saved, or under another layout where one is named, which the admin's View links
     * ask for before the owner chooses.
     */
    public function read(Tenant $tenant, ?PageDesign $under = null): ShopPage
    {
        $row = $this->settings($tenant)->first(['page_design', 'page']);
        $stored = is_string($row?->page) ? json_decode($row->page, true) : [];

        $page = ShopPage::of(PageDesign::read($row?->page_design), is_array($stored) ? $stored : []);

        return $under === null ? $page : $page->under($under);
    }

    /**
     * @param  array<string, string|null>  $contact  the profile's columns the save carries, none to leave them as they are
     */
    public function write(Tenant $tenant, ShopPage $page, array $contact = []): void
    {
        $this->settings($tenant)->update([
            ...$contact,
            'page_design' => $page->design->value,
            'page' => json_encode($page->stored(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'updated_at' => $this->db->connection()->raw('now()'),
        ]);
    }

    private function settings(Tenant $tenant): Builder
    {
        return $this->db->connection()->table($tenant->schema_name.'.settings')->where('id', 1);
    }
}
