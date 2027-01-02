<?php

declare(strict_types=1);

namespace App\Tenancy;

/**
 * A business's tax number as it is kept: the country and the number without the country's prefix.
 * The country is read from what was typed, so no form asks for it: nine digits are Greek, with or
 * without EL or GR before them; eight digits and a letter are Cypriot, with or without CY; any
 * other country's number starts with its own two letters, as an EU VAT number is written.
 *
 * A Greek number is judged by its check digit, which catches a mistyped digit without asking
 * anyone. A Cypriot one is judged by its shape and every other by its length alone, so a business
 * abroad is never refused for a rule of a country this class does not know. Spaces, dots and
 * hyphens are dropped, and a Greek letter that looks like a Latin one is read as that one, since
 * the prefix is easily typed with the keyboard still in Greek.
 */
final readonly class TaxNumber
{
    public const string GREECE = 'GR';

    public const string CYPRUS = 'CY';

    /** Longer than any number typed with its spaces, so a paste of anything else is refused. */
    public const int TYPED_MAX = 30;

    /** The longest match first: the two Greek prefixes as a whole, then each letter by its look. */
    private const array LATIN = [
        "\u{39A}\u{3A5}" => 'CY', "\u{393}\u{3A1}" => 'GR',
        "\u{391}" => 'A', "\u{392}" => 'B', "\u{393}" => 'G', "\u{395}" => 'E', "\u{396}" => 'Z', "\u{397}" => 'H', "\u{399}" => 'I', "\u{39A}" => 'K', "\u{39B}" => 'L',
        "\u{39C}" => 'M', "\u{39D}" => 'N', "\u{39F}" => 'O', "\u{3A1}" => 'P', "\u{3A4}" => 'T', "\u{3A5}" => 'Y', "\u{3A7}" => 'X',
    ];

    private function __construct(public string $country, public string $number) {}

    /** The number a text names, or null where it names none. */
    public static function tryFrom(string $typed): ?self
    {
        if (mb_strlen($typed) > self::TYPED_MAX) {
            return null;
        }

        $text = strtr(mb_strtoupper((string) preg_replace('/[\s.\-]+/u', '', $typed)), self::LATIN);

        if (preg_match('/\A(?:EL|GR)?([0-9]{9})\z/', $text, $greek) === 1) {
            return self::checksOut($greek[1]) ? new self(self::GREECE, $greek[1]) : null;
        }

        if (preg_match('/\A(?:CY)?([0-9]{8}[A-Z])\z/', $text, $cypriot) === 1) {
            return new self(self::CYPRUS, $cypriot[1]);
        }

        // A Greek or Cypriot prefix over a number of another shape is a mistake, not a country.
        if (preg_match('/\A(?!EL|GR|CY)([A-Z]{2})([0-9A-Z]{2,12})\z/', $text, $other) === 1 && preg_match('/[0-9]{2}/', $other[2]) === 1) {
            return new self($other[1], $other[2]);
        }

        return null;
    }

    /** The number as its own country writes it, and another's with the country before it. */
    public static function shown(string $country, string $number): string
    {
        return $country === self::GREECE ? $number : $country.$number;
    }

    /** The Greek check digit: the first eight by the powers of two, over eleven and then ten. */
    private static function checksOut(string $digits): bool
    {
        $sum = 0;

        for ($place = 0; $place < 8; $place++) {
            $sum += (int) $digits[$place] * 2 ** (8 - $place);
        }

        return $digits !== '000000000' && $sum % 11 % 10 === (int) $digits[8];
    }
}
