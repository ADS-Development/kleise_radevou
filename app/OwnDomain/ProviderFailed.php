<?php

declare(strict_types=1);

namespace App\OwnDomain;

use RuntimeException;

/**
 * The provider could not be asked, or answered something else than an answer. Its message names the
 * step and the status, and never the token or the host.
 */
final class ProviderFailed extends RuntimeException
{
    /** The provider no longer holds the name it was asked about. */
    public readonly bool $gone;

    public function __construct(string $message, bool $gone = false)
    {
        parent::__construct($message);
        $this->gone = $gone;
    }
}
