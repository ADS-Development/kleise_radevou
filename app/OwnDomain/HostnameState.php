<?php

declare(strict_types=1);

namespace App\OwnDomain;

/**
 * What the provider says of one host: ready, or what it still waits for.
 */
final readonly class HostnameState
{
    private function __construct(public bool $ready, public ?DomainProblem $problem) {}

    public static function ready(): self
    {
        return new self(true, null);
    }

    public static function waiting(DomainProblem $problem): self
    {
        return new self(false, $problem);
    }
}
