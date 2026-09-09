<?php

namespace Database\Seeders;

use App\Domain\Employee\Models\Employee;
use App\Domain\Performance\Models\PerformanceEntry;
use App\Domain\Performance\Models\PerformanceEvidence;
use App\Domain\Performance\Models\PerformanceIndicator;
use App\Domain\Performance\Models\PerformancePeriod;
use App\Domain\Performance\Models\StrategicTarget;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use OpenSpout\Reader\XLSX\Reader;

class PerformanceTwIiExcelSeeder extends Seeder
{
    public function run(): void
    {
        $filePath = base_path('1221_Lembar Kerja Monitoring Kinerja Triwulanan.xlsx');

        if (! file_exists($filePath)) {
            $this->command->error("File {$filePath} tidak ditemukan.");

            return;
        }

        DB::transaction(function () use ($filePath): void {
            PerformancePeriod::query()->where(['year' => 2026, 'quarter' => 2])->get()->each->delete();
            PerformanceIndicator::query()->where('year', 2026)->delete();
            StrategicTarget::query()->where('year', 2026)->delete();

            $reader = new Reader;
            $reader->open($filePath);

            foreach ($reader->getSheetIterator() as $sheet) {
                if ($sheet->getName() !== 'TW II 2026') {
                    continue;
                }

                $currentTarget = null;
                $currentTargetName = '';
                $currentIndicator = null;
                $currentEntry = null;
                $currentTargetName = '';
                $sortOrder = 0;
                foreach ($sheet->getRowIterator() as $row) {
                    $cells = array_map(fn ($cell) => $cell->getValue(), $row->getCells());
                    $code = trim((string) ($cells[0] ?? ''));
                    if ($code === 'No' || $code === '-1' || Str::contains($code, 'Kode Satker')) {
                        continue;
                    }
                    $targetName = trim((string) ($cells[1] ?? ''));
                    $indicatorName = trim((string) ($cells[2] ?? ''));
                    $activity = $this->clean($cells[3] ?? null);
                    $obstacle = $this->clean($cells[4] ?? null);
                    $solution = $this->clean($cells[5] ?? null);
                    $followUp = $this->clean($cells[6] ?? null);
                    $picName = trim((string) ($cells[7] ?? ''));
                    $deadline = $this->parseDate($cells[8] ?? null);
                    $evidenceUrl = trim((string) ($cells[9] ?? ''));

                    if ($targetName !== '') {
                        $currentTargetName = $targetName;
                    }

                    if ($code !== '' && $indicatorName !== '' && $currentTargetName !== '') {
                        $sortOrder++;
                        $currentTarget = StrategicTarget::query()->updateOrCreate(
                            ['year' => 2026, 'code' => $code],
                            ['name' => $currentTargetName, 'is_active' => true, 'sort_order' => $sortOrder]
                        );

                        $currentIndicator = PerformanceIndicator::query()->updateOrCreate(
                            ['year' => 2026, 'strategic_target_id' => $currentTarget->id, 'code' => $code],
                            ['name' => $indicatorName, 'is_active' => true, 'sort_order' => $sortOrder]
                        );
                    }

                    if (! $currentTarget || ! $currentIndicator || $activity === '') {
                        continue;
                    }

                    if ($picName !== '') {
                        $leader = $this->findEmployee($picName);
                        if (! $leader) {
                            $this->command->warn("PIC tidak ditemukan: {$picName}");
                            $currentEntry = null;

                            continue;
                        }

                        $period = PerformancePeriod::query()->firstOrCreate([
                            'year' => 2026,
                            'quarter' => 2,
                            'team_leader_id' => $leader->id,
                        ], ['team_id' => null]);

                        $currentEntry = PerformanceEntry::query()->create([
                            'performance_period_id' => $period->id,
                            'strategic_target_id' => $currentTarget->id,
                            'performance_indicator_id' => $currentIndicator->id,
                            'activity_text' => $activity,
                            'obstacle_text' => $obstacle ?: null,
                            'solution_text' => $solution ?: null,
                            'follow_up_plan' => $followUp ?: null,
                            'follow_up_deadline' => $deadline,
                            'sort_order' => $sortOrder,
                        ]);
                        $currentEntry->pics()->syncWithoutDetaching([$leader->id => ['created_at' => now()]]);

                        if (Str::startsWith($evidenceUrl, ['http://', 'https://'])) {
                            PerformanceEvidence::query()->create([
                                'performance_entry_id' => $currentEntry->id,
                                'external_url' => $evidenceUrl,
                                'title' => 'Bukti dukung TW II 2026',
                                'sort_order' => 1,
                            ]);
                        }

                        continue;
                    }

                    if ($currentEntry) {
                        $currentEntry->update([
                            'activity_text' => $this->append($currentEntry->activity_text, $activity),
                            'obstacle_text' => $this->append($currentEntry->obstacle_text, $obstacle),
                            'solution_text' => $this->append($currentEntry->solution_text, $solution),
                            'follow_up_plan' => $this->append($currentEntry->follow_up_plan, $followUp),
                        ]);
                    }
                }
            }

            $reader->close();
        });
    }

    private function clean(mixed $value): string
    {
        return trim((string) $value);
    }

    private function append(?string $base, string $addition): ?string
    {
        if ($addition === '') {
            return $base;
        }

        return trim(($base ? $base."\n\n" : '').$addition);
    }

    private function parseDate(mixed $value): ?string
    {
        if (! $value) {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        try {
            return Carbon::parse((string) $value)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    private function findEmployee(string $name): ?Employee
    {
        $needle = $this->normalizeName($name);

        return Employee::query()
            ->where('nip', '!=', '000000000000000000')
            ->get()
            ->sortBy(fn (Employee $employee) => levenshtein($needle, $this->normalizeName($employee->name)))
            ->first(fn (Employee $employee) => levenshtein($needle, $this->normalizeName($employee->name)) <= 8);
    }

    private function normalizeName(string $name): string
    {
        return str($name)
            ->lower()
            ->replace(['.', ',', 'br '], ['', '', ''])
            ->replaceMatches('/\s+/', ' ')
            ->trim()
            ->toString();
    }
}
