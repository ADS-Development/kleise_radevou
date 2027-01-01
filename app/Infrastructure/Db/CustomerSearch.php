<?php

declare(strict_types=1);

namespace App\Infrastructure\Db;

use App\Domain\Customer\PhoneNumber;
use LogicException;

/**
 * A search over a customer's columns as SQL, spelled once for the Bookings list and the Customers
 * list. A name matches a part of it in any case and with the Greek accents or without them, the
 * way people type into a search; an address matches a part of it in any case; and a phone matches
 * by its digits, however it was spelled, where the search itself reads as part of a number
 * (PhoneNumber::searched), so the last four digits find it. Wildcards are escaped. Only the columns
 * the caller names are read, which are the ones its viewer is shown.
 */
final readonly class CustomerSearch
{
    private const string ACCENTED = "\u{03AC}\u{03AD}\u{03AE}\u{03AF}\u{03CC}\u{03CD}\u{03CE}\u{03CA}\u{03CB}\u{0390}\u{03B0}\u{03C2}";

    private const string PLAIN = "\u{03B1}\u{03B5}\u{03B7}\u{03B9}\u{03BF}\u{03C5}\u{03C9}\u{03B9}\u{03C5}\u{03B9}\u{03C5}\u{03C3}";

    /**
     * The condition and what it binds.
     *
     * @param  array<string, literal-string>  $columns  each searchable column with its SQL
     * @param  list<string>  $searchIn  the ones this search reads
     * @return array{0: literal-string, 1: list<string>}
     */
    public static function condition(string $search, array $columns, array $searchIn): array
    {
        $sql = ['false'];
        $bindings = [];

        foreach ($searchIn as $name) {
            $column = $columns[$name] ?? throw new LogicException(sprintf('The customers search cannot read "%s".', $name));

            if ($name === 'customer_phone') {
                $digits = PhoneNumber::searched($search);

                if ($digits !== null) {
                    $sql[] = 'regexp_replace('.$column.", '[^0-9]', '', 'g') like ?";
                    $bindings[] = '%'.$digits.'%';
                }
            } elseif ($name === 'customer_name') {
                $sql[] = 'translate(lower('.$column."), '".self::ACCENTED."', '".self::PLAIN."') like ?";
                $bindings[] = self::like(self::folded($search));
            } else {
                $sql[] = $column.' ilike ?';
                $bindings[] = self::like($search);
            }
        }

        return ['('.implode(' or ', $sql).')', $bindings];
    }

    /** The text in lower case and without the Greek accents, as the SQL folds a name. */
    private static function folded(string $text): string
    {
        return strtr(mb_strtolower($text), array_combine(mb_str_split(self::ACCENTED), mb_str_split(self::PLAIN)));
    }

    private static function like(string $text): string
    {
        return '%'.addcslashes($text, '\\%_').'%';
    }
}
