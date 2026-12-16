<?php

namespace App\Livewire\Portal\Monitoring;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Employee\Models\Team;
use App\Domain\Monitoring\Actions\ApproveMonitoringSubmissionAction;
use App\Domain\Monitoring\Actions\RejectMonitoringSubmissionAction;
use App\Domain\Monitoring\Models\MonitoringEntry;
use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Monitoring\Models\MonitoringOverride;
use App\Domain\Monitoring\Models\MonitoringSubmission;
use App\Domain\Monitoring\Services\MonitoringProgressService;
use App\Domain\Shared\Models\ModuleFolder;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;

class MonitoringIndex extends Component
{
    public ?int $itemId = null;

    // 'summary' = dashboard singkat (default saat Lihat semua), 'detail' = tabel pegawai lengkap.
    public string $viewMode = 'summary';

    public int $year;

    public int $month;

    public ?int $teamId = null;

    public string $search = '';

    // Form kelola item monitoring
    public bool $showItemModal = false;

    public ?int $editingItemId = null;

    public string $formName = '';

    public string $formType = MonitoringItem::TYPE_DOCUMENT;

    public string $formPeriodType = MonitoringItem::PERIOD_MONTHLY;

    public ?string $formTargetValue = '1';

    public ?string $formUnitLabel = null;

    public ?int $formSourceFolderId = null;

    public string $formIcon = 'o-clipboard-document-check';

    public string $formAccent = 'bps-blue';

    public ?string $formDescription = null;

    public int $formSortOrder = 0;

    public bool $formIsActive = true;

    // Koreksi status manual (item dokumen)
    public bool $showCorrectionModal = false;

    public ?int $correctionEmployeeId = null;

    public string $correctionStatus = 'done';

    public ?string $correctionNote = null;

    // Entri manual JP (item angka)
    public bool $showEntryModal = false;

    public ?int $entryEmployeeId = null;

    public string $entryTitle = '';

    public ?string $entryValue = null;

    public ?string $entryNote = null;

    // Verifikasi usulan JP (item angka)
    public array $verificationValues = [];

    public bool $showRejectModal = false;

    public ?int $rejectSubmissionId = null;

    public string $rejectNote = '';

    public function mount(?int $itemId = null, ?int $year = null, ?int $month = null): void
    {
        abort_unless(auth()->user()->can('monitoring.view'), 403);

        $now = now()->timezone('Asia/Jakarta');
        $this->year = $year ?? (int) $now->format('Y');
        $this->month = $month ?? (int) $now->format('n');

        // Mendukung tautan dari kartu Dashboard: /monitoring?item=slug-item.
        $requestedSlug = (string) request()->query('item', '');
        $requested = $requestedSlug !== ''
            ? MonitoringItem::query()->where('slug', $requestedSlug)->first()
            : null;

        $this->itemId = $itemId
            ?? $requested?->id
            ?? MonitoringItem::query()->active()->orderBy('sort_order')->value('id');
    }

    /**
     * Membatasi aksi pengelolaan item hanya untuk pemegang izin monitoring.manage.
     */
    private function authorizeManage(): void
    {
        abort_unless(auth()->user()->can('monitoring.manage'), 403);
    }

    public function getCanManageProperty(): bool
    {
        return auth()->user()?->can('monitoring.manage') ?? false;
    }

    public function getAllItemsProperty(): Collection
    {
        return MonitoringItem::query()->orderBy('sort_order')->orderBy('name')->get();
    }

    /**
     * Semua folder sumber yang dapat dipilih, dikelompokkan berdasarkan modul.
     */
    public function getAllFoldersProperty(): Collection
    {
        return ModuleFolder::query()->orderBy('module_key')->orderBy('name')->get();
    }

    public function openCreateItem(): void
    {
        $this->authorizeManage();

        $this->resetItemForm();
        $this->showItemModal = true;
    }

