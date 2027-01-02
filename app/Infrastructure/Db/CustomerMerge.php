<?php

declare(strict_types=1);

namespace App\Infrastructure\Db;

use App\Application\Clock;
use App\Application\Dto\CustomerProfile;
use App\Application\Dto\CustomerRecord;
use App\Domain\Audit\Actor;
use App\Tenancy\Tenant;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;

/**
 * Two cards of one person made one, on the business's word and never on the application's: a shared
 * phone or address says nothing of who is who.
 *
 * One card stays and the other goes. Everything of the one that goes moves first: its bookings,
 * each keeping the name, address and phone it was made with, and its notes. The card takes the
 * name, phone and address of whichever of the two the business chose, filled from the other where
 * that one has none, and keeps every other address as other_emails, so the person is found by any
 * of them. The profiles come together the same way: the tags of both, the birthday and the language
 * of the chosen one first; and a block on either stays, since a join must never open what the
 * business closed. What does not fit on the card, another phone above all, is written down as a
 * note, so a join loses nothing.
 *
 * In one transaction. The addresses' advisory locks come first and then the two rows in id order,
 * the order a booking finds its customer in (tenant migration 000043), so a booking made meanwhile
 * waits and finds the card that stays; the erasure locks a customer before their bookings as this
 * does. Bookings ahead that carry no address or phone take the card's, as an edit gives them.
 * Nothing is mailed.
 */
