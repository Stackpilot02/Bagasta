<?php

namespace App\Domain\Monitoring\Services;

use App\Domain\Employee\Models\Employee;
use App\Domain\Monitoring\Models\MonitoringEntry;
use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Monitoring\Models\MonitoringOverride;
use App\Domain\Monitoring\Models\MonitoringSubmission;
use App\Domain\Shared\Models\ModuleDocument;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Menghitung status kepatuhan pegawai untuk satu item monitoring pada satu periode.
 * Item dokumen dihitung dari dokumen folder yang bertag pegawai + periode,
 * item angka dihitung dari akumulasi entri (usulan pending tidak dihitung).
 */
class MonitoringProgressService
{
    /**
     * Daftar baris status per pegawai aktif (kecuali akun sistem).
     *
     * @return Collection<int, array{employee: Employee, done: bool, value: float, documents: int, pending_value: float, override: ?MonitoringOverride}>
     */
    public function rows(MonitoringItem $item, int $year, ?int $month, ?int $teamId = null, string $search = ''): Collection
    {
        $month = $this->normalizeMonth($item, $month);
        $employees = $this->employees($teamId, $search);
        $target = (float) $item->target_value;

        $documents = $item->isDocument()
            ? $this->documentsByEmployee($item, $year, $month)
            : collect();
        $overrides = $item->isDocument()
            ? $this->overridesByEmployee($item, $year, $month)
            : [];
        $entryTotals = $item->isNumeric()
            ? $this->entryTotals($item, $year, $month)
            : collect();
        $pendingTotals = $item->isNumeric()
            ? $this->pendingTotals($item, $year, $month)
            : collect();

        return $employees->map(function (Employee $employee) use ($item, $documents, $overrides, $entryTotals, $pendingTotals, $target): array {
            $documentCount = $documents->get($employee->id)?->count() ?? 0;
            $value = $item->isNumeric()
                ? (float) ($entryTotals[$employee->id] ?? 0)
                : (float) $documentCount;
            $override = $overrides[$employee->id] ?? null;
            $done = $override !== null
                ? $override->status === 'done'
                : $value >= $target;

            return [
                'employee' => $employee,
                'done' => $done,
                'value' => $value,
                'documents' => $documentCount,
                'pending_value' => (float) ($pendingTotals[$employee->id] ?? 0),
                'override' => $override,
            ];
        })->values();
    }

    /**
     * Ringkasan agregat untuk kartu Dashboard dan header halaman detail.
     *
     * @return array{total: int, done: int, percentage: float}
     */
    public function summary(MonitoringItem $item, int $year, ?int $month, ?int $teamId = null, string $search = ''): array
    {
        $rows = $this->rows($item, $year, $month, $teamId, $search);
        $total = $rows->count();
        $done = $rows->where('done', true)->count();

        return [
            'total' => $total,
            'done' => $done,
            'percentage' => $total > 0 ? round($done / $total * 100, 1) : 0.0,
        ];
    }

    /**
     * Status satu pegawai; dipakai kartu pribadi dan validasi.
     *
     * @return array{done: bool, value: float, documents: int, pending_value: float, override: ?MonitoringOverride}
     */
    public function statusFor(MonitoringItem $item, int $employeeId, int $year, ?int $month): array
    {
        $month = $this->normalizeMonth($item, $month);
        $target = (float) $item->target_value;
        $override = $item->isDocument()
            ? ($this->overridesByEmployee($item, $year, $month)[$employeeId] ?? null)
            : null;

        if ($item->isNumeric()) {
            $value = (float) ($this->entryTotals($item, $year, $month)[$employeeId] ?? 0);
            $pending = (float) ($this->pendingTotals($item, $year, $month)[$employeeId] ?? 0);
            $documents = 0;
        } else {
            $documents = $this->documentsByEmployee($item, $year, $month)->get($employeeId)?->count() ?? 0;
            $value = (float) $documents;
            $pending = 0.0;
        }

        $done = $override !== null
            ? $override->status === 'done'
            : $value >= $target;

        return [
            'done' => $done,
            'value' => $value,
            'documents' => $documents,
            'pending_value' => $pending,
            'override' => $override,
        ];
    }

