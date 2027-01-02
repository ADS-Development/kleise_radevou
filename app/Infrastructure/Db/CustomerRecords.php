<?php

declare(strict_types=1);

namespace App\Infrastructure\Db;

use App\Application\Clock;
use App\Application\Dto\CustomerFilter;
use App\Application\Dto\CustomerRecord;
use App\Domain\Customer\PhoneNumber;
use App\Domain\Enum\BookingStatus;
use App\Tenancy\Tenant;
use Illuminate\Database\DatabaseManager;

/**
 * The Customers screen's reader: the customers table with what each one's bookings say of them,
 * joined by bookings.customer_id. Read beside BookingRecords and on the same footing: a booking's
 * visit is its first start, the earliest of its items' starts, found by the join the Bookings list
 * makes, a subquery over booking_items grouped by booking; and the bookings counted are every one
 * in any status.
 *
 * One grouped statement answers a page. Recency is one ordering, spelled once: a booking is more
 * recent than another when its first start is later, the later row breaking a tie. Each aggregate
 * that answers "most recent first" is taken in that order, and read back here each distinct value
 * once at its most recent place. A customer the business wrote down itself, kept_at set, leads
 * with their own name, address and phone, the ones seen on bookings after them; any other is read
 * off the bookings alone, most recent first, as they were before a customer had a row. The first
 * visit is the least first start, null where there is no booking; the last visit is the latest
 * first start at or before now in confirmed or completed, null where none is; and the list is
 * ordered by the latest first start in any status, or the instant the business wrote the customer
 * down where they have none, the latest first, the address and then the id breaking a tie.
 *
 * The page's tiles ride on the same statement, each an aggregate over the customer's bookings
 * measured against now, the clock's instant bound into the statement: upcoming counts those
 * confirmed, awaiting approval or awaiting payment whose first start is ahead of now; completed,
 * no-shows and cancelled count their status alone.
 *
 * Search is the Bookings search, CustomerSearch, over the columns the filter names, of the
 * customer's row where the business wrote it and of every booking of theirs, so a name they booked under once still finds
 * them, and the whole customer is returned, every booking counted. The filter names only the
 * columns the viewer is shown, so a search never confirms a withheld address or phone.
 *
 * Two statements per page, as the Bookings list's: the count of every match, then the page. Both
 * read only customers with a booking, written down by the business or with a note or a profile: a row an erasure or the
 * sweep has emptied is nobody the screen can list.
 */
