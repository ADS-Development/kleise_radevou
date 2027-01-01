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

    /** The titles known, folded, each a pattern; the first that matches is what the column is. */
    private const array TITLES = [
        self::EMAIL => '/^(e-?mail|mail|ηλεκτρονικ|ηλ\.? ?ταχ|διευθυνση (e-?mail|ηλεκ))/u',
        self::PHONE => '/^(κινητ|τηλ|mobile|phone|telephone|tel\b|cell|gsm|αριθμος τηλ|αρ\.? ?τηλ|σταθερ)/u',
        self::SURNAME => '/^(επωνυμο|επιθετο|last ?name|surname|family ?name)/u',
        self::NAME => '/^(ονομα|ον\/μο|πελατης$|full ?name|first ?name|name$|customer$|customer ?name|client$|client ?name)/u',
        self::NOTE => '/^(σημειωσ|σχολι|παρατηρησ|notes?$|comments?$|remarks?$)/u',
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
        $folded = strtr(trim($folded), ['ς' => 'σ']);

        foreach (self::TITLES as $column => $pattern) {
            if (preg_match(strtr($pattern, ['ς' => 'σ']), $folded) === 1) {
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