    public function openEditItem(int $id): void
    {
        $this->authorizeManage();

        $item = MonitoringItem::findOrFail($id);

        $this->resetItemForm();
        $this->editingItemId = $item->id;
        $this->formName = $item->name;
        $this->formType = $item->type;
        $this->formPeriodType = $item->period_type;
        $this->formTargetValue = (string) $item->target_value;
        $this->formUnitLabel = $item->unit_label;
        $this->formSourceFolderId = $item->source_folder_id;
        $this->formIcon = $item->icon;
        $this->formAccent = $item->accent;
        $this->formDescription = $item->description;
        $this->formSortOrder = (int) $item->sort_order;
        $this->formIsActive = (bool) $item->is_active;
        $this->showItemModal = true;
    }

    public function closeItemModal(): void
    {
        $this->showItemModal = false;
        $this->resetItemForm();
        $this->resetValidation();
    }

    private function resetItemForm(): void
    {
        $this->editingItemId = null;
        $this->formName = '';
        $this->formType = MonitoringItem::TYPE_DOCUMENT;
        $this->formPeriodType = MonitoringItem::PERIOD_MONTHLY;
        $this->formTargetValue = '1';
        $this->formUnitLabel = null;
        $this->formSourceFolderId = null;
        $this->formIcon = 'o-clipboard-document-check';
        $this->formAccent = 'bps-blue';
        $this->formDescription = null;
        $this->formSortOrder = 0;
        $this->formIsActive = true;
    }

    public function saveItem(): void
    {
        $this->authorizeManage();

        $data = $this->validate([
            'formName' => ['required', 'string', 'max:150'],
            'formType' => ['required', Rule::in(MonitoringItem::TYPES)],
            'formPeriodType' => ['required', Rule::in(MonitoringItem::PERIODS)],
            'formTargetValue' => ['required', 'numeric', 'min:0.01', 'max:1000'],
            'formUnitLabel' => ['nullable', 'string', 'max:30'],
            'formSourceFolderId' => [
                'nullable',
                'integer',
                'exists:module_folders,id',
                Rule::requiredIf($this->formType === MonitoringItem::TYPE_DOCUMENT),
            ],
            'formIcon' => ['required', 'string', 'max:50', 'regex:/^o-[a-z0-9-]+$/'],
            'formAccent' => ['required', Rule::in(MonitoringItem::ACCENTS)],
            'formDescription' => ['nullable', 'string', 'max:500'],
            'formSortOrder' => ['integer', 'min:0', 'max:9999'],
            'formIsActive' => ['boolean'],
        ]);

        $folder = $data['formSourceFolderId'] ? ModuleFolder::find($data['formSourceFolderId']) : null;

        $payload = [
            'name' => $data['formName'],
            'type' => $data['formType'],
            'period_type' => $data['formPeriodType'],
            'target_value' => $data['formTargetValue'],
            'unit_label' => $data['formUnitLabel'] ?: null,
            'source_folder_id' => $folder?->id,
            'source_module_key' => $folder?->module_key,
            'icon' => $data['formIcon'],
            'accent' => $data['formAccent'],
            'description' => $data['formDescription'] ?: null,
            'sort_order' => $data['formSortOrder'],
            'is_active' => $data['formIsActive'],
        ];

        $audit = app(AuditLogger::class);

        if ($this->editingItemId) {
            $item = MonitoringItem::findOrFail($this->editingItemId);
            // Slug dipertahankan agar tautan ?item=slug yang sudah dibagikan tidak rusak.
            $item->update($payload);
            $audit->record('monitoring.item.updated', $item);
        } else {
            // Urutan otomatis di akhir daftar bila pengguna tidak mengisinya.
            if ((int) $data['formSortOrder'] === 0) {
                $payload['sort_order'] = ((int) MonitoringItem::max('sort_order')) + 10;
            }

            $payload['slug'] = $this->uniqueSlug($data['formName']);
            $payload['created_by'] = auth()->id();
            $item = MonitoringItem::create($payload);
            $this->itemId ??= $item->id;
            $audit->record('monitoring.item.created', $item);
        }

        $this->showItemModal = false;
        $this->resetItemForm();
        $this->resetValidation();
        $this->dispatch('toast', message: 'Item monitoring berhasil disimpan.');
    }

    /**
     * Membuat slug unik; dipakai hanya saat membuat item baru.
     */
    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'item-monitoring';
        $slug = $base;
        $suffix = 2;

