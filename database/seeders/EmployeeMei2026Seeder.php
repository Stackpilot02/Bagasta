<?php

namespace Database\Seeders;

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\Grade;
use App\Domain\Employee\Models\Position;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use OpenSpout\Reader\XLSX\Reader;

class EmployeeMei2026Seeder extends Seeder
{
    public function run(): void
    {
        $filePath = base_path('Daftar_Pegawai_KONDISI_MEI_2026.xlsx');

        if (! file_exists($filePath)) {
            $this->command?->error("File {$filePath} tidak ditemukan.");

            return;
        }

        $reader = new Reader;
        $reader->open($filePath);

        $isHeader = true;

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $cells = array_map(fn ($cell) => $cell->getValue(), $row->getCells());

                if ($isHeader) {
                    $isHeader = false;
                    continue;
                }

                // Kolom: [0] NIP BPS, [1] NIP, [2] Nama, [3] Jabatan, [4] Wilayah,
                // [5] TMT Jab., [6] Gol.Akhir, [7] TMT Gol., [8] Status,
                // [9] Pend.(SK), [10] TMT CPNS, [11] Tempat Lahir
                $nip = trim((string) ($cells[1] ?? ''));
                $name = trim((string) ($cells[2] ?? ''));

                if ($nip === '' || $name === '') {
                    continue;
                }

                $positionName = trim((string) ($cells[3] ?? ''));
                $golCode = trim((string) ($cells[6] ?? ''));

                $position = $positionName !== ''
                    ? Position::query()->firstOrCreate(['name' => $positionName], ['is_active' => true])
                    : null;

                $grade = $golCode !== ''
                    ? Grade::query()->firstOrCreate(['code' => $golCode], ['name' => "Golongan {$golCode}"])
                    : null;

                Employee::query()->updateOrCreate(
                    ['nip' => $nip],
                    [
                        'name' => $name,
                        'position_id' => $position?->id,
                        'grade_id' => $grade?->id,
                        'rank_id' => null,
                        'email' => null,
                        'cpns_start_date' => $this->parseDate($cells[10] ?? null),
                        'rank_start_date' => $this->parseDate($cells[7] ?? null),
                        'employment_status' => $this->normalizeStatus((string) ($cells[8] ?? '')),
                        'is_active' => true,
                    ]
                );
            }
        }

        $reader->close();

        $this->command?->info(sprintf('%d pegawai Meiyi 2026 dimpor.', Employee::query()->where('nip', '!=', '000000000000000000')->count()));
    }

    private function normalizeStatus(string $status): string
    {
        $normalized = trim($status);

        return in_array($normalized, ['PNS', 'PPPK', 'CPNS'], true) ? $normalized : 'Lainnya';
    }

    private function parseDate(mixed $value): ?string
    {
        if (! $value) {
            return null;
        }

        $valueStr = trim((string) $value);

        if ($valueStr === '') {
            return null;
        }

        try {
            return Carbon::parse($valueStr)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }
}
