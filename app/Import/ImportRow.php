<?php

declare(strict_types=1);

namespace App\Import;

/**
 * One customer of a file, as its columns were read: the number of the row in the file, and a
 * name, a phone, an email and a note, each blank where the row says none.
 */
final readonly class ImportRow
{
    public function __construct(
        public int $line,
        public string $name,
        public string $phone,
        public string $email,
        public string $note,
    ) {}

    /**
     * The rows a request's JSON carries, or null where it is no list of rows within the most.
     *
     * @return ?list<self>
     */
    public static function all(mixed $rows, int $most): ?array
    {
        if (! is_array($rows) || ! array_is_list($rows) || count($rows) > $most) {
            return null;
        }

        $read = [];

        foreach ($rows as $row) {
            if (! is_array($row) || ! is_int($row['line'] ?? null) || $row['line'] < 1 || isset($read[$row['line']])) {
                return null;
            }

            $text = [];

            foreach (['name', 'phone', 'email', 'note'] as $field) {
                $value = $row[$field] ?? '';

                if (! is_string($value) || str_contains($value, "\0")) {
                    return null;
                }

                $text[$field] = trim($value);
            }

            $read[$row['line']] = new self($row['line'], $text['name'], $text['phone'], $text['email'], $text['note']);
        }

        return array_values($read);
    }
}
