<?php

use App\Import\ColumnGuess;
use App\Import\ImportCheck;
use App\Import\ImportRow;
use App\Import\SheetReader;
use App\Import\SheetUnreadable;
use Tests\Support\Workbook;

/*
 * A file of customers read as rows: an Excel workbook and a CSV however it was saved, and what each
 * of its columns seems to be.
 */

/** A file holding the bytes given. */
function sheetOf(string $bytes): string
{
    $path = tempnam(sys_get_temp_dir(), 'sheet') ?: throw new RuntimeException('No temporary file.');
    file_put_contents($path, $bytes);

    return $path;
}

function unreadable(string $path): ?string
{
    try {
        SheetReader::rows($path);
    } catch (SheetUnreadable $unreadable) {
        return $unreadable->key;
    }

    return null;
}

it('reads a workbook, its texts, its phones kept as numbers, its blank cells and its rows by their number', function () {
    $path = Workbook::file([
        1 => ['A' => "\u{039F}\u{03BD}\u{03BF}\u{03BC}\u{03B1}\u{03C4}\u{03B5}\u{03C0}\u{03CE}\u{03BD}\u{03C5}\u{03BC}\u{03BF}", 'B' => "\u{039A}\u{03B9}\u{03BD}\u{03B7}\u{03C4}\u{03CC}", 'C' => 'e-mail'],
        2 => ['A' => " \u{039C}\u{03AC}\u{03C1}\u{03B9}\u{03BF}\u{03C2} \u{03A0}\u{03B1}\u{03C0}\u{03C0}\u{03AC}\u{03C2} ", 'B' => 6900004821],
        5 => ['B' => 6.9E+9, 'C' => 'niki@example.com'],
    ]);

    expect(SheetReader::rows($path))->toBe([
        1 => ["\u{039F}\u{03BD}\u{03BF}\u{03BC}\u{03B1}\u{03C4}\u{03B5}\u{03C0}\u{03CE}\u{03BD}\u{03C5}\u{03BC}\u{03BF}", "\u{039A}\u{03B9}\u{03BD}\u{03B7}\u{03C4}\u{03CC}", 'e-mail'],
        2 => ["\u{039C}\u{03AC}\u{03C1}\u{03B9}\u{03BF}\u{03C2} \u{03A0}\u{03B1}\u{03C0}\u{03C0}\u{03AC}\u{03C2}", '6900004821', ''],
        5 => ['', '6900000000', 'niki@example.com'],
    ]);
});

it('reads a CSV in every encoding and with every separator Excel saves one in', function (string $bytes) {
    expect(SheetReader::rows(sheetOf($bytes)))->toBe([1 => ["\u{038C}\u{03BD}\u{03BF}\u{03BC}\u{03B1}", "\u{039A}\u{03B9}\u{03BD}\u{03B7}\u{03C4}\u{03CC}"], 2 => ["\u{0386}\u{03BD}\u{03BD}\u{03B1}, \u{03A1}\u{03AE}\u{03B3}\u{03B1}", '6900004821']]);
})->with([
    'Greek Windows, semicolons' => fn () => iconv('UTF-8', 'WINDOWS-1253', "\u{038C}\u{03BD}\u{03BF}\u{03BC}\u{03B1};\u{039A}\u{03B9}\u{03BD}\u{03B7}\u{03C4}\u{03CC}\r\n\u{0386}\u{03BD}\u{03BD}\u{03B1}, \u{03A1}\u{03AE}\u{03B3}\u{03B1};6900004821\r\n"),
    'UTF-8 with its mark, commas' => "\u{FEFF}\u{038C}\u{03BD}\u{03BF}\u{03BC}\u{03B1},\u{039A}\u{03B9}\u{03BD}\u{03B7}\u{03C4}\u{03CC}\n\"\u{0386}\u{03BD}\u{03BD}\u{03B1}, \u{03A1}\u{03AE}\u{03B3}\u{03B1}\",6900004821\n",
    'UTF-8 bare, blank lines after' => "\u{038C}\u{03BD}\u{03BF}\u{03BC}\u{03B1};\u{039A}\u{03B9}\u{03BD}\u{03B7}\u{03C4}\u{03CC}\n\u{0386}\u{03BD}\u{03BD}\u{03B1}, \u{03A1}\u{03AE}\u{03B3}\u{03B1};6900004821\n\n;\n",
    'UTF-16, tabs' => fn () => "\xFF\xFE".mb_convert_encoding("\u{038C}\u{03BD}\u{03BF}\u{03BC}\u{03B1}\t\u{039A}\u{03B9}\u{03BD}\u{03B7}\u{03C4}\u{03CC}\r\n\u{0386}\u{03BD}\u{03BD}\u{03B1}, \u{03A1}\u{03AE}\u{03B3}\u{03B1}\t6900004821\r\n", 'UTF-16LE', 'UTF-8'),
]);

