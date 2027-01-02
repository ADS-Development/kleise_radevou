<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Application\Notification\PlatformMessage;
use App\Infrastructure\Notification\MailedPlatformMessages;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * One of the platform's own messages the transport refused, tried again until it leaves or its
 * tries run out: SendAgain's other half, encrypted for the same reason, since a verification
 * or a set-password link is a credential.
 *
 * Nothing is asked before a try. The platform's messages sit outside the tenant's switches, the
 * closing email goes to a tenant that is closing, and the shortest-lived link among them outlives
 * the last wait.
 */
final class SendPlatformAgain implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    /** The line of a message whose last try failed. */
    public const string LOST = 'A platform message was lost after its last try';

    /** @var non-empty-list<int> seconds before each try, the first one's being the dispatch's own delay */
    public const array WAITS = [60, 300, 900, 3600, 10800];

    public int $tries = 5;

    public function __construct(public readonly PlatformMessage $message) {}

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return array_slice(self::WAITS, 1);
    }

    public function handle(MailedPlatformMessages $messages): void
    {
        try {
            $messages->deliver($this->message);
        } catch (Throwable $failure) {
            throw MessageNotSent::after($failure, (string) ($this->message->tenantId ?? 'none'), MessageNotSent::ABOUT_TENANT);
        }
    }

    public function failed(?Throwable $failure): void
    {
        logger()->error(self::LOST, [
            'tenant' => $this->message->tenantId,
            'kind' => $this->message->kind->value,
        ]);
    }
}
