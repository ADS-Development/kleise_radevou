<?php

use App\Tenancy\ExclusiveStep;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * The business page's layout and its own texts: settings.page_design, one lowercase word, classic
 * by default, held to the three of App\Tenancy\PageDesign by its CHECK, which restates
 * PageDesign::words() in SQL and TenantSchemaTest holds to it; and settings.page, one JSON object
 * of which parts show and the texts only this page carries, App\Tenancy\ShopPage, empty until the
 * owner saves.
 *
 * Safe on a schema holding live bookings: two columns with constant defaults rewrite no table and
 * the CHECKs scan the one settings row. Every existing tenant reads classic with nothing chosen,
 * which is the page it already has. down() forgets the choice and the texts.
 */
return new class extends Migration
{
    public function up(): void
    {
        ExclusiveStep::run(DB::connection(), fn () => DB::unprepared(<<<'SQL'
            alter table settings
                add column page_design text not null default 'classic' constraint settings_page_design_check check (page_design in ('classic', 'photo', 'side')),
                add column page jsonb not null default '{}' constraint settings_page_check check (jsonb_typeof(page) = 'object')
            SQL));
    }

    public function down(): void
    {
        ExclusiveStep::run(DB::connection(), fn () => DB::unprepared('alter table settings drop column page, drop column page_design'));
    }
};
