<?php

declare(strict_types=1);

namespace App\Import;

use App\Domain\Customer\PhoneNumber;
use Normalizer;

/**
 * What each column of a file is, guessed for the person to look over: from its title where the
 * file has titles, in Greek or English with or without accents, and from what its cells look like
 * otherwise. A column nothing tells is skipped, so what the business keeps about a customer
 * elsewhere, a code, a balance, is never brought in unasked.
 */
final readonly class ColumnGuess
{
    public const string NAME = 'name';

    public const string SURNAME = 'surname';

    public const string PHONE = 'phone';

    public const string EMAIL = 'email';

    public const string NOTE = 'note';

    public const string SKIP = 'skip';

    /** How many first rows may hold the titles: a file may open with a line that names it. */
    private const int TITLES_WITHIN = 5;

    /** How many rows a column's look is read from. */
    private const int LOOKED_AT = 50;

    /**
     * The titles known, folded, each a pattern; the first that matches is what the column is. The
     * Greek of each is, in order: for email, electronic, el. address and address of email; for a
     * phone, mobile, tel, number of tel, no. tel and landline; the two words for a surname; name,
     * name/surname and customer; and note, comment and remark, each by its stem.
     */
    private const array TITLES = [
        self::EMAIL => '/^(e-?mail|mail|\x{03B7}\x{03BB}\x{03B5}\x{03BA}\x{03C4}\x{03C1}\x{03BF}\x{03BD}\x{03B9}\x{03BA}|\x{03B7}\x{03BB}\.? ?\x{03C4}\x{03B1}\x{03C7}|\x{03B4}\x{03B9}\x{03B5}\x{03C5}\x{03B8}\x{03C5}\x{03BD}\x{03C3}\x{03B7} (e-?mail|\x{03B7}\x{03BB}\x{03B5}\x{03BA}))/u',
        self::PHONE => '/^(\x{03BA}\x{03B9}\x{03BD}\x{03B7}\x{03C4}|\x{03C4}\x{03B7}\x{03BB}|mobile|phone|telephone|tel\b|cell|gsm|\x{03B1}\x{03C1}\x{03B9}\x{03B8}\x{03BC}\x{03BF}\x{03C3} \x{03C4}\x{03B7}\x{03BB}|\x{03B1}\x{03C1}\.? ?\x{03C4}\x{03B7}\x{03BB}|\x{03C3}\x{03C4}\x{03B1}\x{03B8}\x{03B5}\x{03C1})/u',
        self::SURNAME => '/^(\x{03B5}\x{03C0}\x{03C9}\x{03BD}\x{03C5}\x{03BC}\x{03BF}|\x{03B5}\x{03C0}\x{03B9}\x{03B8}\x{03B5}\x{03C4}\x{03BF}|last ?name|surname|family ?name)/u',
        self::NAME => '/^(\x{03BF}\x{03BD}\x{03BF}\x{03BC}\x{03B1}|\x{03BF}\x{03BD}\/\x{03BC}\x{03BF}|\x{03C0}\x{03B5}\x{03BB}\x{03B1}\x{03C4}\x{03B7}\x{03C3}$|full ?name|first ?name|name$|customer$|customer ?name|client$|client ?name)/u',
        self::NOTE => '/^(\x{03C3}\x{03B7}\x{03BC}\x{03B5}\x{03B9}\x{03C9}\x{03C3}|\x{03C3}\x{03C7}\x{03BF}\x{03BB}\x{03B9}|\x{03C0}\x{03B1}\x{03C1}\x{03B1}\x{03C4}\x{03B7}\x{03C1}\x{03B7}\x{03C3}|notes?$|comments?$|remarks?$)/u',
    ];

    /**
     * @param  array<int, list<string>>  $rows
     * @return array{titles: ?int, columns: list<string>} the number of the titles' row, null where there is none, and each column
     */
    public static function of(array $rows): array
    {
        $number = null;
        $best = [];

        foreach (array_slice($rows, 0, self::TITLES_WITHIN, true) as $at => $row) {
            $columns = array_map(self::titled(...), $row);

            if (count(array_diff($columns, [self::SKIP])) > count(array_diff($best, [self::SKIP]))) {
                [$number, $best] = [$at, $columns];
            }
        }

        return ['titles' => $number, 'columns' => $number === null ? self::looked(array_values($rows)) : $best];
    }

    private static function titled(string $title): string
    {
        $folded = preg_replace('/\p{M}/u', '', self::decomposed($title)) ?? '';
        // A final sigma is the same letter.
        $folded = strtr(trim($folded), ["\u{03C2}" => "\u{03C3}"]);

        foreach (self::TITLES as $column => $pattern) {
            if (preg_match($pattern, $folded) === 1) {
                return $column;
            }
        }

        return self::SKIP;
    }

    /** A text in lower case with each accent a mark of its own. */
    public static function decomposed(string $text): string
    {
        $decomposed = Normalizer::normalize(mb_strtolower($text), Normalizer::FORM_D);

        return is_string($decomposed) ? $decomposed : '';
    }

    /**
     * @param  list<list<string>>  $rows
     * @return list<string>
     */
    private static function looked(array $rows): array
    {
        $columns = [];

        foreach (array_keys($rows[0] ?? []) as $at) {
            $cells = array_filter(array_map(fn (array $row): string => $row[$at] ?? '', array_slice($rows, 0, self::LOOKED_AT)), fn (string $cell): bool => $cell !== '');
            $most = fn (callable $looks): bool => $cells !== [] && count(array_filter($cells, $looks)) * 2 > count($cells);

            $columns[] = match (true) {
                $most(fn (string $cell): bool => str_contains($cell, '@')) => self::EMAIL,
                $most(PhoneNumber::plausible(...)) => self::PHONE,
                ! in_array(self::NAME, $columns, true) && $most(fn (string $cell): bool => preg_match('/^[\p{L}][\p{L}\s.\'-]+$/u', $cell) === 1) => self::NAME,
                default => self::SKIP,
            };
        }

        return $columns;
    }
}
