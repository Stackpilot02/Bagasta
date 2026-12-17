<?php

namespace App\Domain\Monitoring\Services;

use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Monitoring\Models\MonitoringSubmission;

/**
 * Menghitung data dashboard ringkasan per item monitoring:
 * KPI, total capaian, ranking pegawai, dan usulan JP yang menunggu verifikasi.
 */
class MonitoringDashboardService
{
    public function __construct(private readonly MonitoringProgressService $progress)
    {
    }

    /**
     * @return array{summary: array{total: int, done: int, percentage: float}, remaining: int, total_value: float, average_value: float, pending_count: int, pending_value: float, top: \Illuminate\Support\Collection, bottom: \Illuminate\Support\Collection}
     */
    public function data(MonitoringItem $item, int $year, ?int $month): array
    {
        $rows = $this->progress->rows($item, $year, $month);
        $total = $rows->count();
        $done = $rows->where('done', true)->count();
        $summary = [
            'total' => $total,
            'done' => $done,
            'percentage' => $total > 0 ? round($done / $total * 100, 1) : 0.0,
        ];
        $totalValue = (float) $rows->sum(fn ($row) => (float) $row['value']);
        $averageValue = $total > 0 ? round($totalValue / $total, 2) : 0.0;

        $descending = $rows->sort(function (array $left, array $right): int {
            return ((float) $right['value'] <=> (float) $left['value'])
                ?: strcmp($left['employee']->name, $right['employee']->name);
        })->values();
        $ascending = $rows->sort(function (array $left, array $right): int {
            return ((float) $left['value'] <=> (float) $right['value'])
                ?: strcmp($left['employee']->name, $right['employee']->name);
        })->values();

        $pendingCount = 0;
        $pendingValue = 0.0;

        if ($item->isNumeric()) {
            // Query ringan: dashboard tidak membutuhkan relasi berkas/pegawai usulan.
            $pending = MonitoringSubmission::query()
                ->where('monitoring_item_id', $item->id)
                ->pending()
                ->where('period_year', $year)
                ->when($month !== null, fn ($q) => $q->where('period_month', $month), fn ($q) => $q->whereNull('period_month'))
                ->selectRaw('COUNT(*) as total_count, COALESCE(SUM(value), 0) as total_value')
                ->toBase()
                ->first();
            $pendingCount = (int) ($pending->total_count ?? 0);
            $pendingValue = (float) ($pending->total_value ?? 0);
        }

        return [
            'summary' => $summary,
            'remaining' => max(0, $summary['total'] - $summary['done']),
            'total_value' => $totalValue,
            'average_value' => $averageValue,
            'pending_count' => $pendingCount,
            'pending_value' => $pendingValue,
            'top' => $descending->take(5),
            'bottom' => $ascending->take(5),
        ];
    }
}
