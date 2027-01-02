<?php

use App\Tenancy\ExclusiveStep;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * The fourth layout of the business page, booking, joins the words settings.page_design takes: the
 * CHECK restates App\Tenancy\PageDesign::words() in SQL and TenantSchemaTest holds it to it.
 *
 * Safe on a schema holding live bookings: the CHECK scans the one settings row and no row changes,
 * so every existing page keeps the layout it has. down() puts a page on the fourth layout back on
 * classic, the one it stands nearest to, before the three words are all the column takes.
 */
return new class extends Migration
{
    public function up(): void
    {
        ExclusiveStep::run(DB::connection(), fn () => DB::unprepared(<<<'SQL'
            alter table settings
                drop constraint settings_page_design_check,
                add constraint settings_page_design_check check (page_design in ('classic', 'photo', 'side', 'booking'))
            SQL));
    }

    public function down(): void
    {
        ExclusiveStep::run(DB::connection(), fn () => DB::unprepared(<<<'SQL'
            update settings set page_design = 'classic' where page_design = 'booking';
            alter table settings
                drop constraint settings_page_design_check,
                add constraint settings_page_design_check check (page_design in ('classic', 'photo', 'side'))
            SQL));
    }
};
