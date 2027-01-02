<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * A business's own domain on its booking page, a paid add-on: the instant the console switched the
 * add-on on, null while it is off, the key that makes its DNS record its own, never changed once
 * given, and one row per connected host. A host is stored as DNS spells
 * it, lower case and punycode, and belongs to one business. A business holds one host at a time; a
 * removed one keeps its row, out of use, until the provider has let the host go.
 *
 * The console's action own_domain_changed joins the audit log's CHECK in the form migration 000025
 * explains, which holds no lock for long, so nothing here runs inside one transaction.
 */
return new class extends Migration
{
    /** @var bool */
    public $withinTransaction = false;

    private const string BEFORE = "'sign_in', 'sign_out', 'tenant_suspended', 'tenant_resumed', 'tenant_created',
        'features_changed', 'password_link_sent', 'support_opened', 'support_ended',
        'contact_archived', 'tenant_closed', 'tenant_reopened',
        'help_ticket_replied', 'help_ticket_closed', 'help_ticket_reopened'";

    public function up(): void
    {
        DB::statement('alter table tenants add column if not exists own_domain_since timestamptz');
        DB::statement('alter table tenants add column if not exists own_domain_key text not null default substr(md5(gen_random_uuid()::text), 1, 12) unique');

        DB::unprepared(<<<'SQL'
            create table if not exists own_domains (
                id bigint generated always as identity primary key,
                tenant_id bigint not null references tenants (id) on delete cascade,
                host text not null unique check (host = lower(host) and host <> ''),
                status text not null default 'pending' check (status in ('pending', 'live', 'failing')),
                provider_ref text,
                problem text,
                failed_checks integer not null default 0,
                checked_at timestamptz,
                live_since timestamptz,
                removed_at timestamptz,
                created_at timestamptz not null default now()
            )
            SQL);
        DB::unprepared('create unique index if not exists own_domains_one_per_tenant on own_domains (tenant_id) where removed_at is null');

        DB::unprepared('alter table platform_audit_log
            drop constraint platform_audit_log_action_check,
            add constraint platform_audit_log_action_check check (action in ('.self::BEFORE.", 'own_domain_changed')) not valid");
        DB::unprepared('alter table platform_audit_log validate constraint platform_audit_log_action_check');
    }

    /**
     * It fails where an own_domain_changed row has been written since, rather than rewrite the log.
     */
    public function down(): void
    {
        DB::unprepared('alter table platform_audit_log
            drop constraint platform_audit_log_action_check,
            add constraint platform_audit_log_action_check check (action in ('.self::BEFORE.'))');
        DB::unprepared('drop table own_domains');
        DB::statement('alter table tenants drop column own_domain_since, drop column own_domain_key');
    }
};
