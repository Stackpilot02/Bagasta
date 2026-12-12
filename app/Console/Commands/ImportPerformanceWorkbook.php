<?php

namespace App\Console\Commands;

use App\Domain\Employee\Models\Employee;
use App\Domain\Performance\Actions\ImportPerformanceWorkbookAction;
use App\Domain\Performance\Support\PerformanceOutputEntryType;
use Illuminate\Console\Command;
use InvalidArgumentException;

class ImportPerformanceWorkbook extends Command
{
    protected $signature = 'kinerja:import-ro
        {file : Path berkas Excel Monitoring Kinerja Triwulanan}
        {--year= : Tahun periode, default tahun berjalan}
        {--quarters=3,4 : Daftar triwulan dipisah koma}
        {--team-leader=1 : ID atau nama pegawai yang menjadi Ketua Tim}
        {--force : Ganti isian yang sudah ada pada RO terkait}
        {--dry-run : Tampilkan ringkasan tanpa menyimpan}';

    protected $description = 'Impor Sasaran Strategis, IKU, RO, PIC, dan isian kinerja dari berkas Excel.';

    public function handle(ImportPerformanceWorkbookAction $action): int
    {
        $path = (string) $this->argument('file');
        $year = (int) ($this->option('year') ?: date('Y'));

        try {
            $quarters = $this->parseQuarters((string) $this->option('quarters'));
            $leader = $this->resolveLeader((string) $this->option('team-leader'));

            if (! $leader) {
                $this->error('Ketua Tim tidak ditemukan. Gunakan --team-leader dengan ID atau nama pegawai aktif.');

                return self::FAILURE;
            }

            $summary = $action->execute(
                $path,
                $year,
                $quarters,
                $leader->id,
                (bool) $this->option('dry-run'),
                (bool) $this->option('force'),
            );
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info(($this->option('dry-run') ? '[DRY RUN] ' : '').'Impor Kinerja tahun '.$summary['year'].' untuk Ketua Tim: '.$leader->name);
        $this->newLine();

        $rows = [];

        foreach ($summary['quarters'] as $quarter => $quarterSummary) {
            $rows[] = [
                $quarterSummary['sheet'],
                $quarterSummary['outputs'],
                $quarterSummary['entries'],
                $quarterSummary['warnings'],
            ];
        }

        $this->table(['Sheet', 'RO', 'Isian', 'Peringatan'], $rows);

        $this->line('Sasaran Strategis: '.$summary['targets']);
        $this->line('IKU: '.$summary['indicators']);
        $this->line('Master RO: '.$summary['outputs']);
        $this->line('RO per periode: '.$summary['period_outputs']);
        $this->line('PIC cocok: '.$summary['pics_matched']);

        $typeLabels = PerformanceOutputEntryType::labels();
        $entryRows = [];

        foreach ($summary['entry_types'] as $type => $count) {
            $entryRows[] = [$typeLabels[$type] ?? $type, $count];
        }

        if ($entryRows !== []) {
            $this->newLine();
            $this->table(['Jenis isian', 'Jumlah'], $entryRows);
        }

        if ($summary['pics_unmatched'] !== []) {
            $this->newLine();
            $this->warn('PIC tidak cocok dengan data pegawai:');

            foreach ($summary['pics_unmatched'] as $name) {
                $this->line(' - '.$name);
            }
        }

        if ($summary['warnings'] !== []) {
            $this->newLine();
            $this->warn('Peringatan:');

            foreach ($summary['warnings'] as $warning) {
                $this->line(' - '.$warning);
            }
        }

        if ($this->option('dry-run')) {
            $this->newLine();
            $this->comment('Tidak ada data yang disimpan karena --dry-run.');
        }

        return self::SUCCESS;
    }

    /**
     * @return array<int, int>
     */
    private function parseQuarters(string $value): array
    {
        $quarters = array_map('intval', array_filter(array_map('trim', explode(',', $value)), fn ($quarter) => $quarter !== ''));

        if ($quarters === []) {
            throw new InvalidArgumentException('Daftar triwulan tidak boleh kosong.');
        }

        return $quarters;
    }

    private function resolveLeader(string $value): ?Employee
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        if (ctype_digit($value)) {
            return Employee::query()->whereKey((int) $value)->where('is_active', true)->first();
        }

        return Employee::query()
            ->where('is_active', true)
            ->where('name', 'like', '%'.$value.'%')
            ->orderBy('name')
            ->first();
    }
}
