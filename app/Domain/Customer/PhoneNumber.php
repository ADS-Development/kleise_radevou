<?php

declare(strict_types=1);

namespace App\Domain\Customer;

/**
 * A phone number as people write one: with spaces, dots or dashes, with the country's code or
 * without. What is stored is what was typed; this reads it. Two numbers are the same where their
 * tails are, the last ten digits, which is how customers.phone_tail spells them, so
 * "+30 690 000 4821" and "6900004821" are one number and a country's code never hides a match.
 */
final readonly class PhoneNumber
{
    /** The digits two numbers are compared by, the length of a Greek number. */
    public const int TAIL = 10;

    /** The fewest digits a search is read as a phone's from: fewer would match half the list. */
    public const int SEARCHED_FROM = 3;

    /** The digits of an international number, its country's code among them, least and most. */
    private const int INTERNATIONAL_MIN = 8;

    private const int INTERNATIONAL_MAX = 15;

    /** The digits alone. */
    public static function digits(string $text): string
    {
        return preg_replace('/[^0-9]/', '', $text) ?? '';
    }

    /** The last ten digits, or null where the text holds none. */
    public static function tail(string $text): ?string
    {
        $digits = self::digits($text);

        return $digits === '' ? null : substr($digits, -self::TAIL);
    }

    /**
     * The digits a search looks for in a phone, or null where the text is no part of one: it holds
     * anything a phone is not written with, or too few digits to tell anybody apart. A country's
     * code written as +30 or 0030 is left out once a whole number follows it, so a number stored
     * without it is still found.
     */
    public static function searched(string $text): ?string
    {
        if (preg_match('~^\+?[0-9\s().\-/]+$~', $text) !== 1) {
            return null;
        }

        $digits = self::digits($text);

        if (preg_match('/^(?:00)?30([0-9]{10})$/', $digits, $whole) === 1) {
            return $whole[1];
        }

        return strlen($digits) < self::SEARCHED_FROM ? null : $digits;
    }

    /**
     * Whether the text could be somebody's number: ten digits from 2 or 6 as Greek numbers are,
     * eight from 2 or 9 as Cypriot ones are, or an international one written with + or 00.
     */
    public static function plausible(string $text): bool
    {
        if (preg_match('~^\+?[0-9\s().\-/]+$~', trim($text)) !== 1) {
            return false;
        }

        $digits = self::digits($text);

        if (str_starts_with(trim($text), '+') || str_starts_with($digits, '00')) {
            $length = strlen(preg_replace('/^00/', '', $digits) ?? '');

            return $length >= self::INTERNATIONAL_MIN && $length <= self::INTERNATIONAL_MAX;
        }

        return preg_match('/^(?:30)?[26][0-9]{9}$|^[29][0-9]{7}$/', $digits) === 1;
    }
}
