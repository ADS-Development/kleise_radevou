<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * The subscription a business pays its own domain with, one row per business, written by
 * App\OwnDomain\DomainSubscriptions alone. It is apart from subscriptions, the account's own, on
 * purpose, under a provider customer of its own: nothing here is read by a gate of the account, so a
 * card that fails or a cancellation takes away the domain and nothing else.
 *
 * checkout_payer is the fingerprint of the tax details the open checkout was started with, so one
 * started before the owner corrected them is not handed out again.
 *
 * entitled is the one column the domain reads: whether it is paid for now.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            create table own_domain_subscriptions (
                tenant_id bigint primary key references tenants (id) on delete cascade,
                provider_customer_id text unique,
                provider_subscription_id text unique,
                status text,
                entitled boolean not null default false,
                current_period_end timestamptz,
                grace_ends_at timestamptz,
                checkout_session_id text,
                checkout_url text,
                checkout_payer text,
                checkout_opened_at timestamptz,
                created_at timestamptz not null default now(),
                updated_at timestamptz not null default now(),
                constraint own_domain_subscriptions_checkout_whole check ((checkout_url is null) = (checkout_opened_at is null) and (checkout_url is null) = (checkout_session_id is null))
            )
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('own_domain_subscriptions');
    }
};
