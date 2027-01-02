<?php

declare(strict_types=1);

namespace App\Health;

use App\Application\Clock;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Database\ConnectionInterface;

/**
 * When the scheduler and the queue's worker were each last seen at work, and what the health check
 * makes of it. health:beat runs every minute: the scheduler is seen by its running, and the worker
 * by its running the Beat job the command queues, so a stopped cron silences both and a stopped
 * worker the second alone.
 *
 * A part is failing when it was not seen within QUIET_MINUTES, or never: a few missed minutes are
 * a deploy or a long job, and no more than that. The beats live in the cache, so clearing it
 * reads as failing until the next minute.
 */
final readonly class Heartbeats
{
    public const string DATABASE = 'database';

    public const string SCHEDULER = 'scheduler';

    public const string QUEUE = 'queue';

    public const int QUIET_MINUTES = 5;

    public function __construct(
        private Repository $cache,
        private ConnectionInterface $database,
        private Clock $clock,
    ) {}

    public function beat(string $part): void
    {
        $this->cache->forever(self::key($part), $this->clock->now()->getTimestamp());
    }

    /**
     * The listener of the health check's event: throws naming every failing part.
     */
    public function check(): void
    {
        // A database that cannot answer throws here, and the check answers down for it.
        $this->database->select('select 1');

        $failing = array_values(array_filter([self::SCHEDULER, self::QUEUE], $this->quiet(...)));

        if ($failing !== []) {
            throw PartsNotSeen::named($failing);
        }
    }

    private function quiet(string $part): bool
    {
        $seen = $this->cache->get(self::key($part));

        return ! is_numeric($seen) || $this->clock->now()->getTimestamp() - (int) $seen > self::QUIET_MINUTES * 60;
    }

    private static function key(string $part): string
    {
        return 'health.'.$part;
    }
}
