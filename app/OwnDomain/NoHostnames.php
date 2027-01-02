<?php

declare(strict_types=1);

namespace App\OwnDomain;

/**
 * No provider: nothing can be connected, and what was connected is left as it stands.
 */
final readonly class NoHostnames implements HostnameProvider
{
    private const string NONE = 'No provider of own domains is set.';

    public function open(): bool
    {
        return false;
    }

    public function probed(): bool
    {
        return true;
    }

    public function register(HostName $host): string
    {
        throw new ProviderFailed(self::NONE);
    }

    public function state(string $ref, bool $again = false): HostnameState
    {
        throw new ProviderFailed(self::NONE);
    }

    public function release(HostName $host, ?string $ref): void
    {
        throw new ProviderFailed(self::NONE);
    }
}
