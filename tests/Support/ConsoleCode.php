<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Clock;
use App\Platform\Totp;

/**
 * The authenticator app of every operator addOperator makes: its secret, and the code it shows.
 */
final class ConsoleCode
{
    public const string SECRET = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';

    /** The code at the bound clock's now, or so many half minutes from it, of this app or another's secret. */
    public static function now(string $secret = self::SECRET, int $drift = 0): string
    {
        return Totp::code($secret, Totp::stepAt(app(Clock::class)->now()) + $drift);
    }
}
