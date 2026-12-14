<?php

namespace App\Livewire\Portal\Monitoring;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Monitoring\Actions\CreateMonitoringSubmissionAction;
use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Monitoring\Models\MonitoringSubmission;
use App\Domain\Monitoring\Services\MonitoringProgressService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Kartu ringkasan monitoring di Dashboard.
 * Pemegang izin monitoring.view melihat agregat seluruh pegawai;
 * pengguna lain hanya melihat status pribadi (bila akun terkait pegawai).
 */
class MonitoringCards extends Component
{
    use WithFileUploads;

    // Modal pengajuan JP (khusus pegawai pada kartu pribadi)
    public ?int $jpItemId = null;

    public bool $showJpModal = false;

    public string $jpTitle = '';

    public ?string $jpActivityDate = null;

    public ?string $jpValue = null;

    public $jpFile = null;

    public function getJpItemProperty(): ?MonitoringItem
    {
        return $this->jpItemId ? MonitoringItem::find($this->jpItemId) : null;
    }

    /**
     * Usulan terakhir milik pegawai pada item yang sedang diajukan.
     */
    public function getMySubmissionsProperty(): Collection
    {
        $employeeId = auth()->user()?->employee_id;

        if (! $this->jpItemId || ! $employeeId) {
            return collect();
        }

        return MonitoringSubmission::query()
            ->where('monitoring_item_id', $this->jpItemId)
            ->where('employee_id', $employeeId)
            ->latest('id')
            ->limit(5)
            ->get();
    }

    /**
     * Label periode modal pengajuan, mengikuti tipe periode item.
     */
    public function getJpPeriodLabelProperty(): string
    {
        $item = $this->jpItem;

        if (! $item) {
            return '';
        }

        $now = now()->timezone('Asia/Jakarta');

        return $item->periodLabel(
            (int) $now->format('Y'),
            $item->period_type === MonitoringItem::PERIOD_MONTHLY ? (int) $now->format('n') : null,
        );
    }

    public function openJpModal(int $itemId): void
    {
        $item = MonitoringItem::find($itemId);

        abort_unless($item !== null && $item->is_active && $item->isNumeric(), 404);
        abort_unless(auth()->user()?->employee_id !== null, 403, 'Akun Anda belum terhubung ke data pegawai.');

        $this->resetValidation();
        $this->jpItemId = $item->id;
        $this->jpTitle = '';
        $this->jpActivityDate = null;
        $this->jpValue = null;
        $this->jpFile = null;
        $this->showJpModal = true;
    }

    public function closeJpModal(): void
    {
        $this->showJpModal = false;
        $this->jpItemId = null;
        $this->resetValidation();
    }

    public function submitJp(): void
    {
        $user = auth()->user();
        abort_unless($user?->employee_id !== null, 403);

        $data = $this->validate([
            'jpTitle' => ['required', 'string', 'max:255'],
            'jpActivityDate' => ['nullable', 'date'],
            'jpValue' => ['required', 'numeric', 'min:0.01', 'max:1000'],
            'jpFile' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $item = $this->jpItem;
        abort_unless($item !== null, 404);

        app(CreateMonitoringSubmissionAction::class)->execute(
            $item,
            (int) $user->employee_id,
            $data['jpTitle'],
            $data['jpActivityDate'] ?: null,
            (float) $data['jpValue'],
            $this->jpFile,
        );

        $this->jpTitle = '';
        $this->jpActivityDate = null;
        $this->jpValue = null;
        $this->jpFile = null;
        $this->showJpModal = false;

        $this->dispatch('toast', message: 'Usulan JP berhasil dikirim dan menunggu verifikasi.');
    }

    public function cancelSubmission(int $submissionId): void
    {
        $employeeId = auth()->user()?->employee_id;
        abort_unless($employeeId !== null, 403);

        $submission = MonitoringSubmission::query()
            ->with('file')
            ->where('employee_id', $employeeId)
            ->where('status', MonitoringSubmission::STATUS_PENDING)
            ->findOrFail($submissionId);

        $file = $submission->file;
        $submission->delete();

        if ($file) {
            Storage::disk($file->storage_disk)->delete($file->storage_path);
            $file->delete();
        }

        app(AuditLogger::class)->record('monitoring.submission.cancelled', $submission);
        $this->dispatch('toast', message: 'Usulan JP dibatalkan.');
    }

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
            'canSubmitJp' => ! $canViewAll && $employee !== null,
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
