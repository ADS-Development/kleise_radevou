<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Application\Clock;
use App\Application\Notification\Audience;
use App\Application\Notification\Message;
use App\Application\Notification\MessageKey;
use App\Domain\Audit\Actor;
use App\Domain\Audit\AuditAction;
use App\Domain\Audit\AuditEntry;
use App\Domain\Audit\AuditKey;
use App\Domain\Enum\BookingStatus;
use App\Infrastructure\Db\AuditRow;
use App\Infrastructure\Db\BookingReader;
use App\Infrastructure\Db\TransactionRunner;
use App\Infrastructure\Notification\Messengers;
use App\Tenancy\Tenant;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Connection;
use Illuminate\Foundation\Queue\Queueable;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * A tenant's message the transport refused, tried again until it leaves or its tries run out.
 *
 * **It carries the message as it was written**, address, words and links, and that is why it is
 * encrypted: the plaintext manage token is in those words, and it cannot be minted again.
 *
 * **Each try asks first whether the message is still worth sending.** A tenant that closed, a key
 * switched off since and a booking or a customer that is gone end it quietly, as they end the
 * senders. Two kinds are about what is ahead and turn false by waiting: a reminder of a booking
 * that started, moved or is off, and a request for a decision that has been taken.
 *
 * **The waits grow**: a minute, five, fifteen, an hour and three, so a mail server's restart costs
 * a minute and a provider's bad afternoon is outlived. The My bookings link lives fifteen minutes
 * and is tried for six.
 *
 * **When the last try fails the message is lost, and it shows**: the job lands in failed_jobs,
 * from where queue:retry sends it once more, and one error line names the tenant, the message and
 * the booking, never the address. What it fails with is MessageNotSent, for the reason given there.
 */
final class SendAgain implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    /** Who the trail says wrote a lost message's row. */
    public const string ACTOR = 'send-again';

    /** The line of a message whose last try failed. */
    public const string LOST = 'A message was lost after its last try';

    /** @var list<int> seconds before each try */
    private const array WAITS = [60, 300, 900, 3600, 10800];

    /** @var list<int> */
    private const array LINK_WAITS = [60, 300];

    public readonly int $tries;

    public function __construct(
        public readonly int $tenantId,
        public readonly Message $message,
        public readonly ?int $revision = null,
    ) {
        $this->tries = count($this->waits());
    }

    /**
     * @return non-empty-list<int> seconds before each try, the first one's being the dispatch's own delay
     */
    public function waits(): array
    {
        return $this->message->key === MessageKey::MyBookingsLink ? self::LINK_WAITS : self::WAITS;
    }

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return array_slice($this->waits(), 1);
    }

    public function handle(BookingReader $bookings, Messengers $messengers, Clock $clock, LoggerInterface $log): void
    {
        try {
            $tenant = JobTenant::find($this->tenantId, self::class, $log);

            if (! $tenant instanceof Tenant || ! $messengers->for($tenant)->sends($this->message->key)) {
                return;
            }

            if ($this->message->bookingUuid !== null && ! $this->stillHolds($bookings, $tenant, $this->message->bookingUuid, $clock, $log)) {
                return;
            }

            $messengers->deliver($tenant, $this->message);
        } catch (Throwable $failure) {
            throw MessageNotSent::after(
                $failure,
                $this->message->bookingUuid ?? (string) $this->tenantId,
                $this->message->bookingUuid === null ? MessageNotSent::ABOUT_TENANT : MessageNotSent::ABOUT_BOOKING,
            );
        }
    }

    public function failed(?Throwable $failure): void
    {
        logger()->error(self::LOST, [
            'tenant' => $this->tenantId,
            'key' => $this->message->key->value,
            'booking' => $this->message->bookingUuid,
        ]);

        if ($this->message->bookingUuid !== null && $this->message->key->audience() === Audience::Customer) {
            $this->tellTheBusiness($this->message->bookingUuid);
        }
    }

    /**
     * The booking's trail says that its customer never got the message, so the business reads it on
     * Home and on the booking and can call them. Where the line cannot be written, the lost
     * message keeps the error line above, and the queue its failed job.
     */
    private function tellTheBusiness(string $uuid): void
    {
        try {
            $tenant = JobTenant::find($this->tenantId, self::class, logger());

            if ($tenant instanceof Tenant) {
                app(TransactionRunner::class)->run($tenant, fn (Connection $db) => AuditRow::write($db, new AuditEntry($uuid, AuditAction::MessageLost, Actor::job(self::ACTOR), [
                    AuditKey::MessageKey->value => $this->message->key,
                ])));
            }
        } catch (Throwable $unwritten) {
            report($unwritten);
        }
    }

    private function stillHolds(BookingReader $bookings, Tenant $tenant, string $uuid, Clock $clock, LoggerInterface $log): bool
    {
        $booking = $bookings->snapshot($tenant, $uuid);

        if ($booking === null || ErasedBooking::endsHere($booking, $tenant, $this->message->key, $log)) {
            return false;
        }

        return match ($this->message->key) {
            MessageKey::Reminder => $booking->status === BookingStatus::Confirmed
                && $clock->now() < $booking->startsAt()
                && $bookings->revision($tenant, $uuid) === $this->revision,
            MessageKey::ApprovalRequest, MessageKey::ApprovalNag => $booking->status->awaitsADecision(),
            default => true,
        };
    }
}