final readonly class CustomerMerge
{
    /** The most characters of a note, as customer_notes_body_check holds it. */
    private const int NOTE = 2000;

    /** The most words a profile carries, as customer_profiles_tags_check holds it. */
    private const int TAGS = 10;

    public function __construct(
        private DatabaseManager $db,
        private Clock $clock,
        private CustomerRecords $customers,
        private CustomerProfiles $profiles,
    ) {}

    /**
     * Joins the customer going to the one staying.
     *
     * @param  callable(CustomerRecord, list<string>): string  $words  the note on the card gone, worded from it and its details the one card does not show
     * @return bool whether both were there to join; nothing is written where one was not
     */
    public function merge(Tenant $tenant, int $stays, int $goes, bool $keepsGoing, Actor $author, string $name, callable $words): bool
    {
        if ($stays === $goes) {
            return false;
        }

        return $this->db->connection()->transaction(function (Connection $db) use ($tenant, $stays, $goes, $keepsGoing, $author, $name, $words): bool {
            $schema = $tenant->schema_name;
            $now = SqlText::instant($this->clock->now());
            $both = SqlText::bigintArray([$stays, $goes]);

            $db->select(
                'select pg_advisory_xact_lock(hashtextextended(? || \':customer:\' || address, 0)) from (select distinct lower(unnest(other_emails || email)::text) as address from '
                .$schema.'.customers where id = any(?::bigint[]) order by 1) known where address is not null',
                [$schema, $both],
            );

            if (count($db->select(sprintf('select id from %s.customers where id = any(?::bigint[]) order by id for update', $schema), [$both])) !== 2) {
                return false;
            }

            $kept = $this->customers->one($tenant, $stays);
            $gone = $this->customers->one($tenant, $goes);

            if ($kept === null || $gone === null) {
                return false;
            }

            [$lead, $other] = $keepsGoing ? [$gone, $kept] : [$kept, $gone];
            $email = $lead->email ?? $other->email;
            $phone = $lead->phones[0] ?? $other->phones[0] ?? null;
            $left = $this->profilesJoined($tenant, $lead->id, $other->id, $stays, $now, $db);

            $db->select(sprintf('select id from %s.bookings where customer_id = ? order by id for update', $schema), [$goes]);
            $db->update(sprintf('update %s.bookings set customer_id = ? where customer_id = ?', $schema), [$stays, $goes]);
            $db->update(sprintf('update %s.customer_notes set customer_id = ? where customer_id = ?', $schema), [$stays, $goes]);
            $db->update(
                sprintf(
                    'update %1$s.customers customer set name = ?, email = ?::citext, phone = ?, kept_at = ?::timestamptz, import_id = null, updated_at = ?::timestamptz,'
                    .' created_at = (select min(created_at) from %1$s.customers where id = any(?::bigint[])),'
                    .' other_emails = array(select distinct known.address from (select unnest(other_emails || email || ?::citext[]) as address from %1$s.customers where id = any(?::bigint[])) known'
                    .' where known.address is not null and known.address is distinct from ?::citext order by known.address)'
                    .' where id = ?',
                    $schema,
                ),
                [$lead->names[0], $email, $phone, $now, $now, $both, TextArray::encode(array_values(array_filter([$kept->email, $gone->email]))), $both, $email, $stays],
            );
            $db->delete(sprintf('delete from %s.customers where id = ?', $schema), [$goes]);

            foreach (['customer_profiles', 'customer_notes'] as $table) {
                $db->update(sprintf('update %s.%s set email = lower(?) where customer_id = ?', $schema, $table), [$email, $stays]);
            }

            $ahead = implode(', ', array_map(SqlText::literal(...), BookingRecords::AHEAD));
            $db->update(
                sprintf(
                    'update %1$s.bookings booking set customer_email = coalesce(customer_email, ?::citext), customer_phone = coalesce(customer_phone, ?)'
                    .' where booking.customer_id = ? and booking.status in (%2$s) and (customer_email is null or customer_phone is null)'
                    .' and exists (select 1 from %1$s.booking_items item where item.booking_id = booking.id and item.start_utc > ?::timestamptz)',
                    $schema,
                    $ahead,
                ),
                [$email, $phone, $stays, $now],
            );

            $unshown = [
                // The note names the card gone, so the name of the one that stays is written only where it gave way.
                ...($keepsGoing && $kept->names[0] !== $gone->names[0] ? [$kept->names[0]] : []),
                ...array_filter([$other->phones[0] ?? null], fn (?string $seen): bool => $seen !== null && $seen !== $phone),
                ...array_filter([$other->email], fn (?string $seen): bool => $seen !== null && mb_strtolower($seen) !== mb_strtolower((string) $email)),
                ...$left,
            ];
            $db->insert(
                sprintf('insert into %s.customer_notes (customer_id, email, body, author_actor, author_name, created_at) values (?, lower(?), ?, ?, ?, ?::timestamptz)', $schema),
                [$stays, $email, mb_substr($words($gone, array_values(array_unique($unshown))), 0, self::NOTE), (string) $author, $name, $now],
            );

            return true;
        });
    }

    /**
     * The two profiles as one on the card that stays, and what of them it has no room for.
     *
     * @return list<string>
     */
    private function profilesJoined(Tenant $tenant, int $leads, int $follows, int $stays, string $now, Connection $db): array
    {
        $profiles = $this->profiles->of($tenant, [$leads, $follows]);

        if ($profiles === []) {
            return [];
        }

        $lead = $profiles[$leads] ?? CustomerProfile::none();
        $other = $profiles[$follows] ?? CustomerProfile::none();
        $tags = [];

        foreach ([...$lead->tags, ...$other->tags] as $tag) {
            $tags[mb_strtolower($tag)] ??= $tag;
        }

        $tags = array_values($tags);
        $fits = array_slice($tags, 0, self::TAGS);
        $birthday = $lead->birthday ?? $other->birthday;
        $block = $lead->blocked ? $lead : $other;

        $db->insert(
            sprintf(
                'insert into %1$s.customer_profiles (customer_id, tags, birthday, language, blocked_at, blocked_reason, created_at, updated_at)'
                .' values (?, ?::text[], ?::date, ?, ?::timestamptz, ?, ?::timestamptz, ?::timestamptz)'
                .' on conflict (customer_id) do update set tags = excluded.tags, birthday = excluded.birthday, language = excluded.language,'
                .' blocked_at = excluded.blocked_at, blocked_reason = excluded.blocked_reason, updated_at = excluded.updated_at',
                $tenant->schema_name,
            ),
            [$stays, TextArray::encode($fits), $birthday, $lead->language ?? $other->language, $block->blockedAt === null ? null : SqlText::instant($block->blockedAt), $block->blockedReason, $now, $now],
        );

        return [
            ...array_slice($tags, count($fits)),
            ...($other->birthday !== null && $other->birthday !== $birthday ? [$other->birthday] : []),
            ...($lead->blocked && $other->blocked && $other->blockedReason !== null && $other->blockedReason !== $lead->blockedReason ? [$other->blockedReason] : []),
        ];
    }
}
