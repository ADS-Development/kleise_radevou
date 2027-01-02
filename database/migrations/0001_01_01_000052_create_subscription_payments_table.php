<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Every subscription charge a business paid us, one row per paid invoice of the billing provider's:
 * what the platform's own ERP needs to issue the tax document, read by the console's payments list
 * and its file. App\Billing\SubscriptionPayments writes it from the verified notification.
 *
 * It is the platform's own book and not the business's data: no retention line deletes it, and a
 * business whose account is deleted leaves its payments behind, its name copied on the row. The
 * notification itself, in webhook_events, is kept ninety days alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            create table subscription_payments (
                id bigserial primary key,
                tenant_id bigint references tenants (id) on delete set null,
                business text not null,
                provider_invoice_id text not null,
                number text,
                customer_name text,
                customer_email text,
                tax_id text,
                address text,
                plan text,
                period_start timestamptz,
                period_end timestamptz,
                currency text not null,
                net_minor bigint not null,
                tax_minor bigint not null,
                total_minor bigint not null,
                paid_minor bigint not null,
                paid_at timestamptz not null,
                live boolean not null,
                created_at timestamptz not null default now(),
                constraint subscription_payments_provider_invoice_id_unique unique (provider_invoice_id),
                constraint subscription_payments_total check (total_minor > 0 and net_minor + tax_minor = total_minor)
            );
            create index subscription_payments_paid_at_index on subscription_payments (paid_at desc, id desc)
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_payments');
    }
};
