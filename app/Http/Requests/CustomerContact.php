<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\ApiLines;
use Closure;

/**
 * Whether a customer can be reached at what was typed, as far as its spelling says: an email's
 * domain has an ending, which the framework's own email rule does not ask for, and a phone has
 * the digits a phone has. A Greek number is ten digits beginning 2 or 6 and a Cypriot one eight
 * beginning 2, 7 or 9, either with its country's prefix or without; any other country's needs its
 * prefix, + or 00, and eight to fifteen digits with it. Spaces, dots, dashes, slashes and brackets
 * are how people write a number and count for nothing. The number is stored as it was typed.
 */
final readonly class CustomerContact
{
    /** The email refusal's sentence, its key of api.php. */
    public const string EMAIL_SENTENCE = 'api.validation.customer_email.domain';

    /** The phone refusal's sentence, its key of the same. */
    public const string PHONE_SENTENCE = 'api.validation.customer_phone.digits';

    private const string DOMAIN_ENDING = '/@[^@\s]+\.(?:xn--[a-z0-9-]+|\p{L}{2,})$/iu';

    private const string GREEK = '/^[26]\d{9}$/';

    private const string CYPRIOT = '/^[279]\d{7}$/';

    private const string ABROAD = '/^[1-9]\d{7,14}$/';

    /**
     * The email rule, as a closure a form request lists after the framework's own.
     */
    public static function email(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || preg_match(self::DOMAIN_ENDING, $value) !== 1) {
                $fail(ApiLines::line(self::EMAIL_SENTENCE));
            }
        };
    }

    /**
     * The phone rule, for a phone that was given.
     */
    public static function phone(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || ! self::isPhone($value)) {
                $fail(ApiLines::line(self::PHONE_SENTENCE));
            }
        };
    }

    private static function isPhone(string $typed): bool
    {
        $number = preg_replace('/[\s().\/-]/u', '', $typed) ?? '';

        if (preg_match('/^(?:\+|00)(\d+)$/', $number, $abroad) !== 1) {
            return preg_match(self::GREEK, $number) === 1 || preg_match(self::CYPRIOT, $number) === 1;
        }

        return match (true) {
            str_starts_with($abroad[1], '30') => preg_match(self::GREEK, substr($abroad[1], 2)) === 1,
            str_starts_with($abroad[1], '357') => preg_match(self::CYPRIOT, substr($abroad[1], 3)) === 1,
            default => preg_match(self::ABROAD, $abroad[1]) === 1,
        };
    }
}
