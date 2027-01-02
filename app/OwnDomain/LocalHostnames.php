<?php

declare(strict_types=1);

namespace App\OwnDomain;

/**
 * The provider of a copy on one computer: every host is ready at once and nobody is asked.
 */
final readonly class LocalHostnames implements HostnameProvider
{
    public function open(): bool
    {
        return true;
    }

    public function probed(): bool
    {
        return false;
    }

    public function register(HostName $host): string
    {
        return 'local';
    }

    public function state(string $ref, bool $again = false): HostnameState
    {
        return HostnameState::ready();
    }

    public function release(HostName $host, ?string $ref): void {}
}
