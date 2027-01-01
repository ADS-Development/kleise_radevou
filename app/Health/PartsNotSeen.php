<?php

declare(strict_types=1);

namespace App\Health;

use RuntimeException;

/**
 * The health check's finding that a part behind the pages has stopped.
 */
final class PartsNotSeen extends RuntimeException
{
    /**
     * @param  list<string>  $parts
     */
    private function __construct(string $message, public readonly array $parts)
    {
        parent::__construct($message);
    }

    /**
     * @param  list<string>  $parts
     */
    public static function named(array $parts): self
    {
        return new self(sprintf('Not seen at work for more than %d minutes: %s.', Heartbeats::QUIET_MINUTES, implode(', ', $parts)), $parts);
    }
}
