<?php

namespace Tests\Support;

use ZipArchive;

/**
 * Membuat berkas .xlsx minimal untuk pengujian impor Kinerja.
 */
class PerformanceWorkbookFixture
{
    /**
     * @param  array<string, array<int, array<string, int|string>>>  $sheets
     * @param  array<string, array<int, string>>  $merges
     */
    public static function write(string $path, array $sheets, array $merges = []): void
    {
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Tidak dapat membuat berkas fixture.');
        }

        $zip->addFromString('[Content_Types].xml', self::contentTypes($sheets));
        $zip->addFromString('_rels/.rels', self::packageRelationships());
        $zip->addFromString('xl/workbook.xml', self::workbook($sheets));
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbookRelationships($sheets));
        $zip->addFromString('xl/sharedStrings.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"/>');

        $index = 1;

        foreach ($sheets as $name => $rows) {
            $zip->addFromString(
                'xl/worksheets/sheet'.$index.'.xml',
                self::worksheet($rows, $merges[$name] ?? []),
            );

            $index++;
        }

        $zip->close();
    }

    /**
     * @param  array<string, array<int, array<string, int|string>>>  $sheets
     */
    private static function contentTypes(array $sheets): string
    {
        $overrides = '';

        $index = 1;

        foreach (array_keys($sheets) as $name) {
            $overrides .= '<Override PartName="/xl/worksheets/sheet'.$index.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $index++;
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .$overrides
            .'</Types>';
    }

    private static function packageRelationships(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    /**
     * @param  array<string, array<int, array<string, int|string>>>  $sheets
     */
    private static function workbook(array $sheets): string
    {
        $items = '';

        $index = 1;

        foreach (array_keys($sheets) as $name) {
            $items .= '<sheet name="'.self::escape($name).'" sheetId="'.$index.'" r:id="rId'.$index.'"/>';
            $index++;
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'.$items.'</sheets>'
            .'</workbook>';
    }

    /**
     * @param  array<string, array<int, array<string, int|string>>>  $sheets
     */
    private static function workbookRelationships(array $sheets): string
    {
        $items = '';

        $index = 1;

        foreach (array_keys($sheets) as $name) {
            $items .= '<Relationship Id="rId'.$index.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$index.'.xml"/>';
            $index++;
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .$items
            .'</Relationships>';
    }

    /**
     * @param  array<int, array<string, int|string>>  $rows
     * @param  array<int, string>  $merges
     */
    private static function worksheet(array $rows, array $merges): string
    {
        $items = '';

        foreach ($rows as $rowNumber => $cells) {
            $items .= '<row r="'.$rowNumber.'">';

            foreach ($cells as $column => $value) {
                $reference = $column.$rowNumber;

                if (is_int($value) || is_float($value)) {
                    $items .= '<c r="'.$reference.'"><v>'.$value.'</v></c>';
                } else {
                    $items .= '<c r="'.$reference.'" t="inlineStr"><is><t xml:space="preserve">'.self::escape($value).'</t></is></c>';
                }
            }

            $items .= '</row>';
        }

        $mergeXml = '';

        if ($merges !== []) {
            $mergeXml = '<mergeCells count="'.count($merges).'">';

            foreach ($merges as $merge) {
                $mergeXml .= '<mergeCell ref="'.self::escape($merge).'"/>';
            }

            $mergeXml .= '</mergeCells>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetData>'.$items.'</sheetData>'
            .$mergeXml
            .'</worksheet>';
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
