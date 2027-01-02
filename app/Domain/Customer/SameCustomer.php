<?php

declare(strict_types=1);

namespace App\Domain\Customer;

/**
 * Whether two spellings reach one customer, for the block on online booking: an email without its
 * tag, the part from a plus to the at sign, in lower case, and for the one provider that ignores
 * them without its dots; and a phone as its national digits, without the country's prefix for
 * Greece and Cyprus, whose numbers people write both ways.
 *
 * It compares and never rewrites: what a booking stores is what was typed.
 */
final readonly class SameCustomer
{
    private const array GMAIL = ['gmail.com', 'googlemail.com'];

    /** The fewest digits that say whose phone it is; a shorter one matches nobody. */
    private const int FEWEST_DIGITS = 8;

    /**
     * The address as one mailbox receives it.
     */
    public static function mailbox(string $email): string
    {
        $email = mb_strtolower(trim($email));
        $at = strrpos($email, '@');

        if ($at === false) {
            return $email;
        }

        $local = substr($email, 0, $at);
        $domain = substr($email, $at + 1);
        $plus = strpos($local, '+');

        if ($plus !== false && $plus > 0) {
            $local = substr($local, 0, $plus);
        }

        if (in_array($domain, self::GMAIL, true)) {
            return str_replace('.', '', $local).'@gmail.com';
        }

        return $local.'@'.$domain;
    }

    /**
     * The digits a phone is known by, or null where there are too few to tell.
     */
    public static function phone(?string $typed): ?string
    {
        $digits = preg_replace('/\D/', '', $typed ?? '') ?? '';

        if (preg_match('/^(?:00)?(?:30(\d{10})|357(\d{8}))$/', $digits, $national) === 1) {
            return $national[2] ?? $national[1];
        }

        $digits = preg_replace('/^00/', '', $digits) ?? '';

        return strlen($digits) < self::FEWEST_DIGITS ? null : $digits;
    }
}
