<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Health\Heartbeats;
use App\Jobs\Beat;
use Illuminate\Console\Command;

/**
 * The minute's sign of life, which the health check reads: the scheduler's by running at all, and
 * the queue's by the job it queues, which only a worker at work runs.
 */
final class BeatCommand extends Command
{
    protected $signature = 'health:beat';

    protected $description = 'Record that the scheduler ran and queue the same for the worker, for the health check. Scheduled every minute.';

    public function handle(Heartbeats $heartbeats): int
    {
        $heartbeats->beat(Heartbeats::SCHEDULER);
        Beat::dispatch();

        return self::SUCCESS;
    }
}