        while (MonitoringItem::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    public function toggleItem(int $id): void
    {
        $this->authorizeManage();

        $item = MonitoringItem::findOrFail($id);
        $item->update(['is_active' => ! $item->is_active]);

        app(AuditLogger::class)->record('monitoring.item.toggled', $item);
        $this->dispatch('toast', message: $item->is_active ? 'Item diaktifkan.' : 'Item dinonaktifkan.');
    }

    public function deleteItem(int $id): void
    {
        $this->authorizeManage();

        $item = MonitoringItem::findOrFail($id);
        $item->delete();

        if ($this->itemId === $id) {
            $this->itemId = MonitoringItem::query()->active()->orderBy('sort_order')->value('id');
        }

        app(AuditLogger::class)->record('monitoring.item.deleted', $item);
        $this->dispatch('toast', message: 'Item monitoring berhasil dihapus.');
    }

    /**
     * Item terpilih; jatuh ke item aktif pertama bila tautan tidak valid/nonaktif.
     */
    public function getSelectedItemProperty(): ?MonitoringItem
    {
        $item = $this->itemId ? MonitoringItem::find($this->itemId) : null;

        if (! $item || ! $item->is_active) {
            $item = MonitoringItem::query()->active()->orderBy('sort_order')->first();
        }

        return $item;
    }

    /**
     * Bulan efektif untuk query: item tahunan selalu null.
     */
    private function monthForItem(): ?int
    {
        $item = $this->selectedItem;

        if (! $item || $item->period_type !== MonitoringItem::PERIOD_MONTHLY) {
            return null;
        }

        return $this->month;
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function getRowsProperty()
    {
        $item = $this->selectedItem;

        if (! $item) {
            return collect();
        }

        return app(MonitoringProgressService::class)
            ->rows($item, $this->year, $this->monthForItem(), $this->teamId, $this->search);
    }

    public function showSummary(): void
    {
        $this->viewMode = 'summary';
    }

    public function showDetail(): void
    {
        $this->viewMode = 'detail';
    }

    /**
     * @return array{total: int, done: int, percentage: float}
     */
    public function getSummaryProperty(): array
    {
        $item = $this->selectedItem;

        if (! $item) {
            return ['total' => 0, 'done' => 0, 'percentage' => 0.0];
        }

        return app(MonitoringProgressService::class)
            ->summary($item, $this->year, $this->monthForItem(), $this->teamId, $this->search);
    }

    /**
     * Data dashboard ringkasan per item: KPI dan ranking pegawai (tanpa filter tim/cari).
     *
     * @return array{summary: array{total: int, done: int, percentage: float}, remaining: int, total_value: float, average_value: float, pending_count: int, pending_value: float, top: Collection, bottom: Collection}
     */
    public function getDashboardDataProperty(): array
    {
        $item = $this->selectedItem;

        if (! $item) {
            return [
                'summary' => ['total' => 0, 'done' => 0, 'percentage' => 0.0],
                'remaining' => 0,
                'total_value' => 0.0,
                'average_value' => 0.0,
                'pending_count' => 0,
                'pending_value' => 0.0,
                'top' => collect(),
                'bottom' => collect(),
            ];
        }

        $service = app(MonitoringProgressService::class);
        $month = $this->monthForItem();
        $rows = $service->rows($item, $this->year, $month);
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
                ->where('period_year', $this->year)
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

    /**
     * Ringkasan header mengikuti tab: Detail memakai filter aktif, Ringkasan memakai seluruh pegawai.
     *
     * @return array{total: int, done: int, percentage: float}
     */
    public function getDisplaySummaryProperty(): array
    {
        return $this->viewMode === 'detail'
            ? $this->summary
            : $this->dashboardData['summary'];
    }

    /**
     * Label periode terpilih, mis. "November 2026" atau "2026".
     */
    public function getPeriodLabelProperty(): string
    {
        $item = $this->selectedItem;

        if (! $item) {
            return (string) $this->year;
        }

        return $item->periodLabel($this->year, $this->monthForItem());
    }

    public function getTeamsProperty(): Collection
    {
        return Team::query()->where('is_active', true)->orderBy('name')->get();
    }

    /**
     * Dokumen bukti per pegawai untuk item dokumen.
     */
    public function getDocumentMapProperty(): Collection
    {
        $item = $this->selectedItem;

        if (! $item || ! $item->isDocument()) {
            return collect();
        }

        return app(MonitoringProgressService::class)
            ->documentsByEmployee($item, $this->year, $this->monthForItem());
    }

    public function openCorrection(int $employeeId): void
    {
        $this->authorizeManage();

        $row = $this->rows->first(fn ($row) => $row['employee']->id === $employeeId);
        abort_unless($row !== null, 404);

        $override = $row['override'];

        $this->resetValidation();
        $this->correctionEmployeeId = $employeeId;
        $this->correctionStatus = $override?->status ?? ($row['done'] ? 'done' : 'pending');
        $this->correctionNote = $override?->note;
        $this->showCorrectionModal = true;
    }

    public function closeCorrection(): void
    {
        $this->showCorrectionModal = false;
        $this->correctionEmployeeId = null;
        $this->correctionNote = null;
        $this->resetValidation();
    }

    public function saveCorrection(): void
    {
        $this->authorizeManage();

        $item = $this->selectedItem;
        abort_unless($item !== null && $item->isDocument() && $this->correctionEmployeeId !== null, 403);

        $data = $this->validate([
            'correctionEmployeeId' => ['required', 'integer', Rule::exists('employees', 'id')->where('is_active', true)],
            'correctionStatus' => ['required', Rule::in(['done', 'pending'])],
            'correctionNote' => ['nullable', 'string', 'max:500'],
        ]);

        $override = MonitoringOverride::updateOrCreate(
            [
                'monitoring_item_id' => $item->id,
                'employee_id' => $this->correctionEmployeeId,
                'period_year' => $this->year,
                'period_month' => $this->monthForItem(),
            ],
            [
                'status' => $data['correctionStatus'],
                'note' => $data['correctionNote'] ?: null,
                'updated_by' => auth()->id(),
            ]
        );

        app(AuditLogger::class)->record('monitoring.correction.saved', $override);
        $this->closeCorrection();
        $this->dispatch('toast', message: 'Koreksi status berhasil disimpan.');
    }

    public function clearCorrection(int $employeeId): void
    {
        $this->authorizeManage();

        $item = $this->selectedItem;
        abort_unless($item !== null && $item->isDocument(), 403);

        $override = MonitoringOverride::query()
            ->where('monitoring_item_id', $item->id)
            ->where('employee_id', $employeeId)
            ->where('period_year', $this->year)
            ->when($this->monthForItem() !== null,
                fn ($q) => $q->where('period_month', $this->monthForItem()),
                fn ($q) => $q->whereNull('period_month'))
            ->first();

        if ($override) {
            $override->delete();
            app(AuditLogger::class)->record('monitoring.correction.cleared', $override);
        }
        $this->closeCorrection();
        $this->dispatch('toast', message: 'Koreksi dihapus; status kembali ke perhitungan otomatis.');
    }

    public function openEntry(int $employeeId): void
    {
        $this->authorizeManage();

        $item = $this->selectedItem;
        abort_unless($item !== null && $item->isNumeric(), 403);

        $this->resetValidation();
        $this->entryEmployeeId = $employeeId;
        $this->entryTitle = '';
        $this->entryValue = null;
        $this->entryNote = null;
        $this->showEntryModal = true;
    }

    public function closeEntry(): void
    {
        $this->showEntryModal = false;
        $this->entryEmployeeId = null;
        $this->resetValidation();
    }

    public function saveEntry(): void
    {
        $this->authorizeManage();

        $item = $this->selectedItem;
        abort_unless($item !== null && $item->isNumeric() && $this->entryEmployeeId !== null, 403);

        $data = $this->validate([
            'entryEmployeeId' => ['required', 'integer', Rule::exists('employees', 'id')->where('is_active', true)],
            'entryTitle' => ['required', 'string', 'max:255'],
            'entryValue' => ['required', 'numeric', 'min:0.01', 'max:1000'],
            'entryNote' => ['nullable', 'string', 'max:500'],
        ]);

        $entry = MonitoringEntry::create([
            'monitoring_item_id' => $item->id,
            'employee_id' => $this->entryEmployeeId,
            'period_year' => $this->year,
            'period_month' => $this->monthForItem(),
            'title' => $data['entryTitle'],
            'value' => $data['entryValue'],
            'source' => 'manual',
            'note' => $data['entryNote'] ?: null,
            'recorded_by' => auth()->id(),
        ]);

        app(AuditLogger::class)->record('monitoring.entry.created', $entry);
        $this->closeEntry();
        $this->dispatch('toast', message: 'Entri berhasil ditambahkan.');
    }

    public function deleteEntry(int $entryId): void
    {
        $this->authorizeManage();

        $item = $this->selectedItem;
        abort_unless($item !== null && $item->isNumeric(), 403);

        // Hanya entri manual pada periode terpilih yang boleh dihapus; entri hasil
        // verifikasi usulan dikelola lewat alur usulan agar statusnya tetap konsisten.
        $entry = MonitoringEntry::query()
            ->where('monitoring_item_id', $item->id)
            ->where('source', 'manual')
            ->where('period_year', $this->year)
            ->when($this->monthForItem() !== null,
                fn ($q) => $q->where('period_month', $this->monthForItem()),
                fn ($q) => $q->whereNull('period_month'))
            ->findOrFail($entryId);

        $entry->delete();

        app(AuditLogger::class)->record('monitoring.entry.deleted', $entry);
        $this->dispatch('toast', message: 'Entri berhasil dihapus.');
    }

    /**
     * Usulan JP yang menunggu verifikasi pada item/periode terpilih.
     */
    public function getPendingSubmissionsProperty()
    {
        $item = $this->selectedItem;

        if (! $item || ! $item->isNumeric()) {
            return new \Illuminate\Database\Eloquent\Collection;
        }

        return app(MonitoringProgressService::class)
            ->pendingSubmissions($item, $this->year, $this->monthForItem());
    }

    public function approveSubmission(int $id): void
    {
        $this->authorizeManage();

        $submission = $this->pendingSubmissions->firstWhere('id', $id);
        abort_unless($submission !== null, 404);

        // Nilai verifikasi boleh disesuaikan pengelola sebelum entri dibuat.
        $this->validate([
            "verificationValues.{$id}" => ['required', 'numeric', 'min:0.01', 'max:1000'],
        ]);

        app(ApproveMonitoringSubmissionAction::class)->execute(
            $submission,
            (float) $this->verificationValues[$id],
            auth()->id(),
        );

        unset($this->verificationValues[$id]);
        $this->dispatch('toast', message: 'Usulan JP disetujui dan total JP diperbarui.');
    }

    public function openReject(int $id): void
    {
        $this->authorizeManage();

        abort_unless($this->pendingSubmissions->firstWhere('id', $id) !== null, 404);

        $this->resetValidation();
        $this->rejectSubmissionId = $id;
        $this->rejectNote = '';
        $this->showRejectModal = true;
    }

    public function closeReject(): void
    {
        $this->showRejectModal = false;
        $this->rejectSubmissionId = null;
        $this->rejectNote = '';
        $this->resetValidation();
    }

    public function rejectSubmission(): void
    {
        $this->authorizeManage();

        $submission = $this->rejectSubmissionId
            ? $this->pendingSubmissions->firstWhere('id', $this->rejectSubmissionId)
            : null;
        abort_unless($submission !== null, 404);

        $this->validate([
            'rejectNote' => ['required', 'string', 'max:500'],
        ]);

        app(RejectMonitoringSubmissionAction::class)->execute(
            $submission,
            $this->rejectNote,
            auth()->id(),
        );

        unset($this->verificationValues[$submission->id]);
        $this->closeReject();
        $this->dispatch('toast', message: 'Usulan JP ditolak.');
    }

    public function render(): View
    {
        // Isi awal kolom verifikasi hanya diperlukan di tab Detail.
        if ($this->viewMode === 'detail') {
            foreach ($this->pendingSubmissions as $submission) {
                $this->verificationValues[$submission->id] ??= (string) $submission->value;
            }
        }

        return view('livewire.portal.monitoring.monitoring-index', [
            'items' => MonitoringItem::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
        ])->layout('components.layouts.portal', ['title' => 'Monitoring']);
    }
}
