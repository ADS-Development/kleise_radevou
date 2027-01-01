<?php

declare(strict_types=1);

namespace Tests\Support;

use RuntimeException;
use ZipArchive;

/**
 * A small Excel workbook written by hand as Excel writes one: a text cell points at the shared
 * strings, a number is a number, a blank cell is absent, so a row may skip columns and a file rows.
 */
final class Workbook
{
    /**
     * @param  array<int, array<string, string|int|float>>  $rows  each row's cells by their letter, by the row's number
     */
    public static function file(array $rows): string
    {
        $strings = [];
        $sheet = '';

        foreach ($rows as $number => $cells) {
            $sheet .= '<row r="'.$number.'">';

            foreach ($cells as $letter => $value) {
                if (is_string($value)) {
                    $strings[] = '<si><t xml:space="preserve">'.htmlspecialchars($value, ENT_XML1).'</t></si>';
                    $sheet .= '<c r="'.$letter.$number.'" t="s"><v>'.(count($strings) - 1).'</v></c>';
                } else {
                    $sheet .= '<c r="'.$letter.$number.'"><v>'.$value.'</v></c>';
                }
            }

            $sheet .= '</row>';
        }

        $main = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $related = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $path = tempnam(sys_get_temp_dir(), 'workbook') ?: throw new RuntimeException('No temporary file.');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0"?><workbook xmlns="'.$main.'" xmlns:r="'.$related."\"><sheets><sheet name=\"\u{03A0}\u{03B5}\u{03BB}\u{03AC}\u{03C4}\u{03B5}\u{03C2}\" sheetId=\"4\" r:id=\"rId7\"/></sheets></workbook>");
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId7" Type="'.$related.'/worksheet" Target="worksheets/customers.xml"/></Relationships>');
        $zip->addFromString('xl/sharedStrings.xml', '<?xml version="1.0"?><sst xmlns="'.$main.'">'.implode('', $strings).'</sst>');
        $zip->addFromString('xl/worksheets/customers.xml', '<?xml version="1.0"?><worksheet xmlns="'.$main.'"><sheetData>'.$sheet.'</sheetData></worksheet>');
        $zip->close();

        return $path;
    }
}
