<?php

declare(strict_types=1);

namespace App\Import;

use Normalizer;
use SimpleXMLElement;
use XMLReader;
use ZipArchive;

/**
 * A spreadsheet's first sheet as rows of text: an Excel workbook (.xlsx) or a CSV, told apart by
 * the bytes and never by the name. Every cell is text, trimmed; the blank rows are left out, each
 * row keeps the number it has in the file, and every row is as wide as the widest.
 *
 * A CSV is read in the encoding it is written in: UTF-8 with or without its mark, UTF-16 with one,
 * and anything else as Windows-1253, which is how Excel saves one in Greek. Its separator is the
 * one the first lines use most, a semicolon, a comma or a tab.
 *
 * A workbook is a zip of XML, read entry by entry with the network off, no document type
 * admitted and each entry's unpacked size bounded, so a small file cannot unpack into the
 * server's memory. A number is written the way the sheet shows a phone, whole and never as
 * 6.9E+9. An old .xls and a workbook with a password share one container, and both are refused
 * with what to do about it.
 */
final readonly class SheetReader
{
    /** The most rows a file is read to, the titles' row beside them. */
    public const int ROWS = 5000;

    /** The most columns a row is read to. */
    public const int COLUMNS = 40;

    /** The most characters a cell is read to: more than any field takes, so a long note is refused and never cut. */
    private const int CELL = 4000;

    /** The most bytes one entry of a workbook may unpack to. */
    private const int ENTRY_BYTES = 60_000_000;

    /** How many lines the separator is told from. */
    private const int TOLD_FROM = 5;

    private const string WORKBOOK_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    /**
     * @return array<int, list<string>> the rows by their number in the file, from 1
     *
     * @throws SheetUnreadable
     */
    public static function rows(string $path): array
    {
        $head = (string) file_get_contents($path, length: 8);

        $rows = match (true) {
            str_starts_with($head, "PK\x03\x04") => self::workbook($path),
            str_starts_with($head, "\xD0\xCF\x11\xE0") => throw new SheetUnreadable(SheetUnreadable::OLD_EXCEL),
            str_starts_with($head, '%PDF') => throw new SheetUnreadable(SheetUnreadable::TYPE),
            default => self::csv((string) file_get_contents($path)),
        };

        if ($rows === []) {
            throw new SheetUnreadable(SheetUnreadable::EMPTY);
        }

        $width = max(array_map(count(...), $rows));

        return array_map(fn (array $row): array => array_pad($row, $width, ''), $rows);
    }

    /**
     * @return array<int, list<string>>
     */
    private static function csv(string $bytes): array
    {
        $text = self::utf8($bytes);

        if (str_contains($text, "\0")) {
            throw new SheetUnreadable(SheetUnreadable::TYPE);
        }

        $stream = fopen('php://temp', 'r+') ?: throw new SheetUnreadable(SheetUnreadable::BROKEN);
        fwrite($stream, $text);
        rewind($stream);
        $separator = self::separator($text);
        $rows = [];
        $number = 0;

        while (($cells = fgetcsv($stream, null, $separator, '"', '')) !== false) {
            self::keep($rows, ++$number, array_map(fn (?string $cell): string => $cell ?? '', $cells));
        }

        fclose($stream);

        return $rows;
    }

    private static function utf8(string $bytes): string
    {
        $text = match (true) {
            str_starts_with($bytes, "\xEF\xBB\xBF") => substr($bytes, 3),
            str_starts_with($bytes, "\xFF\xFE") => mb_convert_encoding(substr($bytes, 2), 'UTF-8', 'UTF-16LE'),
            str_starts_with($bytes, "\xFE\xFF") => mb_convert_encoding(substr($bytes, 2), 'UTF-8', 'UTF-16BE'),
            mb_check_encoding($bytes, 'UTF-8') => $bytes,
            default => iconv('WINDOWS-1253', 'UTF-8//IGNORE', $bytes),
        };

        return is_string($text) ? $text : throw new SheetUnreadable(SheetUnreadable::BROKEN);
    }

    private static function separator(string $text): string
    {
        $lines = implode("\n", array_slice(preg_split('/\R/', $text, self::TOLD_FROM + 1) ?: [], 0, self::TOLD_FROM));
        $counts = ['tab' => substr_count($lines, "\t"), 'semicolon' => substr_count($lines, ';'), 'comma' => substr_count($lines, ',')];
        arsort($counts);

        return ['tab' => "\t", 'semicolon' => ';', 'comma' => ','][array_key_first($counts)];
    }

    /**
     * @return array<int, list<string>>
     */
    private static function workbook(string $path): array
    {
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new SheetUnreadable(SheetUnreadable::BROKEN);
        }

        try {
            if ($zip->locateName('xl/workbook.xml') === false) {
                throw new SheetUnreadable(SheetUnreadable::TYPE);
            }

            return self::sheet(self::entry($zip, self::firstSheet($zip)), self::sharedStrings($zip));
        } finally {
            $zip->close();
        }
    }

    private static function entry(ZipArchive $zip, string $name): string
    {
        $stat = $zip->statName($name);

        if ($stat === false || $stat['size'] > self::ENTRY_BYTES) {
            throw new SheetUnreadable(SheetUnreadable::BROKEN);
        }

        $xml = $zip->getFromName($name, self::ENTRY_BYTES);

        if (! is_string($xml) || stripos(substr($xml, 0, 1000), '<!DOCTYPE') !== false) {
            throw new SheetUnreadable(SheetUnreadable::BROKEN);
        }

        return $xml;
    }

    /** The entry of the workbook's first sheet, by its relationship; the usual name where it says none. */
    private static function firstSheet(ZipArchive $zip): string
    {
        $workbook = self::xml(self::entry($zip, 'xl/workbook.xml'));
        $id = (string) ($workbook->sheets->sheet[0]?->attributes(self::WORKBOOK_NS)['id'] ?? '');

        if ($zip->locateName('xl/_rels/workbook.xml.rels') !== false) {
            foreach (self::xml(self::entry($zip, 'xl/_rels/workbook.xml.rels'))->Relationship as $relationship) {
                if ((string) $relationship['Id'] === $id) {
                    $target = (string) $relationship['Target'];

                    return str_starts_with($target, '/') ? substr($target, 1) : 'xl/'.$target;
                }
            }
        }

        return 'xl/worksheets/sheet1.xml';
    }

    private static function xml(string $xml): SimpleXMLElement
    {
        $read = simplexml_load_string($xml, options: LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

        return $read instanceof SimpleXMLElement ? $read : throw new SheetUnreadable(SheetUnreadable::BROKEN);
    }

    /**
     * The texts the cells point at by number, each the runs of its item joined, the phonetic ones left out.
     *
     * @return list<string>
     */
    private static function sharedStrings(ZipArchive $zip): array
    {
        if ($zip->locateName('xl/sharedStrings.xml') === false) {
            return [];
        }

        $reader = self::reader(self::entry($zip, 'xl/sharedStrings.xml'));
        $strings = [];

        while ($reader->read()) {
            if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'si') {
                $strings[] = self::textOf($reader);
            }
        }

        return $strings;
    }

    /**
     * @param  list<string>  $strings
     * @return array<int, list<string>>
     */
    private static function sheet(string $xml, array $strings): array
    {
        $reader = self::reader($xml);
        $rows = [];
        $number = 0;
        $cells = [];

        while ($reader->read()) {
            if ($reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 'row') {
                self::keep($rows, $number, array_values($cells));
                $cells = [];
            }

            if ($reader->nodeType !== XMLReader::ELEMENT) {
                continue;
            }

            if ($reader->localName === 'row') {
                $number = (int) ($reader->getAttribute('r') ?? $number + 1);
                $cells = [];
            } elseif ($reader->localName === 'c') {
                $at = self::column((string) $reader->getAttribute('r')) ?? count($cells);

                if ($at < self::COLUMNS) {
                    $cells = array_pad($cells, $at, '');
                    $cells[$at] = self::cell($reader, $strings);
                }
            }
        }

        return $rows;
    }

    /** @param  list<string>  $strings */
    private static function cell(XMLReader $reader, array $strings): string
    {
        $type = $reader->getAttribute('t') ?? 'n';
        $value = self::textOf($reader, $type === 'inlineStr' ? 't' : 'v');

        return match ($type) {
            's' => $strings[(int) $value] ?? '',
            'e' => '',
            'n' => self::number($value),
            default => $value,
        };
    }

    /** A whole number without an exponent or a fraction, as the sheet shows a phone; any other as it is. */
    private static function number(string $value): string
    {
        if (! is_numeric($value) || ctype_digit($value)) {
            return $value;
        }

        $number = (float) $value;

        return floor($number) === $number && abs($number) < 1e15 ? sprintf('%.0f', $number) : $value;
    }

    /** The zero-based column of a cell's reference, B7 being 1, or null where it has none. */
    private static function column(string $reference): ?int
    {
        if (preg_match('/^([A-Z]{1,3})[0-9]+$/', $reference, $parts) !== 1) {
            return null;
        }

        return array_reduce(str_split($parts[1]), fn (int $at, string $letter): int => $at * 26 + ord($letter) - 64, 0) - 1;
    }

    private static function reader(string $xml): XMLReader
    {
        $reader = XMLReader::fromString($xml, null, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_COMPACT);

        return $reader;
    }

    /** The text of the elements named inside the element the reader is on, leaving it on that element's end. */
    private static function textOf(XMLReader $reader, string $named = 't'): string
    {
        if ($reader->isEmptyElement) {
            return '';
        }

        $depth = $reader->depth;
        $text = '';
        $in = false;
        $phonetic = false;

        while ($reader->read() && $reader->depth > $depth) {
            if ($reader->localName === 'rPh') {
                $phonetic = $reader->nodeType === XMLReader::ELEMENT;
            } elseif ($reader->localName === $named) {
                $in = $reader->nodeType === XMLReader::ELEMENT && ! $reader->isEmptyElement;
            } elseif ($in && ! $phonetic && in_array($reader->nodeType, [XMLReader::TEXT, XMLReader::CDATA, XMLReader::SIGNIFICANT_WHITESPACE], true)) {
                $text .= $reader->value;
            }
        }

        return $text;
    }

    /**
     * Keeps a row that says something, its cells trimmed, composed and bounded.
     *
     * @param  array<int, list<string>>  $rows
     * @param  list<string>  $cells
     */
    private static function keep(array &$rows, int $number, array $cells): void
    {
        $row = array_map(self::tidy(...), array_slice($cells, 0, self::COLUMNS));

        if (implode('', $row) === '') {
            return;
        }

        // The titles' row, and a title over it as our own CSV has, are beside the most.
        if (count($rows) >= self::ROWS + 2) {
            throw new SheetUnreadable(SheetUnreadable::TOO_MANY);
        }

        $rows[$number] = $row;
    }

    /** A cell's text: one form for each letter, no odd spaces, no apostrophe that only kept it text. */
    private static function tidy(string $cell): string
    {
        $text = Normalizer::normalize(mb_scrub(mb_substr($cell, 0, self::CELL)), Normalizer::FORM_C);
        $text = preg_replace('/^[\s\x{00A0}\x{200B}\x{FEFF}]+|[\s\x{00A0}\x{200B}\x{FEFF}]+$/u', '', is_string($text) ? $text : '') ?? '';

        return preg_match("/^'[+=@\\-0-9]/", $text) === 1 ? substr($text, 1) : $text;
    }
}
