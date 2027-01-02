<?php

declare(strict_types=1);

namespace App\OwnDomain;

/**
 * Who issues a connected host's certificate and brings its visitors to the platform. Every call may
 * leave the machine, so none is made inside a transaction.
 */
interface HostnameProvider
{
    /** Whether a host can be connected at all: the provider is named and its keys are set. */
    public function open(): bool;

    /** Whether a ready host is then opened from outside, as a visitor would, before it counts as live. */
    public function probed(): bool;

    /**
     * Registers the host and answers the provider's name for it; a host it holds already answers
     * the name it has.
     *
     * @throws ProviderFailed
     */
    public function register(HostName $host): string;

    /**
     * What the provider says of a host. $again asks it to try a waiting one now rather than at its
     * own next turn.
     *
     * @throws ProviderFailed
     */
    public function state(string $ref, bool $again = false): HostnameState;

    /**
     * Lets the host go, found by its name where the answer that named it was lost; one the provider
     * does not hold is gone already.
     *
     * @throws ProviderFailed
     */
    public function release(HostName $host, ?string $ref): void;
}
