<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * An operator's second sign-in step: the authenticator app's secret, encrypted under the
 * application key, null until they set one up at their next sign-in; the last thirty-second step
 * a code was taken for, so a code is taken once; and the digests of the recovery codes not used
 * yet, a JSON list.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('alter table operators
            add column totp_secret text,
            add column totp_step bigint,
            add column recovery_codes jsonb');
    }

    public function down(): void
    {
        DB::statement('alter table operators
            drop column totp_secret,
            drop column totp_step,
            drop column recovery_codes');
    }
};
