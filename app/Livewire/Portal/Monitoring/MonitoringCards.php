<?php

namespace App\Livewire\Portal\Monitoring;

use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Monitoring\Services\MonitoringProgressService;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Kartu ringkasan monitoring di Dashboard.
 * Pemegang izin monitoring.view melihat agregat seluruh pegawai;
 * pengguna lain hanya melihat status pribadi (bila akun terkait pegawai).
 */
class MonitoringCards extends Component
{
    public function render(): View
    {
        $user = auth()->user();
        $canViewAll = $user?->can('monitoring.view') ?? false;
        $employee = $user?->employee;

        $now = now()->timezone('Asia/Jakarta');
        $year = (int) $now->format('Y');
        $month = (int) $now->format('n');

        $items = MonitoringItem::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $service = app(MonitoringProgressService::class);
        $cards = collect();

        if ($canViewAll) {
            foreach ($items as $item) {
                $effectiveMonth = $item->period_type === MonitoringItem::PERIOD_MONTHLY ? $month : null;
                $summary = $service->summary($item, $year, $effectiveMonth);
                $rows = $service->rows($item, $year, $effectiveMonth);
                $pendingNames = $rows->where('done', false)->pluck('employee.name')->values();
                $remaining = max(0, $summary['total'] - $summary['done']);

                $cards->push([
                    'item' => $item,
                    'year' => $year,
                    'month' => $effectiveMonth,
                    'summary' => $summary,
                    'status' => null,
                    'names' => $pendingNames->take(3)->all(),
                    'remaining' => $remaining,
                    'source_url' => $this->sourceUrl($item),
                ]);
            }
        } elseif ($employee !== null) {
            foreach ($items as $item) {
                $effectiveMonth = $item->period_type === MonitoringItem::PERIOD_MONTHLY ? $month : null;
                $status = $service->statusFor($item, $employee->id, $year, $effectiveMonth);

                $cards->push([
                    'item' => $item,
                    'year' => $year,
                    'month' => $effectiveMonth,
                    'summary' => null,
                    'status' => $status,
                    'names' => [],
                    'remaining' => 0,
                    'source_url' => $this->sourceUrl($item),
                ]);
            }
        }

        return view('livewire.portal.monitoring.monitoring-cards', [
            'cards' => $cards,
            'canViewAll' => $canViewAll,
        ]);
    }

    /**
     * Tautan menuju modul sumber dokumen agar pegawai dapat mengunggah bukti.
     */
    private function sourceUrl(MonitoringItem $item): ?string
    {
        return match ($item->source_module_key) {
            'kinerja' => route('performance.index'),
            'pengumuman' => route('announcement.index'),
            'kepegawaian' => route('employee.directory'),
            default => null,
        };
    }
}
