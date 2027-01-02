<?php

declare(strict_types=1);

namespace App\Platform;

use DateTimeImmutable;

/**
 * The code an authenticator app shows, RFC 6238 as every such app computes it with no setting:
 * HMAC-SHA1 over the count of thirty-second steps since the epoch, six digits. A code is taken a
 * step early or late, for a phone whose clock is a little off.
 */
final readonly class Totp
{
    private const string ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    private const int SECONDS = 30;

    private const int DIGITS = 6;

    /** A new secret: 160 random bits in base32, the spelling an app takes by hand. */
    public static function secret(): string
    {
        return self::base32(32);
    }

    /** Random base32 letters, five bits each. */
    public static function base32(int $length): string
    {
        $text = '';

        for ($i = 0; $i < $length; $i++) {
            $text .= self::ALPHABET[random_int(0, 31)];
        }

        return $text;
    }

    public static function code(string $secret, int $step): string
    {
        $digest = hash_hmac('sha1', pack('J', $step), self::bytes($secret), true);
        $offset = ord($digest[19]) & 0x0F;
        $number = ((ord($digest[$offset]) & 0x7F) << 24) | (ord($digest[$offset + 1]) << 16) | (ord($digest[$offset + 2]) << 8) | ord($digest[$offset + 3]);

        return str_pad((string) ($number % 10 ** self::DIGITS), self::DIGITS, '0', STR_PAD_LEFT);
    }

    public static function stepAt(DateTimeImmutable $at): int
    {
        return intdiv($at->getTimestamp(), self::SECONDS);
    }

    /** The step the code given belongs to, now's or a neighbour's, or null where it is none of them. */
    public static function stepOf(string $secret, string $code, DateTimeImmutable $now): ?int
    {
        $found = null;

        foreach ([-1, 0, 1] as $drift) {
            $step = self::stepAt($now) + $drift;

            if (hash_equals(self::code($secret, $step), $code)) {
                $found = $step;
            }
        }

        return $found;
    }

    /** The address an app reads off the QR code. */
    public static function uri(string $secret, string $issuer, string $account): string
    {
        return 'otpauth://totp/'.rawurlencode($issuer.':'.$account).'?'.http_build_query(['secret' => $secret, 'issuer' => $issuer], '', '&', PHP_QUERY_RFC3986);
    }

    private static function bytes(string $secret): string
    {
        $bits = '';

        foreach (str_split($secret) as $letter) {
            $bits .= str_pad(decbin((int) strpos(self::ALPHABET, $letter)), 5, '0', STR_PAD_LEFT);
        }

        $bytes = '';

        foreach (str_split(substr($bits, 0, intdiv(strlen($bits), 8) * 8), 8) as $byte) {
            $bytes .= chr((int) bindec($byte));
        }

        return $bytes;
    }
}
