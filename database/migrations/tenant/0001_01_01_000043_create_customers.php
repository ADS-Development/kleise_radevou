<?php

use App\Tenancy\ExclusiveStep;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * A customer as a row of their own. Until here a customer was the bookings of one address, so a
 * person who books by phone and gives no address could not be written down at all. customers gives
 * each an id, a name, and an address and a phone that are each optional; a booking, a profile and
 * a note name their customer by it. What the booking was made under stays on the booking: its own
 * name, address and phone are the record of that day and the address its messages go to.
 *
 * Neither the address nor the phone is unique. A mother and a child may share both, and two
 * customers are never joined by the database; who is who is the business's to say.
 *
 * kept_at is the instant the business last wrote the row itself, by adding the customer, editing
 * them or importing them, and null for a customer known by their bookings alone. A row with it
 * leads with its own name, address and phone, and is kept its period without a booking; a row
 * without it is read off the bookings, as every customer was before, and goes with the last of
 * them. phone_tail is the phone's last ten digits, so a number is found however it was spelled,
 * with the country's code or without.
 *
 * Every existing address becomes one customer, its bookings, profile and notes pointed at it, the
 * name and phone the ones of its most recent booking. A profile or notes whose address no booking
 * carries becomes a customer named by the address until the sweep takes it.
 *
 * The trigger names the customer of a row written without one, by its address: the customer of
 * that address, the one of the same name first where several share it, the oldest otherwise, and a
 * new one where there is none or no address. It is how the public page's holds find their customer,
 * and it keeps a release still running the code before this one writing whole rows while the
 * migration lands. An advisory lock on the address makes two first bookings of one address one
 * customer, and the key-share lock on the customer makes an erasure and a booking wait for one
 * another. A booking losing its person loses its customer_id with the name.
 *
 * bookings_customer_check is replaced: the person whole or not at all, where whole is now a name
 * and a customer, the address and the phone as they were given.
 *
 * profiles and notes keep their address column, no longer required, so the release before this one
 * can still read them. The ALTERs take ACCESS EXCLUSIVE and run under ExclusiveStep.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            create table customers (
                id bigserial primary key,
                name text not null,
                email citext,
                phone text,
                phone_tail text generated always as (nullif(right(regexp_replace(phone, '[^0-9]', '', 'g'), 10), '')) stored,
                kept_at timestamptz,
                created_at timestamptz not null default now(),
                updated_at timestamptz not null default now(),
                constraint customers_name_check check (btrim(name) <> ''),
                constraint customers_email_check check (btrim(email::text) <> ''),
                constraint customers_phone_check check (btrim(phone) <> '')
            );
            create index customers_email on customers (email);
            create index customers_phone_tail on customers (phone_tail)
            SQL);

        ExclusiveStep::run(DB::connection(), fn () => DB::unprepared(<<<'SQL'
            alter table bookings add column customer_id bigint;
            alter table customer_profiles add column customer_id bigint;
            alter table customer_notes add column customer_id bigint;

            insert into customers (name, email, phone, created_at)
            select distinct on (b.customer_email) coalesce(nullif(btrim(b.customer_name), ''), b.customer_email::text), b.customer_email,
                nullif(btrim(b.customer_phone), ''), min(b.created_at) over (partition by b.customer_email)
            from bookings b
            left join (select booking_id, min(start_utc) as starts_at from booking_items group by booking_id) first on first.booking_id = b.id
            where b.customer_email is not null
            order by b.customer_email, first.starts_at desc nulls last, b.id desc;

            insert into customers (name, email)
            select distinct on (kept.email) kept.email::text, kept.email
            from (select email from customer_profiles union all select email from customer_notes) kept
            where not exists (select 1 from customers c where c.email = kept.email)
            order by kept.email;

            update bookings b set customer_id = c.id from customers c where c.email = b.customer_email;
            update customer_profiles p set customer_id = c.id from customers c where c.email = p.email;
            update customer_notes n set customer_id = c.id from customers c where c.email = n.email;

            alter table bookings
                drop constraint bookings_customer_check,
                add constraint bookings_customer_check check (
                    (customer_name is null and customer_email is null and customer_phone is null and customer_id is null)
                    or (customer_name is not null and customer_id is not null)
                ),
                add constraint bookings_customer_foreign foreign key (customer_id) references customers (id);
            create index bookings_customer_id on bookings (customer_id);

            alter table customer_profiles
                drop constraint customer_profiles_pkey,
                alter column email drop not null,
                alter column customer_id set not null,
                add constraint customer_profiles_pkey primary key (customer_id),
                add constraint customer_profiles_customer_foreign foreign key (customer_id) references customers (id) on delete cascade;

            alter table customer_notes
                alter column email drop not null,
                alter column customer_id set not null,
                add constraint customer_notes_customer_foreign foreign key (customer_id) references customers (id) on delete cascade;
            create index customer_notes_customer_index on customer_notes (customer_id, created_at)
            SQL));

        DB::unprepared(<<<'SQL'
            create function customer_of(of_schema text, of_name text, of_email text, of_phone text) returns bigint language plpgsql as $$
            declare
                found_id bigint;
            begin
                if of_email is not null then
                    perform pg_advisory_xact_lock(hashtextextended(of_schema || ':customer:' || lower(of_email), 0));
                    execute format('select id from %I.customers where email = $1::citext order by (lower(name) = lower($2)) desc, id limit 1 for key share', of_schema)
                        into found_id using of_email, of_name;
                end if;
                if found_id is null then
                    execute format('insert into %I.customers (name, email, phone) values ($1, $2::citext, $3) returning id', of_schema)
                        into found_id using of_name, of_email, nullif(btrim(of_phone), '');
                end if;
                return found_id;
            end
            $$;

            create function name_booking_customer() returns trigger language plpgsql as $$
            begin
                if new.customer_name is null then
                    new.customer_id := null;
                elsif new.customer_id is null then
                    execute format('select %I.customer_of($1, $2, $3, $4)', tg_table_schema)
                        into new.customer_id using tg_table_schema::text, new.customer_name, new.customer_email::text, new.customer_phone;
                end if;
                return new;
            end
            $$;

            create function name_kept_customer() returns trigger language plpgsql as $$
            begin
                if new.customer_id is null and new.email is not null then
                    execute format('select %I.customer_of($1, $2, $2, null)', tg_table_schema)
                        into new.customer_id using tg_table_schema::text, new.email::text;
                end if;
                return new;
            end
            $$;

            create trigger bookings_name_customer before insert or update of customer_name on bookings
                for each row execute function name_booking_customer();
            create trigger customer_profiles_name_customer before insert on customer_profiles
                for each row execute function name_kept_customer();
            create trigger customer_notes_name_customer before insert on customer_notes
                for each row execute function name_kept_customer()
            SQL);
    }

    /**
     * Back to a customer who is their address. It fails where a booking, a profile or a note has
     * no address, or two customers share one and each keeps a profile, which is the answer wanted,
     * as migration 000028's down() answers an erased booking: a rollback that invented an address
     * would write to somebody who is not there.
     */
    public function down(): void
    {
        ExclusiveStep::run(DB::connection(), fn () => DB::unprepared(<<<'SQL'
            drop trigger if exists bookings_name_customer on bookings;
            alter table bookings
                drop constraint bookings_customer_check,
                drop column customer_id,
                add constraint bookings_customer_check check (
                    (customer_name is null and customer_email is null and customer_phone is null)
                    or (customer_name is not null and customer_email is not null)
                );

            drop trigger customer_profiles_name_customer on customer_profiles;
            alter table customer_profiles drop column customer_id, alter column email set not null, add constraint customer_profiles_pkey primary key (email);

            drop trigger customer_notes_name_customer on customer_notes;
            alter table customer_notes drop column customer_id, alter column email set not null;

            drop function name_booking_customer();
            drop function name_kept_customer();
            drop function customer_of(text, text, text, text);
            drop table customers
            SQL));
    }
};
