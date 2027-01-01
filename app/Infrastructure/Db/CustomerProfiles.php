<?php

declare(strict_types=1);

namespace App\Infrastructure\Db;

use App\Application\Clock;
use App\Application\Dto\CustomerProfile;
use App\Domain\Customer\SameCustomer;
use App\Tenancy\Tenant;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Query\Builder;

/**
 * The customers' profiles, the customer_profiles table: at most one row per customer, by their id.
 * The list reads the rows of a page's customers in one statement, the page reads its own, and the
 * Profile card's save writes the three fields it holds in one upsert, leaving the block, which the
 * card does not hold, as it stands. The Online booking card's block writes the instant from the
 * Clock and the reason in one upsert that leaves the three fields as they stand, and its unblock
 * clears both on the row there is; the public hold, which knows an address and no id, asks whether
 * any customer of that mailbox, or of the phone beside it, is blocked. A row is written with the customer's address beside
 * their id, for the release before customers had one (tenant migration 000043), and nothing here
 * reads it. Every table is named by the tenant's schema, as the customers' reader names it.
 */
final readonly class CustomerProfiles
{
    public function __construct(private DatabaseManager $db, private Clock $clock) {}

    /**
     * The profiles of the customers given, each under their id; one with no row is absent.
     *
     * @param  list<int>  $ids
     * @return array<int, CustomerProfile>
     */
    public function of(Tenant $tenant, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $shape = RowShape::of('customer profiles', $tenant);
        $profiles = [];
        $rows = $this->db->connection()->select(
            sprintf(
                'select profile.customer_id, profile.tags::text as tags, profile.birthday::text as birthday, profile.language, profile.blocked_at is not null as blocked,'
                .' '.SqlText::instantColumn('profile.blocked_at').' as blocked_at, profile.blocked_reason'
                .' from %s.customer_profiles profile where profile.customer_id = any(?::bigint[])',
                $tenant->schema_name,
            ),
            [SqlText::bigintArray($ids)],
        );

        foreach ($rows as $row) {
            $row = $shape->row($row);
            $profiles[$shape->int($row->customer_id)] = new CustomerProfile(
                TextArray::decode($shape->string($row->tags)),
                $row->birthday === null ? null : $shape->string($row->birthday),
                $row->language === null ? null : $shape->string($row->language),
                $shape->bool($row->blocked),
                $row->blocked_at === null ? null : SqlText::readInstant($shape->string($row->blocked_at)),
                $row->blocked_reason === null ? null : $shape->string($row->blocked_reason),
            );
        }

        return $profiles;
    }

    /**
     * The profile of one customer, none where no row is.
     */
    public function one(Tenant $tenant, int $id): CustomerProfile
    {
        return $this->of($tenant, [$id])[$id] ?? CustomerProfile::none();
    }

    /**
     * Writes the Profile card's three fields for a customer, the row made where none is and the
     * block left as it stands.
     *
     * @param  list<string>  $tags
     */
    public function save(Tenant $tenant, int $id, array $tags, ?string $birthday, ?string $language): void
    {
        $now = SqlText::instant($this->clock->now());

        $this->db->connection()->insert(
            sprintf(
                'insert into %1$s.customer_profiles (customer_id, email, tags, birthday, language, created_at, updated_at)'
                .' select id, lower(email::text), ?::text[], ?::date, ?, ?::timestamptz, ?::timestamptz from %1$s.customers where id = ?'
                .' on conflict (customer_id) do update set tags = excluded.tags, birthday = excluded.birthday, language = excluded.language, updated_at = excluded.updated_at',
                $tenant->schema_name,
            ),
            [TextArray::encode($tags), $birthday, $language, $now, $now, $id],
        );
    }

    /**
     * Blocks online booking for a customer with the reason given, null for none, stamped with
     * the Clock's instant; the row made where none is, the profile's fields left as they stand.
     */
    public function block(Tenant $tenant, int $id, ?string $reason): void
    {
        $now = SqlText::instant($this->clock->now());

        $this->db->connection()->insert(
            sprintf(
                'insert into %1$s.customer_profiles (customer_id, email, blocked_at, blocked_reason, created_at, updated_at)'
                .' select id, lower(email::text), ?::timestamptz, ?, ?::timestamptz, ?::timestamptz from %1$s.customers where id = ?'
                .' on conflict (customer_id) do update set blocked_at = excluded.blocked_at, blocked_reason = excluded.blocked_reason, updated_at = excluded.updated_at',
                $tenant->schema_name,
            ),
            [$now, $reason, $now, $now, $id],
        );
    }

    /**
     * Lifts the block on a customer, clearing its instant and its reason; a customer with no
     * row keeps having none.
     */
    public function unblock(Tenant $tenant, int $id): void
    {
        $this->db->connection()->update(
            sprintf('update %s.customer_profiles set blocked_at = null, blocked_reason = null, updated_at = ?::timestamptz where customer_id = ? and blocked_at is not null', $tenant->schema_name),
            [SqlText::instant($this->clock->now()), $id],
        );
    }

    /**
     * Whether online booking is blocked for an address, or for another spelling of the same
     * mailbox, SameCustomer: the hold's question. The blocked addresses of a business are few, so
     * they are read and compared here.
     */
    public function blocked(Tenant $tenant, string $email): bool
    {
        return in_array(SameCustomer::mailbox($email), array_map(SameCustomer::mailbox(...), $this->blockedEmails($tenant)), true);
    }

    /**
     * Whether a phone is one a blocked customer keeps or booked with, whatever the address it came with:
     * the hold's second question, and the booking's dialog's. No phone is nobody's.
     */
    public function blockedPhone(Tenant $tenant, ?string $phone): bool
    {
        $phone = SameCustomer::phone($phone);

        if ($phone === null) {
            return false;
        }

        $phones = $this->db->connection()->table($tenant->schema_name.'.bookings', 'booking')
            ->join($tenant->schema_name.'.customer_profiles as profile', 'profile.customer_id', '=', 'booking.customer_id')
            ->whereNotNull('profile.blocked_at')
            ->whereNotNull('booking.customer_phone')
            ->distinct()
            ->pluck('booking.customer_phone')
            ->merge($this->db->connection()->table($tenant->schema_name.'.customer_profiles', 'profile')
                ->join($tenant->schema_name.'.customers as customer', 'customer.id', '=', 'profile.customer_id')
                ->whereNotNull('profile.blocked_at')
                ->whereNotNull('customer.phone')
                ->pluck('customer.phone'))
            ->all();

        return array_any($phones, fn (mixed $known): bool => is_string($known) && SameCustomer::phone($known) === $phone);
    }

    /**
     * Every address a blocked customer is known by: the card's own, the ones of a card joined to it
     * and the ones they booked under, so neither a corrected address nor a join lifts a block.
     *
     * @return list<string>
     */
    private function blockedEmails(Tenant $tenant): array
    {
        $blocked = fn (): Builder => $this->db->connection()->table($tenant->schema_name.'.customer_profiles', 'profile')
            ->join($tenant->schema_name.'.customers as customer', 'customer.id', '=', 'profile.customer_id')
            ->whereNotNull('profile.blocked_at');

        return array_values(array_filter([
            ...$blocked()->pluck('customer.email'),
            ...$blocked()->selectRaw('unnest(customer.other_emails)::text as email')->pluck('email'),
            ...$blocked()->join($tenant->schema_name.'.bookings as booking', 'booking.customer_id', '=', 'customer.id')
                ->whereNotNull('booking.customer_email')->distinct()->pluck('booking.customer_email'),
        ], is_string(...)));
    }
}
