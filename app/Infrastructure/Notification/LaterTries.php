<?php

declare(strict_types=1);

namespace App\Infrastructure\Notification;

use App\Application\Notification\Message;
use App\Application\Notification\MessageKey;
use App\Application\Notification\PlatformMessage;
use App\Infrastructure\Db\BookingReader;
use App\Jobs\SendAgain;
use App\Jobs\SendPlatformAgain;
use App\Tenancy\Tenant;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Bus\Dispatcher;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * What the two mail seams do with a written message the transport refused: hand it to the queue to
 * be tried again later.
 *
 * The seams never throw, so the job that called one ends well whether or not the message left, and
 * without this a mail server that was down for a minute lost every message of that minute with one
 * log line to show for it. A message that could not be *rendered* is not handed over: the same
 * words would fail the same way.
 *
 * **Handing over never throws either**, for the seams' own reason. A queue that is not there is one
 * more log line, and the message is then as lost as it used to be.
 *
 * Under the sync driver there is no later: a job handed over would run inside this very call,
 * against the transport that refused a moment ago. So nothing is handed over there.
 */
final readonly class LaterTries
{
    public function __construct(
        private Dispatcher $bus,
        private LoggerInterface $log,
        private BookingReader $bookings,
        #[Config('queue.default')] private string $queue,
    ) {}

    public function message(Tenant $tenant, Message $message): void
    {
        $this->hand($message->key->value, $message->bookingUuid, $tenant->id, function () use ($tenant, $message): void {
            // A reminder names a start, so it is good for the state it was written about alone.
            $revision = $message->key === MessageKey::Reminder && $message->bookingUuid !== null
                ? $this->bookings->revision($tenant, $message->bookingUuid)
                : null;
            $job = new SendAgain($tenant->id, $message, $revision);

            $this->bus->dispatch($job->delay($job->waits()[0]));
        });
    }

    public function platformMessage(PlatformMessage $message): void
    {
        $this->hand($message->kind->value, null, $message->tenantId, function () use ($message): void {
            $this->bus->dispatch((new SendPlatformAgain($message))->delay(SendPlatformAgain::WAITS[0]));
        });
    }

    /**
     * @param  callable(): void  $dispatch
     */
    private function hand(string $key, ?string $booking, ?int $tenantId, callable $dispatch): void
    {
        if ($this->queue === 'sync') {
            return;
        }

        try {
            $dispatch();
        } catch (Throwable $failure) {
            $this->log->error('A message could not be queued to be tried again', [
                'tenant' => $tenantId,
                'key' => $key,
                'booking' => $booking,
                'exception' => $failure::class,
            ]);
        }
    }
}
