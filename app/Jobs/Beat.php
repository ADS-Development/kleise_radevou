<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Health\Heartbeats;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * The queue's sign of life: a worker that runs it was at work. It touches no tenant.
 */
final class Beat implements ShouldQueue
{
    use Queueable;

    public function handle(Heartbeats $heartbeats): void
    {
        $heartbeats->beat(Heartbeats::QUEUE);
    }
}
