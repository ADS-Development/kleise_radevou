<?php

declare(strict_types=1);

namespace App\Infrastructure\Db;

use App\Application\Dto\BookingRecord;
use App\Domain\Enum\ApprovalTimeout;
use App\Domain\Enum\BookingStatus;
use App\Tenancy\SearchPath;
use App\Tenancy\Tenant;
use Closure;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use LogicException;
use PDOException;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * A change of the business's own, a closure or a member deactivated, that
 * may leave bookings standing where nobody would expect them: the change written and the bookings
 * it touches read back in one transaction, and the change kept only once somebody has answered
 * for each of them.
 *
 * **Which bookings count.** A confirmed booking; a request or a booking awaiting its payment
 * whose hold is still live by the database's clock; and a request whose policy is to approve
 * itself, whatever its hold's expiry, since that one keeps its time past the expiry and the
 * sweeper then confirms it. Any other lapsed hold is already over, waiting
 * for the sweeper to say so. No guard lets anybody decide a lapsed request, the self-approving
 * one included, so a cancel leaves that one as it is and names it. A checkout
 * hold, still pending, never counts.
 *
 * **What was seen.** The admin either sends nothing, having seen no list, or the bookings its
 * list showed, each by its id and its status. Whenever the bookings found are not exactly those,
 * the write is rolled back and BookingsInside carries what was found.
 *
 * **The locks are the write's own.** Each write takes, before it reads, the lock that makes a
 * booking being taken at that moment go wholly before it or wholly after it.
 *
 * The transaction is the connection's own rather than the tenant transaction runner's, because
 * the runner refuses to start inside an open transaction and these writes have always been made
 * inside whatever transaction is open: the path and the timeouts it needs are set locally and
 * put back before it returns, as ExclusiveStep does.
 *
 * **What the runner would have given it.** Three things, done here by hand. The isolation level
 * and the schema the path landed on are asserted before anything is locked. A lock not granted
 * in time, a deadlock, a serialization failure and a statement cancelled past its time each end
 * the write, rolled back, as the typed failure the runner surfaces for that state. And that
 * failure is written to the log on the runner's own line, at the level the state sets, so busy
 * is counted and a blown budget alerts whichever write met it. Nothing is tried again, where the
 * runner would try the two retried states again: inside somebody else's transaction a second
 * attempt is not a fresh one, and the admin who is told busy can press again.
 */