it('reads a cell our own files kept as text behind an apostrophe', function () {
    expect(SheetReader::rows(sheetOf("Name,Phone\nAnna,'+30 6900004821\n")))->toBe([1 => ['Name', 'Phone'], 2 => ['Anna', '+30 6900004821']]);
});

it('refuses what it cannot read with what to do about it', function () {
    expect(unreadable(sheetOf("\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1")))->toBe(SheetUnreadable::OLD_EXCEL)
        ->and(unreadable(sheetOf('%PDF-1.7')))->toBe(SheetUnreadable::TYPE)
        ->and(unreadable(sheetOf("PK\x03\x04 and nothing more")))->toBe(SheetUnreadable::BROKEN)
        ->and(unreadable(sheetOf("\n\n")))->toBe(SheetUnreadable::EMPTY)
        ->and(unreadable(sheetOf('')))->toBe(SheetUnreadable::EMPTY)
        ->and(unreadable(sheetOf("\x89PNG\r\n\x1A\n\0\0\0\rIHDR")))->toBe(SheetUnreadable::TYPE)
        ->and(unreadable(sheetOf("Name\n".str_repeat("Anna\n", SheetReader::ROWS + 2))))->toBe(SheetUnreadable::TOO_MANY)
        ->and(unreadable(sheetOf("Name\n".str_repeat("Anna\n", SheetReader::ROWS))))->toBeNull();
});

it('admits no document type in a workbook', function () {
    $path = Workbook::file([1 => ['A' => 'Anna']]);
    $zip = new ZipArchive;
    $zip->open($path);
    $zip->addFromString('xl/worksheets/customers.xml', '<?xml version="1.0"?><!DOCTYPE x [<!ENTITY e SYSTEM "file:///etc/hostname">]><worksheet><sheetData><row r="1"><c r="A1" t="inlineStr"><is><t>&e;</t></is></c></row></sheetData></worksheet>');
    $zip->close();

    expect(unreadable($path))->toBe(SheetUnreadable::BROKEN);
});

it('guesses the columns by their titles, in Greek and English, and by their looks where there are none', function () {
    expect(ColumnGuess::of([1 => ["\u{039A}\u{03C9}\u{03B4}. \u{03C0}\u{03B5}\u{03BB}.", "\u{0395}\u{03A0}\u{03A9}\u{039D}\u{03A5}\u{039C}\u{039F}", "\u{038C}\u{03BD}\u{03BF}\u{03BC}\u{03B1}", "\u{039A}\u{03B9}\u{03BD}\u{03B7}\u{03C4}\u{03CC}", 'E-mail', "\u{03A3}\u{03C7}\u{03CC}\u{03BB}\u{03B9}\u{03B1}"]]))->toBe(['titles' => 1, 'columns' => ['skip', 'surname', 'name', 'phone', 'email', 'note']])
        ->and(ColumnGuess::of([1 => ['My shop', '', ''], 3 => ['Full name', 'Mobile', 'Notes'], 4 => ['Anna', '6900004821', '']]))->toBe(['titles' => 3, 'columns' => ['name', 'phone', 'note']])
        ->and(ColumnGuess::of([1 => ['00318', "\u{0386}\u{03BD}\u{03BD}\u{03B1} \u{03A1}\u{03AE}\u{03B3}\u{03B1}", '690 000 4821', 'anna@example.com'], 2 => ['00319', "\u{039D}\u{03AF}\u{03BA}\u{03BF}\u{03C2}", '2100000000', '']]))->toBe(['titles' => null, 'columns' => ['skip', 'name', 'phone', 'email']]);
});

it('says what is wrong with a row, a field at a time', function () {
    $error = fn (string $name, string $phone = '', string $email = '', string $note = ''): ?string => ImportCheck::error(new ImportRow(2, $name, $phone, $email, $note))['code'] ?? null;

    expect($error('Anna'))->toBeNull()
        ->and($error('Anna', '+30 690 000 4821', 'anna@example.com', 'Short'))->toBeNull()
        ->and($error(''))->toBe('name_missing')
        ->and($error(str_repeat('a', 121)))->toBe('name_long')
        ->and($error('Anna', '69000048'))->toBe('phone')
        ->and($error('Anna', '', 'anna@'))->toBe('email')
        ->and($error('Anna', '', '', str_repeat('a', 2001)))->toBe('note_long');
});

it('takes rows only as the screen sends them', function () {
    expect(ImportRow::all([['line' => 2, 'name' => ' Anna ', 'phone' => null]], 5))->toEqual([new ImportRow(2, 'Anna', '', '', '')])
        ->and(ImportRow::all('rows', 5))->toBeNull()
        ->and(ImportRow::all([['name' => 'Anna']], 5))->toBeNull()
        ->and(ImportRow::all([['line' => 2, 'name' => ['Anna']]], 5))->toBeNull()
        ->and(ImportRow::all([['line' => 2], ['line' => 2]], 5))->toBeNull()
        ->and(ImportRow::all([['line' => 2], ['line' => 3]], 1))->toBeNull();
});
