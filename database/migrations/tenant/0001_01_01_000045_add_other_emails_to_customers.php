<?php

use App\Tenancy\ExclusiveStep;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * The other addresses a customer is known by. Joining two customers of one person leaves one
 * address on the card, and the person goes on booking online with either: other_emails keeps the
 * ones the card does not show, so a hold made under one finds the customer it was joined to and a
 * block on them covers it. customer_of reads it after the cards' own addresses, which win: an
 * address that is somebody's own is never taken for another's.
 *
 * Nothing that exists changes: every customer starts with none. down() forgets the addresses.
 */
return new class extends Migration
{
    private const string FINDS = <<<'SQL'
        create or replace function customer_of(of_schema text, of_name text, of_email text, of_phone text) returns bigint language plpgsql as $$
        declare
            found_id bigint;
        begin
            if of_email is not null then
                perform pg_advisory_xact_lock(hashtextextended(of_schema || ':customer:' || lower(of_email), 0));
                execute format('select id from %%I.customers where email = $1::citext order by (lower(name) = lower($2)) desc, id limit 1 for key share', of_schema)
                    into found_id using of_email, of_name;
            %s
            end if;
            if found_id is null then
                execute format('insert into %%I.customers (name, email, phone) values ($1, $2::citext, $3) returning id', of_schema)
                    into found_id using of_name, of_email, nullif(btrim(of_phone), '');
            end if;
            return found_id;
        end
        $$
        SQL;

    private const string OTHERS = <<<'SQL'
        if found_id is null then
                    execute format('select id from %I.customers where other_emails @> array[$1::citext] order by id limit 1 for key share', of_schema)
                        into found_id using of_email;
                end if;
        SQL;

    public function up(): void
    {
        ExclusiveStep::run(DB::connection(), fn () => DB::unprepared(<<<'SQL'
            alter table customers add column other_emails citext[] not null default '{}';
            create index customers_other_emails on customers using gin (other_emails)
            SQL));

        DB::unprepared(sprintf(self::FINDS, self::OTHERS));
    }

    public function down(): void
    {
        DB::unprepared(sprintf(self::FINDS, ''));
        ExclusiveStep::run(DB::connection(), fn () => DB::unprepared('alter table customers drop column other_emails'));
    }
};