final readonly class AnsweredWrite
{
    /**
     * The states that end a write with nothing wrong in what was asked: it waited too long for a
     * lock, lost to a concurrent transaction, or ran past its time.
     */
    private const array CONTENDED = [
        SqlState::LockNotAvailable,
        SqlState::DeadlockDetected,
        SqlState::SerializationFailure,
        SqlState::QueryCanceled,
    ];

    public function __construct(
        private DatabaseManager $db,
        private BookingRecords $records,
        private LoggerInterface $log,
    ) {}

    /**
     * Runs the write, which answers the bookings it touches, and answers them as records in the
     * order given; or leaves nothing written and throws BookingsInside when they differ from
     * those seen, null meaning no list was seen at all. A list that emptied meanwhile is no
     * difference, since nobody is left on it to answer for.
     *
     * @param  list<array{uuid: string, status: string}>|null  $seen
     * @param  Closure(Connection): list<array{uuid: string, status: string}>  $write
     * @return list<BookingRecord>
     *
     * @throws BookingsInside
     * @throws Busy when a lock was not granted in time
     * @throws RetriesExhausted when the write lost to a concurrent transaction, by a deadlock or a serialization failure
     * @throws BudgetExceeded when a statement was cancelled past its time
     * @throws PreconditionFailed when the transaction is not at read committed, or the path did not land on the tenant's schema
     */
    public function run(Tenant $tenant, ?array $seen, Closure $write): array
    {
        try {
            return $this->db->connection()->transaction(function (Connection $connection) use ($tenant, $seen, $write): array {
                $before = $this->settings($connection);
                $this->enter($connection, $tenant);
                $found = $write($connection);

                if ($found !== [] && ($seen === null || ! self::same($found, $seen))) {
                    throw new BookingsInside($this->hydrate($tenant, $found), $seen !== null);
                }

                $records = $this->hydrate($tenant, $found);

                foreach ($before as $name => $value) {
                    $connection->statement('select set_config(?, ?, true)', [$name, $value]);
                }

                return $records;
            });
        } catch (PDOException $failure) {
            throw $this->failure($failure, $tenant);
        }
    }

    /**
     * The counted bookings holding a service that the clause picks, each by its id and its
     * status, soonest first. The clause follows `from booking_items item`, and ties the item to
     * booking.id itself.
     *
     * @param  list<mixed>  $bindings
     * @return list<array{uuid: string, status: string}>
     */
    public static function holding(Connection $connection, Tenant $tenant, string $clause, array $bindings): array
    {
        $schema = $tenant->schema_name;
        $waiting = implode(', ', array_map(SqlText::literal(...), [BookingStatus::AwaitingApproval, BookingStatus::AwaitingPayment]));
        $sql = 'select booking.uuid::text as uuid, booking.status::text as status'
            .' from '.$schema.'.bookings booking'
            .' where (booking.status = '.SqlText::literal(BookingStatus::Confirmed)
            .' or (booking.status in ('.$waiting.') and '.SqlText::holdIsLive('booking.hold_expires_at').')'
            .' or (booking.status = '.SqlText::literal(BookingStatus::AwaitingApproval)
            .' and booking.on_approval_timeout = '.SqlText::literal(ApprovalTimeout::AutoApprove).'))'
            .' and exists (select 1 from '.$schema.'.booking_items item '.$clause.')'
            .' order by (select min(first.start_utc) from '.$schema.'.booking_items first where first.booking_id = booking.id), booking.id';
        $shape = RowShape::of('bookings', $tenant);
        $found = [];

        foreach ($connection->select($sql, $bindings) as $row) {
            $row = $shape->row($row);
            $found[] = ['uuid' => $shape->string($row->uuid ?? null), 'status' => $shape->string($row->status ?? null)];
        }

        return $found;
    }

    /**
     * What a rolled-back write ends as: for a contended state the typed failure of that state,
     * written to the log as the runner writes one, after the one attempt there was; any other
     * error as it came.
     */
    private function failure(PDOException $cause, Tenant $tenant): Throwable
    {
        $state = SqlState::of($cause);

        if ($state === null || ! in_array($state, self::CONTENDED, true)) {
            return $cause;
        }

        $failure = $state->failure($cause, $tenant->slug, 1);

        $this->log->log($state->logLevel(), $failure->getMessage(), [
            'tenant' => $tenant->slug,
            'sqlstate' => $state->value,
            'failure' => $failure::class,
            'attempts' => 1,
        ]);

        return $failure;
    }

    /**
     * The settings this write changes, as they stand before it.
     *
     * @return array<string, string>
     */
    private function settings(Connection $connection): array
    {
        $before = [];

        foreach (['search_path', 'lock_timeout', 'statement_timeout'] as $name) {
            $value = $connection->scalar('select current_setting(?)', [$name]);
            $before[$name] = is_string($value) ? $value : throw new LogicException('The connection reported no '.$name.'.');
        }

        return $before;
    }

    /**
     * The tenant's path, which the lock statement names its table by, and the timeouts every
     * tenant write runs under; then the two things every tenant write is held to before it
     * touches a row: that it runs at read committed, since the locks protect nothing at a level
     * that reads an older snapshot, and that the path landed on the tenant's own schema and not,
     * that schema missing, on the central one.
     *
     * @throws PreconditionFailed
     */
    private function enter(Connection $connection, Tenant $tenant): void
    {
        $connection->statement('set local search_path to '.SearchPath::forSchema($tenant->schema_name));
        $connection->statement(sprintf("set local lock_timeout = '%s'", TransactionRunner::LOCK_TIMEOUT));
        $connection->statement(sprintf("set local statement_timeout = '%s'", TransactionRunner::STATEMENT_TIMEOUT));

        $isolation = $connection->scalar("select current_setting('transaction_isolation')");

        if ($isolation !== TransactionRunner::ISOLATION) {
            throw PreconditionFailed::isolation($isolation);
        }

        $schema = $connection->scalar('select current_schema()');

        if ($schema !== $tenant->schema_name) {
            throw PreconditionFailed::schema($tenant->schema_name, $schema);
        }
    }

    /**
     * Whether what was found is what was seen: the same bookings, each in the same status, in
     * whatever order.
     *
     * @param  list<array{uuid: string, status: string}>  $found
     * @param  list<array{uuid: string, status: string}>  $seen
     */
    private static function same(array $found, array $seen): bool
    {
        if (count($found) !== count($seen)) {
            return false;
        }

        $found = array_column($found, 'status', 'uuid');
        $seen = array_column($seen, 'status', 'uuid');
        ksort($found);
        ksort($seen);

        return $found === $seen;
    }

    /**
     * The found bookings as records, in the order found.
     *
     * @param  list<array{uuid: string, status: string}>  $found
     * @return list<BookingRecord>
     */
    private function hydrate(Tenant $tenant, array $found): array
    {
        $uuids = array_column($found, 'uuid');
        $records = $this->records->byUuids($tenant, $uuids);

        return array_map(
            fn (string $uuid): BookingRecord => $records[$uuid] ?? throw new LogicException('A booking read under a change was not there to read again.'),
            $uuids,
        );
    }
}
