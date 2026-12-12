<?php

namespace App\Domain\Performance\Actions;

use App\Domain\Employee\Models\Employee;
use App\Domain\Performance\Models\PerformanceOutput;
use App\Domain\Performance\Models\PerformancePeriod;
use App\Domain\Performance\Models\PerformancePeriodOutput;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Menyimpan identitas RO pada satu periode: PIC tunggal dan batas waktu.
 */
class SavePerformancePeriodOutputAction
{
    /**
     * @param  array{
     *     year: int,
     *     quarter: int,
     *     team_leader_id: int,
     *     team_id?: int|null,
     *     performance_output_id: int,
     *     pic_id: int,
     *     follow_up_deadline?: string|null,
     *     sort_order?: int
     * }  $data
     */
    public function execute(array $data): PerformancePeriodOutput
    {
        $year = (int) $data['year'];
        $quarter = (int) $data['quarter'];

        if ($quarter < 1 || $quarter > 4) {
            throw new InvalidArgumentException('Triwulan harus berada di antara 1 dan 4.');
        }

        $output = PerformanceOutput::with('indicator')->find($data['performance_output_id'] ?? null);

        if (! $output || ! $output->is_active) {
            throw new InvalidArgumentException('Rincian Output (RO) tidak ditemukan atau tidak aktif.');
        }

        if ((int) $output->indicator?->year !== $year) {
            throw new InvalidArgumentException('Rincian Output (RO) tidak sesuai dengan tahun pengisian.');
        }

        $pic = Employee::query()
            ->whereKey($data['pic_id'] ?? null)
            ->where('is_active', true)
            ->first();

        if (! $pic) {
            throw new InvalidArgumentException('PIC harus pegawai aktif.');
        }

        $leader = Employee::find($data['team_leader_id'] ?? null);

        if (! $leader) {
            throw new InvalidArgumentException('Ketua Tim tidak ditemukan.');
        }

        $deadline = $data['follow_up_deadline'] ?? null;

        return DB::transaction(function () use ($data, $year, $quarter, $output, $pic, $leader, $deadline) {
            $period = PerformancePeriod::firstOrCreate(
                [
                    'year' => $year,
                    'quarter' => $quarter,
                    'team_leader_id' => $leader->id,
                ],
                [
                    'team_id' => $data['team_id'] ?? $leader->team_id,
                ]
            );

            return PerformancePeriodOutput::updateOrCreate(
                [
                    'performance_period_id' => $period->id,
                    'performance_output_id' => $output->id,
                ],
                [
                    'pic_id' => $pic->id,
                    'follow_up_deadline' => $deadline ?: null,
                    'sort_order' => (int) ($data['sort_order'] ?? 0),
                ]
            )->fresh(['period', 'output.indicator', 'pic']);
        });
    }
}
