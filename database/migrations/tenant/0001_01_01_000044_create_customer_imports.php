<?php

use App\Tenancy\ExclusiveStep;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * The imports of customers from a file: who brought which file in, when, how many customers it
 * added and how many it matched to one the business had, and when it was taken back. The file
 * itself is never kept, nor any row of it that was left out.
 *
 * customers.import_id names the import a customer came in by, null for every other, so an import
 * can be taken back: the customers it added go, but for the ones the business has used since. It
 * turns null once a customer is edited by hand, since they are then the business's own writing.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            create table customer_imports (
                id bigserial primary key,
                file_name text not null,
                added integer not null,
                matched integer not null,
                author_actor text not null,
                author_name text not null,
                created_at timestamptz not null default now(),
                undone_at timestamptz,
                constraint customer_imports_author_check check (author_actor ~ '^user:[0-9]+$' or author_actor ~ '^support:[0-9]+$')
            )
            SQL);

        ExclusiveStep::run(DB::connection(), fn () => DB::unprepared(<<<'SQL'
            alter table customers
                add column import_id bigint,
                add constraint customers_import_foreign foreign key (import_id) references customer_imports (id) on delete set null;
            create index customers_import on customers (import_id) where import_id is not null
            SQL));
    }

    public function down(): void
    {
        ExclusiveStep::run(DB::connection(), fn () => DB::unprepared(<<<'SQL'
            alter table customers drop column import_id;
            drop table customer_imports
            SQL));
    }
};
