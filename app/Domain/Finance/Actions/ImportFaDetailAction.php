<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Finance\Exceptions\InvalidFaFileException;
use App\Domain\Finance\Models\BudgetFaImport;
use App\Domain\Shared\Actions\StoreFile;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use OpenSpout\Reader\XLSX\Reader;

/**
 * Mengekstrak baris ringkasan dari berkas FA asli (GLP039) menjadi snapshot draf.
 */
class ImportFaDetailAction
{
    private const ALLOWED_CODES = ['FAN.ZZ1', 'EBD.955', 'WA.2886'];

    private const MONTHS = [
        'januari' => 1, 'februari' => 2, 'maret' => 3, 'april' => 4, 'mei' => 5, 'juni' => 6,
        'juli' => 7, 'agustus' => 8, 'september' => 9, 'oktober' => 10, 'november' => 11, 'desember' => 12,
    ];

    public function handle(UploadedFile $upload, ?int $expectedYear = null, ?int $uploadedBy = null): BudgetFaImport
    {
        $rows = $this->readRows($upload->getRealPath());
        [$year, $periodLabel, $periodDate, $totals] = $this->parseHeader($rows);
        $items = $this->extractRows($rows);

        if ($expectedYear !== null && $year !== $expectedYear) {
            throw new InvalidFaFileException("Tahun anggaran berkas ({$year}) tidak sesuai dengan tahun yang dipilih ({$expectedYear}).");
        }

        if ($items === []) {
            throw new InvalidFaFileException('Tidak ada baris ringkasan FA yang ditemukan.');
        }

        return DB::transaction(function () use ($upload, $year, $periodLabel, $periodDate, $totals, $items, $uploadedBy) {
            $file = app(StoreFile::class)->handle(
                $upload,
                'fa-imports',
                'keuangan',
                'Impor FA '.$periodLabel,
                null,
                $uploadedBy ?? auth()->id(),
            );

            $import = BudgetFaImport::create([
                'year' => $year,
                'period_label' => $periodLabel,
                'period_date' => $periodDate,
                'version' => ((int) BudgetFaImport::where('year', $year)->where('period_label', $periodLabel)->max('version')) + 1,
                'status' => BudgetFaImport::STATUS_DRAFT,
                'source_file_id' => $file->id,
                'uploaded_by' => $uploadedBy ?? auth()->id(),
                'notes' => null,
                ...$totals,
            ]);

            $import->rows()->createMany($items);

            return $import->load('rows');
        });
    }