    /**
     * Dokumen folder sumber (termasuk subfolder) yang sudah bertag pegawai + periode,
     * dikelompokkan berdasarkan employee_id.
     *
     * @return Collection<int, EloquentCollection<int, ModuleDocument>>
     */
    public function documentsByEmployee(MonitoringItem $item, int $year, ?int $month): Collection
    {
        $month = $this->normalizeMonth($item, $month);
        $folderIds = $item->folderIds();

        if ($folderIds === []) {
            return collect();
        }

        return ModuleDocument::query()
            ->with('file')
            ->whereIn('module_folder_id', $folderIds)
            ->whereNotNull('employee_id')
            ->where('period_year', $year)
            ->when($month !== null, fn ($q) => $q->where('period_month', $month), fn ($q) => $q->whereNull('period_month'))
            ->orderBy('id')
            ->get()
            ->groupBy('employee_id');
    }

    /**
     * Usulan JP yang masih menunggu verifikasi pada periode item.
     *
     * @return EloquentCollection<int, MonitoringSubmission>
     */
    public function pendingSubmissions(MonitoringItem $item, int $year, ?int $month): EloquentCollection
    {
        $month = $this->normalizeMonth($item, $month);

        return MonitoringSubmission::query()
            ->with(['employee', 'file'])
            ->where('monitoring_item_id', $item->id)
            ->pending()
            ->where('period_year', $year)
            ->when($month !== null, fn ($q) => $q->where('period_month', $month), fn ($q) => $q->whereNull('period_month'))
            ->orderBy('created_at')
            ->get();
    }

    /**
     * Daftar pegawai peserta monitoring: aktif, ber-NIP, bukan akun sistem.
     */
    private function employees(?int $teamId, string $search): EloquentCollection
    {
        return Employee::query()
            ->with('team')
            ->where('is_active', true)
            ->where('nip', '!=', '000000000000000000')
            ->when($teamId, fn ($q) => $q->where('team_id', $teamId))
            ->when($search !== '', fn ($q) => $q->where(
                fn ($w) => $w->where('name', 'like', '%'.$search.'%')->orWhere('nip', 'like', '%'.$search.'%')
            ))
            ->orderBy('name')
            ->get();
    }

    /**
     * Bulan efektif: item tahunan selalu null, item bulanan memakai bulan berjalan bila kosong.
     */
    private function normalizeMonth(MonitoringItem $item, ?int $month): ?int
    {
        if ($item->period_type !== MonitoringItem::PERIOD_MONTHLY) {
            return null;
        }

        return $month ?? (int) now()->timezone('Asia/Jakarta')->format('n');
    }

    /**
     * @return array<int, MonitoringOverride>
     */
    private function overridesByEmployee(MonitoringItem $item, int $year, ?int $month): array
    {
        return MonitoringOverride::query()
            ->where('monitoring_item_id', $item->id)
            ->where('period_year', $year)
            ->when($month !== null, fn ($q) => $q->where('period_month', $month), fn ($q) => $q->whereNull('period_month'))
            ->get()
            ->keyBy('employee_id')
            ->all();
    }

    /**
     * @return Collection<int, float>
     */
    private function entryTotals(MonitoringItem $item, int $year, ?int $month): Collection
    {
        return MonitoringEntry::query()
            ->where('monitoring_item_id', $item->id)
            ->where('period_year', $year)
            ->when($month !== null, fn ($q) => $q->where('period_month', $month), fn ($q) => $q->whereNull('period_month'))
            ->selectRaw('employee_id, SUM(value) as total')
            ->groupBy('employee_id')
            ->pluck('total', 'employee_id')
            ->map(fn ($total) => (float) $total);
    }

    /**
     * @return Collection<int, float>
     */
    private function pendingTotals(MonitoringItem $item, int $year, ?int $month): Collection
    {
        return MonitoringSubmission::query()
            ->where('monitoring_item_id', $item->id)
            ->pending()
            ->where('period_year', $year)
            ->when($month !== null, fn ($q) => $q->where('period_month', $month), fn ($q) => $q->whereNull('period_month'))
            ->selectRaw('employee_id, SUM(value) as total')
            ->groupBy('employee_id')
            ->pluck('total', 'employee_id')
            ->map(fn ($total) => (float) $total);
    }
}
