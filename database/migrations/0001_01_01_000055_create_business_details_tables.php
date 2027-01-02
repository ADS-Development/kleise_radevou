<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * Who a business is to the tax office, which kinds of business the platform is for, and which
 * owners asked for its news.
 *
 * business_details is one row per business at most, written at signup with the tax number and
 * completed from the business registry or by the owner: every column but the business's id may be
 * empty, since a business from before this table has given nothing. The tax number is kept without
 * its country's prefix, the country beside it. checked_at is when the registry confirmed the
 * number, null while it has not. lookup_state is the registry's answer on the number held, found
 * or not_found, null while it has not answered, and lookups how many answers the business has
 * spent, since each is a call the registry counts and tells the number's holder about. active and
 * activity_codes are the registry's facts of a found number. reviewed_at is when an operator
 * looked at a flagged business and let it be. The row goes with its tenants row, which only a
 * signup given back deletes; the drop deletes it by hand.
 *
 * relevant_activities is the list of activity codes the platform is for, each the first digits of
 * a code, which the operators edit. It starts with the codes in force since 2026-03-01, and with
 * the three of the list before it a registry may still answer.
 *
 * The three columns on users are an owner's consent to the platform's news: the instant and the
 * version of the sentence it was given under, set together or null together, and the instant it
 * was taken back.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            create table business_details (
                tenant_id bigint primary key references tenants (id) on delete cascade,
                tax_id text,
                country text not null default 'GR',
                legal_name text,
                tax_office text,
                activity text,
                address_line text,
                postal_code text,
                city text,
                invoice_email text,
                checked_at timestamptz,
                lookup_state text,
                lookups integer not null default 0,
                active boolean,
                activity_codes text[] not null default '{}',
                reviewed_at timestamptz,
                created_at timestamptz not null,
                updated_at timestamptz not null,
                constraint business_details_country_check check (country ~ '^[A-Z]{2}$'),
                constraint business_details_lookup_state_check check (lookup_state in ('found', 'not_found')),
                constraint business_details_found_check check ((lookup_state is not distinct from 'found') = (checked_at is not null))
            );

            create index business_details_tax_id_index on business_details (country, tax_id);

            create table relevant_activities (
                id bigserial primary key,
                code text not null,
                label text not null,
                constraint relevant_activities_code_unique unique (code),
                constraint relevant_activities_code_check check (code ~ '^[0-9]{2,8}$'),
                constraint relevant_activities_label_check check (char_length(label) between 1 and 100)
            );

            insert into relevant_activities (code, label) values
                ('9621', 'Hairdressers and barbers'),
                ('9622', 'Beauty care'),
                ('9623', 'Spa, sauna and steam baths'),
                ('8621', 'General practitioners'),
                ('8622', 'Specialist doctors'),
                ('8623', 'Dentists'),
                ('8693', 'Psychologists and psychotherapists'),
                ('8694', 'Nurses and midwives'),
                ('8695', 'Physiotherapists'),
                ('8696', 'Complementary and alternative medicine'),
                ('6910', 'Lawyers and notaries'),
                ('7500', 'Vets'),
                ('855', 'Trainers and tutors'),
                ('9602', 'Hair and beauty, code before March 2026'),
                ('9604', 'Wellness, code before March 2026'),
                ('8690', 'Other health care, code before March 2026');

            alter table users
                add column marketing_consented_at timestamptz,
                add column marketing_consent_version date,
                add column marketing_withdrawn_at timestamptz,
                add constraint users_marketing_consent_check check ((marketing_consented_at is null) = (marketing_consent_version is null));
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            alter table users
                drop constraint users_marketing_consent_check,
                drop column marketing_withdrawn_at,
                drop column marketing_consent_version,
                drop column marketing_consented_at;
            drop table if exists relevant_activities;
            drop table if exists business_details;
            SQL);
    }
};
