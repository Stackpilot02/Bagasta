<?php

namespace App\Domain\Finance\Services;

use App\Domain\Finance\Models\BudgetFaImport;

class FaSummaryService
{
    public function applyToSummary(array $summary, BudgetFaImport $import): array
    {
        $rows = $import->rows->where('is_included', true);

        if ($rows->isEmpty()) {
            // Snapshot lama tanpa baris aktif tetap memakai total tersimpan agar card tidak kosong.
            $totals = $import->totals();
        } else {
            $pagu = (float) $rows->sum('pagu_revisi');
            $realisasi = (float) $rows->sum('realisasi_kumulatif');

            $totals = [
                'total_pagu' => $pagu,
                'total_realisasi' => $realisasi,
                'total_sisa' => (float) $rows->sum('sisa'),
                'total_persentase' => $pagu > 0 ? round($realisasi / $pagu * 100, 2) : 0.0,
                'total_lock' => (float) $rows->sum('lock_pagu'),
                'total_realisasi_lalu' => (float) $rows->sum('realisasi_periode_lalu'),
                'total_realisasi_ini' => (float) $rows->sum('realisasi_periode_ini'),
            ];
        }

        return array_merge($summary, [
            'current_ceiling' => $totals['total_pagu'],
            'total_realizations' => $totals['total_realisasi'],
            'remaining_budget' => $totals['total_sisa'],
            'realization_percentage' => $totals['total_persentase'],
            'latest_revision_number' => null,
            'fa_period_label' => $import->period_label,
            'fa_lock' => $totals['total_lock'],
            'fa_realisasi_lalu' => $totals['total_realisasi_lalu'],
            'fa_realisasi_ini' => $totals['total_realisasi_ini'],
        ]);
    }

    public function chartData(BudgetFaImport $import): array
    {
        $rows = $import->rows->where('is_included', true);
        $activities = $rows->where('level', 'kegiatan')->values();
        $programs = $rows->where('level', 'program')->values();

        return [
            'labels' => $activities->pluck('code')->all(),
            'uraian' => $activities->pluck('label')->all(),
            'pagu' => $activities->map(fn ($row) => (float) $row->pagu_revisi)->all(),
            'realisasi' => $activities->map(fn ($row) => (float) $row->realisasi_kumulatif)->all(),
            'persentase' => $activities->map(fn ($row) => (float) $row->persentase)->all(),
            'sisa' => $activities->map(fn ($row) => (float) $row->sisa)->all(),
            'alert_count' => $activities->filter(fn ($row) => (float) $row->persentase < 50)->count(),
            'programs' => $programs->map(fn ($row) => [
                'code' => $row->code,
                'label' => $row->label,
                'pagu' => (float) $row->pagu_revisi,
                'realisasi' => (float) $row->realisasi_kumulatif,
            ])->all(),
        ];
    }
}
