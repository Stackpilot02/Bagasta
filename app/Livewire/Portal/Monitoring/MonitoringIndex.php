<?php

namespace App\Livewire\Portal\Monitoring;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Shared\Models\ModuleFolder;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;

class MonitoringIndex extends Component
{
    public ?int $itemId = null;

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
            'formIcon' => ['required', 'string', 'max:50'],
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

    public function render(): View
    {
        return view('livewire.portal.monitoring.monitoring-index', [
            'items' => MonitoringItem::query()->active()->orderBy('sort_order')->orderBy('name')->get(),
        ])->layout('components.layouts.portal', ['title' => 'Monitoring']);
    }
}
