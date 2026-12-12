<?php

namespace App\Domain\Performance\Support;

use InvalidArgumentException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Membaca berkas Excel (.xlsx) tanpa menambah dependency baru.
 *
 * Hanya mendukung kebutuhan impor Kinerja: daftar sheet, isi sel, dan
 * penggabungan sel vertikal (mis. PIC dan batas waktu satu blok IKU).
 */
class PerformanceWorkbookReader
{
    public function sheetNames(string $path): array
    {
        $zip = $this->open($path);
        $workbook = $this->xml($zip, 'xl/workbook.xml', 'Struktur workbook tidak ditemukan.');
        $relationships = $this->relationships($zip);

        $names = [];

        foreach ($workbook->sheets->sheet ?? [] as $sheet) {
            $name = trim((string) $sheet['name']);
            $relationshipId = (string) $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')->id;

            if ($name === '' || ! isset($relationships[$relationshipId])) {
                continue;
            }

            $names[$name] = $relationships[$relationshipId];
        }

        $zip->close();

        return $names;
    }

    /**
     * @return array<int, array<string, string>>
     */
    public function rows(string $path, string $sheetName): array
    {
        $zip = $this->open($path);
        $relationships = $this->relationships($zip);
        $workbook = $this->xml($zip, 'xl/workbook.xml', 'Struktur workbook tidak ditemukan.');

        $target = null;
        $mergeReferences = [];

        foreach ($workbook->sheets->sheet ?? [] as $sheet) {
            if (trim((string) $sheet['name']) === $sheetName) {
                $relationshipId = (string) $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')->id;
                $target = $relationships[$relationshipId] ?? null;
                break;
            }
        }

        if ($target === null) {
            $zip->close();

            throw new InvalidArgumentException("Sheet \"{$sheetName}\" tidak ditemukan pada berkas Excel.");
        }

        $sharedStrings = $this->sharedStrings($zip);
        $sheet = $this->xml($zip, $target, "Isi sheet \"{$sheetName}\" tidak ditemukan.");

        $rows = [];

        foreach ($sheet->sheetData->row ?? [] as $row) {
            $rowNumber = (int) $row['r'];

            foreach ($row->c ?? [] as $cell) {
                $reference = (string) $cell['r'];

                if (! preg_match('/^([A-Z]+)(\d+)$/', $reference, $matches)) {
                    continue;
                }

                $rows[$rowNumber][$matches[1]] = $this->cellValue($cell, $sharedStrings);
            }
        }

        foreach ($sheet->mergeCells->mergeCell ?? [] as $mergeCell) {
            $reference = (string) $mergeCell['ref'];
            $mergeReferences[] = $reference;

            if (! str_contains($reference, ':')) {
                continue;
            }

            [$start, $end] = explode(':', $reference, 2);

            if (! preg_match('/^([A-Z]+)(\d+)$/', $start, $startMatches) || ! preg_match('/^([A-Z]+)(\d+)$/', $end, $endMatches)) {
                continue;
            }

            $value = $rows[(int) $startMatches[2]][$startMatches[1]] ?? '';

            if (trim($value) === '') {
                continue;
            }

            foreach (range((int) $startMatches[2], (int) $endMatches[2]) as $rowNumber) {
                $rows[$rowNumber][$startMatches[1]] = $value;
            }
        }

        $zip->close();

        return $rows;
    }

    private function open(string $path): ZipArchive
    {
        if (! is_file($path)) {
            throw new InvalidArgumentException('Berkas Excel tidak ditemukan.');
        }

        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            throw new InvalidArgumentException('Berkas Excel tidak dapat dibuka.');
        }

        return $zip;
    }

    private function xml(ZipArchive $zip, string $path, string $message): SimpleXMLElement
    {
        $content = $zip->getFromName($path);

        if ($content === false) {
            throw new InvalidArgumentException($message);
        }

        $xml = simplexml_load_string($content);

        if ($xml === false) {
            throw new InvalidArgumentException($message);
        }

        return $xml;
    }

    /**
     * @return array<string, string>
     */
    private function relationships(ZipArchive $zip): array
    {
        $relationships = $this->xml($zip, 'xl/_rels/workbook.xml.rels', 'Relasi workbook tidak ditemukan.');
        $mapping = [];

        foreach ($relationships->Relationship ?? [] as $relationship) {
            $id = (string) $relationship['Id'];
            $target = (string) $relationship['Target'];

            if ($target === '') {
                continue;
            }

            $mapping[$id] = str_starts_with($target, '/') ? ltrim($target, '/') : 'xl/'.$target;
        }

        return $mapping;
    }

    /**
     * @return array<int, string>
     */
    private function sharedStrings(ZipArchive $zip): array
    {
        $content = $zip->getFromName('xl/sharedStrings.xml');

        if ($content === false) {
            return [];
        }

        $xml = simplexml_load_string($content);

        if ($xml === false) {
            return [];
        }

        $strings = [];

        foreach ($xml->si ?? [] as $item) {
            $texts = [];

            if (isset($item->t)) {
                $texts[] = (string) $item->t;
            }

            foreach ($item->r ?? [] as $run) {
                $texts[] = (string) $run->t;
            }

            $strings[] = implode('', $texts);
        }

        return $strings;
    }

    /**
     * @param  array<int, string>  $sharedStrings
     */
    private function cellValue(SimpleXMLElement $cell, array $sharedStrings): string
    {
        $type = (string) $cell['t'];
        $value = isset($cell->v) ? (string) $cell->v : '';

        if ($type === 's') {
            return $sharedStrings[(int) $value] ?? '';
        }

        if ($type === 'inlineStr') {
            return isset($cell->is->t) ? (string) $cell->is->t : '';
        }

        return $value;
    }
}
