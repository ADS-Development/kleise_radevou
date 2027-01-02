<?php

declare(strict_types=1);

namespace App\Infrastructure\Db;

use App\Application\Clock;
use App\Domain\Audit\Actor;
use App\Import\ImportRow;
use App\Tenancy\Tenant;
use DateInterval;
use DateTimeImmutable;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use LogicException;

/**
 * The customers a file brings in, written in one transaction, and an import taken back.
 *
 * Each row is a customer of its own or, where the business said so, one it already has: then the
 * phone and the email it lacks are filled in, what it holds stands, and the row's note joins its
 * notes. Two rows of the file said to be one customer are written as one. Every customer added is
 * kept as one written by hand is, and nothing is mailed to anybody.
 *
 * Taken back within UNDO, an import's customers go, but for the ones used since: one with a
 * booking, a profile, a note written after, or edited by hand. What it filled in on a customer the
 * business already had stays.
 */
final readonly class CustomerImports
{
    /** How long an import can be taken back. */
    public const string UNDO = 'P7D';

    public function __construct(private DatabaseManager $db, private Clock $clock) {}

    /**
     * @param  list<ImportRow>  $rows  each without an error, in the file's order
     * @param  array<int, int>  $customers  the customer of the business a row is, by line
     * @param  array<int, int>  $lines  the earlier line a row is the same customer as, by line
     * @return ?array{id: int, added: int, matched: int} matched the customers the business had already, a row the same as another of the file counted in neither; null where a customer named is not the tenant's, nothing written
     */
    public function write(Tenant $tenant, string $file, array $rows, array $customers, array $lines, Actor $author, string $name): ?array
    {
        $schema = $tenant->schema_name;
        $now = SqlText::instant($this->clock->now());

        return $this->db->connection()->transaction(function (Connection $db) use ($schema, $file, $rows, $customers, $lines, $author, $name, $now): ?array {
            $named = array_values(array_unique($customers));
            $held = $named === [] ? [] : $db->select(sprintf('select id from %s.customers where id in (select value::bigint from jsonb_array_elements_text(?::jsonb)) order by id for update', $schema), [self::json($named)]);

            if (count($held) !== count($named)) {
                return null;
            }

            // Each row's customer: one the business has, an earlier row's, or a new one with an id
            // taken ahead, so the rows, their notes and a later row of the same one name it.
            $new = array_values(array_filter($rows, fn (ImportRow $row): bool => ! isset($customers[$row->line]) && ! isset($lines[$row->line])));
            $ids = $this->ids($db, $schema, count($new));
            $of = $customers;

            foreach ($new as $at => $row) {
                $of[$row->line] = $ids[$at];
            }

            foreach ($rows as $row) {
                $of[$row->line] ??= $of[$lines[$row->line]] ?? throw new LogicException(sprintf('Row %d is the same customer as a row that is not one.', $row->line));
            }

            $import = $db->scalar(
                sprintf('insert into %s.customer_imports (file_name, added, matched, author_actor, author_name, created_at) values (?, ?, ?, ?, ?, ?::timestamptz) returning id', $schema),
                [$file, count($new), count($named), (string) $author, $name, $now],
                false,
            );

            if (! is_int($import)) {
                throw new LogicException('The import insert answered no id.');
            }

            $db->insert(
                sprintf('insert into %s.customers (id, name, email, phone, kept_at, import_id, created_at, updated_at) select r.id, r.name, nullif(r.email, \'\')::citext, nullif(r.phone, \'\'), ?::timestamptz, ?, ?::timestamptz, ?::timestamptz from jsonb_to_recordset(?::jsonb) as r(id bigint, name text, email text, phone text)', $schema),
                [$now, $import, $now, $now, self::json(array_map(fn (ImportRow $row): array => ['id' => $of[$row->line], 'name' => $row->name, 'email' => $row->email, 'phone' => $row->phone], $new))],
            );

            foreach ($rows as $row) {
                if (isset($customers[$row->line]) || isset($lines[$row->line])) {
                    $db->update(
                        sprintf('update %s.customers set email = coalesce(email, nullif(?, \'\')::citext), phone = coalesce(phone, nullif(?, \'\')), kept_at = coalesce(kept_at, ?::timestamptz), updated_at = ?::timestamptz where id = ?', $schema),
                        [$row->email, $row->phone, $now, $now, $of[$row->line]],
                    );
                }
            }

            $notes = array_values(array_filter($rows, fn (ImportRow $row): bool => $row->note !== ''));
            $db->insert(
                sprintf(
                    'insert into %1$s.customer_notes (customer_id, email, body, author_actor, author_name, created_at) select r.id, lower(customer.email::text), r.body, ?, ?, ?::timestamptz'
                    .' from jsonb_to_recordset(?::jsonb) as r(id bigint, body text) join %1$s.customers customer on customer.id = r.id'
                    // The same file brought in twice writes its notes once.
                    .' where not exists (select 1 from %1$s.customer_notes note where note.customer_id = r.id and note.body = r.body)',
                    $schema,
                ),
                [(string) $author, $name, $now, self::json(array_map(fn (ImportRow $row): array => ['id' => $of[$row->line], 'body' => $row->note], $notes))],
            );

            return ['id' => $import, 'added' => count($new), 'matched' => count($named)];
        });
    }

    /**
     * Takes an import back and answers how many customers went and how many stayed, or null where
     * it is not one that can be: unknown, already taken back, or older than UNDO.
     *
     * @return ?array{removed: int, kept: int}
     */
    public function undo(Tenant $tenant, int $id): ?array
    {
        $schema = $tenant->schema_name;
        $now = $this->clock->now();

        return $this->db->connection()->transaction(function (Connection $db) use ($schema, $id, $now): ?array {
            $taken = $db->update(
                sprintf('update %s.customer_imports set undone_at = ?::timestamptz where id = ? and undone_at is null and created_at > ?::timestamptz', $schema),
                [SqlText::instant($now), $id, SqlText::instant($this->undoableSince($now))],
            );

            if ($taken === 0) {
                return null;
            }

            // Held first, so a booking being written for one of them is finished and seen below.
            $db->select(sprintf('select id from %s.customers where import_id = ? order by id for update', $schema), [$id]);
            $removed = $db->delete(
                sprintf(
                    'delete from %1$s.customers customer using %1$s.customer_imports import where import.id = ? and customer.import_id = import.id'
                    .' and not exists (select 1 from %1$s.bookings booking where booking.customer_id = customer.id)'
                    .' and not exists (select 1 from %1$s.customer_profiles profile where profile.customer_id = customer.id)'
                    .' and not exists (select 1 from %1$s.customer_notes note where note.customer_id = customer.id and note.created_at > import.created_at)',
                    $schema,
                ),
                [$id],
            );
            $added = $db->scalar(sprintf('select added from %s.customer_imports where id = ?', $schema), [$id], false);

            return ['removed' => $removed, 'kept' => max(0, (is_int($added) ? $added : 0) - $removed)];
        });
    }

    /**
     * The imports that can still be taken back, the latest first.
     *
     * @return list<array{id: int, file: string, added: int, matched: int, author: string, created_at: DateTimeImmutable, until: DateTimeImmutable}>
     */
    public function undoable(Tenant $tenant): array
    {
        $shape = RowShape::of('customer imports', $tenant);
        $rows = $this->db->connection()->select(
            sprintf('select id, file_name, added, matched, author_name, %s as created_at from %s.customer_imports where undone_at is null and created_at > ?::timestamptz order by id desc', SqlText::instantColumn('created_at'), $tenant->schema_name),
            [SqlText::instant($this->undoableSince($this->clock->now()))],
        );

        return array_values(array_map(function (mixed $row) use ($shape): array {
            $row = $shape->row($row);
            $at = SqlText::readInstant($shape->string($row->created_at));

            return ['id' => $shape->int($row->id), 'file' => $shape->string($row->file_name), 'added' => $shape->int($row->added), 'matched' => $shape->int($row->matched), 'author' => $shape->string($row->author_name), 'created_at' => $at, 'until' => $at->add(new DateInterval(self::UNDO))];
        }, $rows));
    }

    private function undoableSince(DateTimeImmutable $now): DateTimeImmutable
    {
        return $now->sub(new DateInterval(self::UNDO));
    }

    /**
     * @return list<int>
     */
    private function ids(Connection $db, string $schema, int $count): array
    {
        $ids = [];

        foreach ($count === 0 ? [] : $db->select('select nextval(?::regclass) as id from generate_series(1, ?::int)', [$schema.'.customers_id_seq', $count], false) as $row) {
            $ids[] = is_object($row) && is_int($row->id ?? null) ? $row->id : throw new LogicException('The customers\' sequence answered no id.');
        }

        return $ids;
    }

    /**
     * @param  list<mixed>  $rows
     */
    private static function json(array $rows): string
    {
        return json_encode($rows, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }
}