    /** @return list<list<mixed>> */
    private function readRows(string $path): array
    {
        $reader = new Reader;
        $reader->open($path);

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                $rows = [];
                foreach ($sheet->getRowIterator() as $row) {
                    $rows[] = array_map(
                        fn ($cell) => is_object($cell->getValue()) ? $cell->getValue() : trim((string) $cell->getValue()),
                        $row->getCells(),
                    );
                }

                return $rows;
            }
        } finally {
            $reader->close();
        }

        return [];
    }

    /** @param list<list<mixed>> $rows */
    private function parseHeader(array $rows): array
    {
        $all = implode(' ', array_map(fn ($row) => implode(' ', array_map('strval', $row)), array_slice($rows, 0, 12)));
        $totalIndex = $this->findRowIndex($rows, 'JUMLAH SELURUHNYA');
        $totalRow = $totalIndex === null ? [] : $rows[$totalIndex];

        // Judul laporan bisa berbeda dan tidak selalu di baris pertama (bisa ada kop/catatan di atasnya).
        // Terima judul yang diawali LAPORAN dan memuat kata kunci jenis laporan FA.
        $title = null;
        foreach (array_slice($rows, 0, 12) as $row) {
            $candidate = trim(implode(' ', array_map('strval', $row)));
            if ($candidate === '' || ! str_starts_with(strtolower($candidate), 'laporan')) {
                continue;
            }
            $lowerCandidate = strtolower($candidate);
            $isFaTitle = str_contains($lowerCandidate, 'realisasi')
                || str_contains($lowerCandidate, 'ketersediaan dana')
                || preg_match('/\bFA\b/i', $candidate) === 1;
            if ($isFaTitle) {
                $title = $candidate;
                break;
            }
        }
        if ($title === null) {
            throw new InvalidFaFileException('Header laporan FA tidak dikenali.');
        }

        $titleYear = preg_match('/\bTA\s*(\d{4})\b/i', $title, $titleMatch) ? (int) $titleMatch[1] : null;

        if (! preg_match('/Periode\s+([A-Za-z]+)\s+(\d{4})/i', $all, $matches)) {
            throw new InvalidFaFileException('Baris periode FA tidak dikenali.');
        }
        $monthName = strtolower($matches[1]);
        $periodYear = (int) $matches[2];
        if ($titleYear !== null && $titleYear !== $periodYear) {
            throw new InvalidFaFileException('Tahun anggaran pada judul dan periode FA tidak sesuai.');
        }
        $year = $titleYear ?? $periodYear;
        if (! isset(self::MONTHS[$monthName])) {
            throw new InvalidFaFileException('Periode FA tidak sesuai dengan tahun anggaran.');
        }
        if (! str_contains(strtolower($all), 'pagu revisi') || ! str_contains(strtolower($all), 'sisa anggaran')) {
            throw new InvalidFaFileException('Kolom wajib laporan FA tidak lengkap.');
        }
        if ($totalIndex === null || strtoupper(trim((string) ($totalRow[0] ?? ''))) !== 'JUMLAH SELURUHNYA') {
            throw new InvalidFaFileException('Baris JUMLAH SELURUHNYA tidak ditemukan.');
        }

        $totals = [
            'total_pagu' => $this->number($totalRow[16] ?? null),
            'total_lock' => $this->number($totalRow[18] ?? null) ?? 0,
            'total_realisasi_lalu' => $this->number($totalRow[22] ?? null) ?? 0,
            'total_realisasi_ini' => $this->number($totalRow[23] ?? null) ?? 0,
            'total_realisasi' => $this->firstNumber($totalRow, [25, 24]),
            'total_sisa' => $this->firstNumber($totalRow, [30, 29]),
        ];

        $percent = $this->firstNumber($totalRow, [28, 27]);
        $totals['total_persentase'] = $percent === null ? null : $this->percent($percent);

        foreach (['total_pagu', 'total_realisasi', 'total_sisa', 'total_persentase'] as $key) {
            if ($totals[$key] === null) {
                throw new InvalidFaFileException('Total '.$key.' pada baris JUMLAH SELURUHNYA tidak ditemukan.');
            }
        }

        $periodLabel = ucfirst($monthName).' '.$year;
        $periodDate = CarbonImmutable::create($year, self::MONTHS[$monthName], 1)->toDateString();

        return [$year, $periodLabel, $periodDate, $totals];
    }

    /** @param list<list<mixed>> $rows */
    private function findRowIndex(array $rows, string $needle): ?int
    {
        foreach ($rows as $index => $row) {
            if (strtoupper(trim((string) ($row[0] ?? ''))) === $needle) {
                return $index;
            }
        }

        return null;
    }

    /** @param list<list<mixed>> $rows */
    private function extractRows(array $rows): array
    {
        $items = [];
        $seen = [];

        $start = ($this->findRowIndex($rows, 'JUMLAH SELURUHNYA') ?? 8) + 1;
        foreach (array_slice($rows, $start) as $index => $row) {
            $code = trim((string) ($row[1] ?? ''));
            $code = $code !== '' ? $code : trim((string) ($row[2] ?? ''));
            $upper = strtoupper($code);

            if ($code === '' || str_starts_with($upper, '*') || str_starts_with($upper, '*LOCK')) {
                continue;
            }
            if (! str_starts_with($upper, 'GG') && ! in_array($upper, self::ALLOWED_CODES, true)) {
                continue;
            }

            $label = trim((string) ($row[3] ?? ''));
            $label = $label !== '' ? $label : trim((string) ($row[8] ?? ''));
            $label = $label !== '' ? $label : trim((string) ($row[10] ?? ''));
            if ($label === '') {
                continue;
            }

            $items[] = [
                'code' => $code,
                'label' => $label,
                'level' => $upper === 'GG' ? 'program' : 'kegiatan',
                'pagu_revisi' => $this->number($row[16] ?? null) ?? 0,
                'lock_pagu' => $this->number($row[18] ?? null) ?? 0,
                'realisasi_periode_lalu' => $this->number($row[22] ?? null) ?? 0,
                'realisasi_periode_ini' => $this->number($row[23] ?? null) ?? 0,
                'realisasi_kumulatif' => $this->number($row[25] ?? null) ?? 0,
                'persentase' => $this->percent($this->number($row[28] ?? null) ?? 0),
                'sisa' => $this->number($row[30] ?? null) ?? 0,
                'is_included' => ! isset($seen[$upper]),
                'sort_order' => $index + $start + 1,
            ];
            $seen[$upper] = true;
        }

        return $items;
    }

    private function firstNumber(array $row, array $columns): ?float
    {
        foreach ($columns as $column) {
            $value = $this->number($row[$column] ?? null);
            if ($value !== null) {
                return $value;
            }
        }

        return null;
    }

    private function number(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }
        $clean = str_replace(' ', '', trim((string) $value));
        if (str_contains($clean, ',')) {
            $clean = str_replace(',', '.', str_replace('.', '', $clean));
        } elseif (substr_count($clean, '.') > 1) {
            $clean = str_replace('.', '', $clean);
        }

        return is_numeric($clean) ? (float) $clean : null;
    }

    private function percent(float $value): float
    {
        return round($value <= 1.5 ? $value * 100 : $value, 2);
    }
}
