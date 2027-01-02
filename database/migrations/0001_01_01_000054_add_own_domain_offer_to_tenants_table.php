<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * The instant an owner closed the own-domain offer shown on Home and under Page look, null while
 * it may still be shown. Closed once, it is closed for the business on every device.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('alter table tenants add column if not exists own_domain_offer_closed_at timestamptz');
    }

    public function down(): void
    {
        DB::statement('alter table tenants drop column if exists own_domain_offer_closed_at');
    }
};