final readonly class CustomerRecords
{
    /**
     * The customer columns a search may read, as the SQL spells each over a booking.
     */
    private const array SEARCHABLE = [
        'customer_name' => 'booking.customer_name',
        'customer_email' => 'booking.customer_email::text',
        'customer_phone' => 'booking.customer_phone',
    ];

    /** The fewest digits of a phone two customers are called alike by. */
    private const int ALIKE_FROM = 8;

    /** The same columns over the customer's own row. */
    private const array OWN = [
        'customer_name' => 'customer.name',
        'customer_email' => "concat_ws(' ', customer.email::text, array_to_string(customer.other_emails, ' '))",
        'customer_phone' => 'customer.phone',
    ];

    /** A customer the screen lists: one with a booking, one the business wrote down, or one it has a note or a profile of. */
    private const string LISTED = '(booking.id is not null or customer.kept_at is not null'
        .' or exists (select 1 from %1$s.customer_notes note where note.customer_id = customer.id)'
        .' or exists (select 1 from %1$s.customer_profiles profile where profile.customer_id = customer.id))';

    /** Whether the customer's own row says who they are, as the business wrote it; otherwise their bookings do. */
    private const string OWN_LEADS = 'customer.kept_at is not null';

    /** The one order of recency every "most recent first" aggregate is taken in. */
    private const string RECENT_FIRST = 'order by first.starts_at desc, booking.id desc';

    /** The statuses a booking ahead of now counts as upcoming in, the ones still ahead. */
    private const array UPCOMING = BookingRecords::AHEAD;

    /** The statuses a booking already passed counts as a visit in: the ones that earn. */
    private const array VISITED = ReportFigures::EARNING;

    public function __construct(private DatabaseManager $db, private Clock $clock) {}

    /**
     * @return array{customers: list<CustomerRecord>, total: int}
     */
    public function page(Tenant $tenant, CustomerFilter $filter): array
    {
        [$having, $searched] = self::search($filter);
        $counted = $this->db->connection()->selectOne(
            sprintf('select count(*) as total from (select 1 from %s where %s group by customer.id having %s) customer', self::from($tenant), sprintf(self::LISTED, $tenant->schema_name), $having),
            $searched,
        );
        $shape = RowShape::of('customers', $tenant);
        $total = $shape->int($shape->row($counted)->total);

        return [
            'customers' => $this->customers($tenant, 'true', [], $having, $searched, CustomerFilter::PAGE_SIZE, $filter->offset()),
            'total' => $total,
        ];
    }

    /**
     * Every customer the filter's search matches, in the list's order and not paged: the Customers
     * list's Download CSV, what the screen shows under its search.
     *
     * @return list<CustomerRecord>
     */
    public function every(Tenant $tenant, CustomerFilter $filter): array
    {
        [$having, $searched] = self::search($filter);

        return $this->customers($tenant, 'true', [], $having, $searched, null, 0);
    }

    /**
     * The customer of the id, or null where this tenant has none.
     */
    public function one(Tenant $tenant, int $id): ?CustomerRecord
    {
        return $this->customers($tenant, 'customer.id = ?', [$id], 'true', [], 1, 0)[0] ?? null;
    }

    /**
     * The customer a page's segment names: an id, which every link carries, or an address, which
     * links did before a customer had an id, and then the oldest customer of that address, or the
     * one a customer of it was joined to.
     */
    public function named(Tenant $tenant, string $key): ?CustomerRecord
    {
        if (preg_match('/^[1-9][0-9]{0,17}$/', $key) === 1) {
            return $this->one($tenant, (int) $key);
        }

        $where = sprintf('customer.id = coalesce((select min(named.id) from %1$s.customers named where named.email = ?::citext), (select min(joined.id) from %1$s.customers joined where joined.other_emails @> array[?::citext]))', $tenant->schema_name);

        return $this->customers($tenant, $where, [$key, $key], 'true', [], 1, 0)[0] ?? null;
    }

    /**
     * The customers a few letters or digits could mean, for the wizard to offer while the business
     * types: at most this many, in the list's order.
     *
     * @return list<CustomerRecord>
     */
    public function offered(Tenant $tenant, CustomerFilter $filter, int $most): array
    {
        [$having, $searched] = self::search($filter);

        return $this->customers($tenant, 'true', [], $having, $searched, $most, 0);
    }

    /**
     * The customers who have the phone, compared by its last ten digits, or the address, on their
     * own row or on a booking: who a customer about to be written down might already be.
     *
     * @return list<CustomerRecord>
     */
    public function alike(Tenant $tenant, ?string $phone, ?string $email, int $most, ?int $except = null): array
    {
        $tail = $phone === null ? null : PhoneNumber::tail($phone);

        if ($tail !== null && strlen($tail) < self::ALIKE_FROM) {
            $tail = null;
        }

        if ($tail === null && $email === null) {
            return [];
        }

        $schema = $tenant->schema_name;
        $where = sprintf(
            'customer.id in (select own.id from %1$s.customers own where own.phone_tail = ? or own.email = ?::citext or own.other_emails @> array[?::citext]'
            .' union select made.customer_id from %1$s.bookings made where right(regexp_replace(made.customer_phone, \'[^0-9]\', \'\', \'g\'), %2$d) = ? or made.customer_email = ?::citext)'
            .' and customer.id is distinct from ?::bigint',
            $schema,
            PhoneNumber::TAIL,
        );

        return $this->customers($tenant, $where, [$tail, $email, $email, $tail, $email, $except], 'true', [], $most, 0);
    }

    /**
     * What the customer's visits came to, the page's Spent line: the totals of its bookings in
     * confirmed or completed whose first start is at or before now, the visits the last visit is
     * read from, summed in each currency the rows carry, as a booking's total is never restated in
     * another; the currencies in alphabetical order, none where no visit is.
     *
     * @return list<array{amount_minor: int, currency: string}>
     */
    public function spent(Tenant $tenant, int $id): array
    {
        $shape = RowShape::of('customer spent', $tenant);
        $rows = $this->db->connection()->select(
            sprintf(
                'select booking.currency, sum(booking.total_minor)::bigint as amount from %s'
                .' where booking.customer_id = ? and booking.status in (%s) and first.starts_at <= ?::timestamptz'
                .' group by booking.currency order by booking.currency',
                SqlText::bookingsByFirstStart($tenant->schema_name),
                self::statuses(self::VISITED),
            ),
            [$id, SqlText::instant($this->clock->now())],
        );

        return array_values(array_map(function (mixed $row) use ($shape): array {
            $row = $shape->row($row);

            return ['amount_minor' => $shape->int($row->amount), 'currency' => $shape->string($row->currency)];
        }, $rows));
    }

    /**
     * The search as a condition over a customer and their bookings, and what it binds.
     *
     * @return array{0: string, 1: list<string>}
     */
    private static function search(CustomerFilter $filter): array
    {
        if ($filter->search === null) {
            return ['true', []];
        }

        [$own, $bindings] = CustomerSearch::condition($filter->search, self::OWN, $filter->searchIn);
        [$made, $again] = CustomerSearch::condition($filter->search, self::SEARCHABLE, $filter->searchIn);

        return ['((('.self::OWN_LEADS.' or count(booking.id) = 0) and '.$own.') or coalesce(bool_or('.$made.'), false))', [...$bindings, ...$again]];
    }

    /** Each customer, aliased customer, beside each of their bookings with its first start. */
    private static function from(Tenant $tenant): string
    {
        return sprintf('%s.customers customer left join (%s) on booking.customer_id = customer.id', $tenant->schema_name, SqlText::bookingsByFirstStart($tenant->schema_name));
    }

    /**
     * @param  list<string|int|null>  $whereBindings
     * @param  list<string>  $havingBindings
     * @param  ?int  $limit  null for every row, Postgres reading LIMIT NULL as no limit
     * @return list<CustomerRecord>
     */
    private function customers(Tenant $tenant, string $where, array $whereBindings, string $having, array $havingBindings, ?int $limit, int $offset): array
    {
        $sql = sprintf(
            'select customer.id, customer.name, customer.email::text as own_email, customer.phone, customer.kept_at is not null as kept,'
            .' (array_agg(booking.customer_email::text %1$s) filter (where booking.customer_email is not null))[1] as email,'
            .' json_agg(booking.customer_name %1$s) filter (where btrim(booking.customer_name) <> \'\') as names,'
            .' json_agg(booking.customer_phone %1$s) filter (where booking.customer_phone is not null) as phones,'
            .' %2$s as first_visit, %3$s as last_visit, count(booking.id) as bookings,'
            .' count(*) filter (where booking.status in (%8$s) and first.starts_at > ?::timestamptz) as upcoming,'
            .' count(*) filter (where booking.status = %9$s) as completed,'
            .' count(*) filter (where booking.status = %10$s) as no_shows,'
            .' count(*) filter (where booking.status = %11$s) as cancelled'
            .' from %4$s where %7$s and %5$s'
            .' group by customer.id having %6$s'
            .' order by coalesce(max(first.starts_at), customer.kept_at, customer.created_at) desc, customer.email, customer.id'
            .' limit ? offset ?',
            self::RECENT_FIRST,
            SqlText::instantColumn('min(first.starts_at)'),
            SqlText::instantColumn('max(first.starts_at) filter (where booking.status in ('.self::statuses(self::VISITED).') and first.starts_at <= ?::timestamptz)'),
            self::from($tenant),
            $where,
            $having,
            sprintf(self::LISTED, $tenant->schema_name),
            self::statuses(self::UPCOMING),
            SqlText::literal(BookingStatus::Completed),
            SqlText::literal(BookingStatus::NoShow),
            SqlText::literal(BookingStatus::Cancelled),
        );
        $now = SqlText::instant($this->clock->now());

        // The select list binds before the rest: the last visit's now, then the upcoming count's.
        return array_values(array_map(
            fn (mixed $row): CustomerRecord => $this->record($tenant, $row),
            $this->db->connection()->select($sql, [$now, $now, ...$whereBindings, ...$havingBindings, $limit, $offset]),
        ));
    }

    /**
     * @param  non-empty-list<BookingStatus>  $statuses
     */
    private static function statuses(array $statuses): string
    {
        return implode(', ', array_map(SqlText::literal(...), $statuses));
    }

    private function record(Tenant $tenant, mixed $row): CustomerRecord
    {
        $shape = RowShape::of('customers', $tenant);
        $row = $shape->row($row);
        $text = fn (mixed $value): ?string => $value === null ? null : $shape->string($value);
        $kept = $shape->bool($row->kept);
        $own = ['name' => $shape->string($row->name), 'email' => $text($row->own_email), 'phone' => $text($row->phone)];
        $first = $text($row->first_visit);
        $last = $text($row->last_visit);
        $bookings = $shape->int($row->bookings);
        $names = $row->names === null ? [] : self::seen($row->names, $shape);
        $phones = $row->phones === null ? [] : self::seen($row->phones, $shape);

        return new CustomerRecord(
            $shape->int($row->id),
            $kept ? $own['email'] : ($text($row->email) ?? $own['email']),
            $kept || $names === [] ? self::led($own['name'], $names) : $names,
            $own['phone'] !== null && ($kept || $phones === []) ? self::led($own['phone'], $phones) : $phones,
            $first === null ? null : SqlText::readInstant($first),
            $last === null ? null : SqlText::readInstant($last),
            $bookings,
            $shape->int($row->upcoming),
            $shape->int($row->completed),
            $shape->int($row->no_shows),
            $shape->int($row->cancelled),
        );
    }

    /**
     * The values with one at their head, each once.
     *
     * @param  list<string>  $seen
     * @return non-empty-list<string>
     */
    private static function led(string $first, array $seen): array
    {
        return [$first, ...array_values(array_diff($seen, [$first]))];
    }

    /**
     * A JSON array of text the server aggregated most recent first, as a list of each distinct
     * value once, at its most recent place.
     *
     * @return list<string>
     */
    private static function seen(mixed $json, RowShape $shape): array
    {
        $values = json_decode($shape->string($json), true);

        if (! is_array($values) || ! array_is_list($values)) {
            throw $shape->misshapen();
        }

        $texts = array_map($shape->string(...), $values);

        return array_values(array_unique($texts));
    }
}
