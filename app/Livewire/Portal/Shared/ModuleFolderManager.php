<?php

namespace App\Livewire\Portal\Shared;

use App\Domain\Employee\Models\Employee;
use App\Domain\Monitoring\Models\MonitoringEntry;
use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Shared\Actions\SaveModuleDocumentAction;
use App\Domain\Shared\Models\ModuleDocument;
use App\Domain\Shared\Models\ModuleFolder;
use App\Domain\Shared\Services\ModuleDocumentBrowser;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class ModuleFolderManager extends Component
{
    use WithFileUploads;
    use WithPagination;

    /** Jumlah dokumen per halaman pada daftar isi folder mode kelola. */
    private const MANAGE_DOCUMENTS_PER_PAGE = 10;

    #[Locked]
    public string $moduleKey;

    #[Locked]
    public ?int $currentFolderId = null;

    public string $search = '';

    // State facet mode Dokumen-first
    public ?int $yearFilter = null;

    public ?int $employeeFilter = null;

    public string $typeFilter = '';

    public ?int $uploaderFilter = null;

    public string $sort = 'newest';

    #[Locked]
    public bool $manageMode = false;

    public array $expandedFolderIds = [];

    // State modal folder
    public bool $showFolderModal = false;

    public ?int $editingFolderId = null;

    public string $folderName = '';

    public ?string $folderDescription = null;

    // State modal upload / tautan dokumen
    public bool $showDocumentModal = false;

    public ?int $editingDocumentId = null;

    public ?int $targetFolderId = null;

    public string $documentTitle = '';

    public ?string $documentDescription = null;

    public ?string $externalUrl = null;

    public $fileUpload = null;

    // Banyak berkas sekaligus untuk mode tambah dokumen.
    public array $fileUploads = [];

    // Penandaan dokumen untuk monitoring kepatuhan (pegawai + periode)
    public ?int $documentEmployeeId = null;

    public ?int $documentPeriodYear = null;

    public ?int $documentPeriodMonth = null;

    // Nilai JP per item numerik saat upload/edit dokumen di folder termonitor.
    public array $documentJpValues = [];

    // State modal rename cepat (hanya judul dokumen)
    public bool $showRenameModal = false;

    public ?int $renamingDocumentId = null;

    public string $renameTitle = '';

    /**
     * Evaluasi ulang izin lihat pada setiap request Livewire setelah mount.
     * Pada boot awal properti belum diisi, sehingga pengecekan mount tetap berlaku.
     */
    public function boot(): void
    {
        if (isset($this->moduleKey)) {
            abort_unless(ModuleFolder::userCanView(auth()->user(), $this->moduleKey), 403, 'Akses ditolak.');
        }
    }

    public function mount(string $moduleKey): void
    {
        abort_unless(ModuleFolder::isValidModule($moduleKey), 404);
        abort_unless(ModuleFolder::userCanView(auth()->user(), $moduleKey), 403, 'Akses ditolak.');

        $this->moduleKey = $moduleKey;
    }

    public function getCanManageProperty(): bool
    {
        return ModuleFolder::userCanManage(auth()->user(), $this->moduleKey);
    }

    public function getModuleLabelProperty(): string
    {
        return ModuleFolder::MODULES[$this->moduleKey]['label'] ?? Str::headline($this->moduleKey);
    }

    public function getCurrentFolderProperty(): ?ModuleFolder
    {
        if (! $this->currentFolderId) {
            return null;
        }

        return ModuleFolder::query()
            ->where('module_key', $this->moduleKey)
            ->find($this->currentFolderId);
    }

    public function getBreadcrumbsProperty(): array
    {
        $trail = [];
        $visited = [];
        $cursor = $this->currentFolder;

        while ($cursor && ! in_array($cursor->id, $visited, true)) {
            $visited[] = $cursor->id;
            array_unshift($trail, $cursor);
            $cursor = $cursor->parent_id
                ? ModuleFolder::where('module_key', $this->moduleKey)->find($cursor->parent_id)
                : null;
        }

        return $trail;
    }

    public function getFoldersProperty(): Collection
    {
        // Daftar folder anak untuk mode kelola; pencarian dokumen tidak ikut memfilter folder.
        return ModuleFolder::query()
            ->where('module_key', $this->moduleKey)
            ->where('parent_id', $this->currentFolderId)
            ->withCount(['children', 'documents'])
            ->orderBy('name')
            ->get();
    }

    /**
     * Dokumen yang berada langsung di folder aktif pada mode Kelola Folder.
     * Mode kelola hanya merender subfolder, sehingga isi folder perlu daftar terpisah
     * agar dokumen yang sudah diunggah tidak tampak hilang.
     */
    public function getFolderDocumentsProperty(): LengthAwarePaginator
    {
        if ($this->currentFolderId === null) {
            return new LengthAwarePaginator([], 0, self::MANAGE_DOCUMENTS_PER_PAGE);
        }

        return ModuleDocument::query()
            ->where('module_folder_id', $this->currentFolderId)
            ->whereHas('folder', fn (Builder $query) => $query->where('module_key', $this->moduleKey))
            ->with(['file', 'employee', 'creator'])
            ->latest('created_at')
            ->latest('id')
            ->paginate(self::MANAGE_DOCUMENTS_PER_PAGE);
    }

    /**
     * Item monitoring numerik aktif yang folder sumbernya mencakup folder tujuan saat ini.
     */
    public function getNumericMonitoringItemsProperty(): Collection
    {
        return $this->numericMonitoringItemsForFolder($this->targetFolderId);
    }

    private function numericMonitoringItemsForFolder(?int $folderId): Collection
    {
        if ($folderId === null) {
            return new Collection;
        }

        return MonitoringItem::query()
            ->active()
            ->where('type', MonitoringItem::TYPE_NUMERIC)
            ->whereNotNull('source_folder_id')
            ->orderBy('sort_order')
            ->get()
            ->filter(fn (MonitoringItem $item) => in_array((int) $folderId, $item->folderIds(), true))
            ->values();
    }

    /**
     * Menentukan apakah folder tujuan saat ini terhubung ke item monitoring.
     * Hasil: 'monthly' bila minimal satu item bulanan mencakup folder ini,
     * 'yearly' bila hanya item tahunan, atau null bila tidak termonitor.
     */
    public function getMonitoringTagModeProperty(): ?string
    {
        if (! $this->targetFolderId) {
            return null;
        }

        $yearly = false;

        foreach (MonitoringItem::query()->active()->whereNotNull('source_folder_id')->get() as $item) {
            if (! in_array((int) $this->targetFolderId, $item->folderIds(), true)) {
                continue;
            }

            if ($item->period_type === MonitoringItem::PERIOD_MONTHLY) {
                return MonitoringItem::PERIOD_MONTHLY;
            }

            $yearly = true;
        }

        return $yearly ? MonitoringItem::PERIOD_YEARLY : null;
    }

    /**
     * Daftar pegawai aktif (tanpa akun sistem) untuk penandaan dokumen.
     */
    public function getEmployeeOptionsProperty(): Collection
    {
        return Employee::query()
            ->where('is_active', true)
            ->where('nip', '!=', '000000000000000000')
            ->orderBy('name')
            ->get(['id', 'name', 'nip']);
    }

    public function getAllModuleFoldersProperty(): Collection
    {
        return ModuleFolder::query()
            ->where('module_key', $this->moduleKey)
            ->orderBy('name')
            ->get();
    }

    /**
     * Reset halaman saat filter, pencarian, atau urutan berubah.
     */
    public function updated($property): void
    {
        if (in_array($property, ['search', 'currentFolderId', 'yearFilter', 'employeeFilter', 'typeFilter', 'uploaderFilter', 'sort'], true)) {
            $this->resetPage();
        }
    }

    /**
     * Hapus seluruh filter dan pencarian dokumen.
     */
    public function clearFilters(): void
    {
        $this->search = '';
        $this->currentFolderId = null;
        $this->yearFilter = null;
        $this->employeeFilter = null;
        $this->typeFilter = '';
        $this->uploaderFilter = null;
        $this->resetPage();
    }

    public function enterFolder(?int $folderId): void
    {
        if ($folderId === null) {
            $this->currentFolderId = null;
            $this->resetPage();

            return;
        }

        $folder = ModuleFolder::query()
            ->where('module_key', $this->moduleKey)
            ->findOrFail($folderId);

        $this->currentFolderId = $folder->id;
        $this->resetPage();
    }

    public function toggleFolder(int $folderId): void
    {
        // Folder di luar modul aktif tidak boleh masuk state expand.
        if (! ModuleFolder::query()->where('module_key', $this->moduleKey)->whereKey($folderId)->exists()) {
            return;
        }

        $index = array_search($folderId, $this->expandedFolderIds, true);
        if ($index === false) {
            $this->expandedFolderIds[] = $folderId;
        } else {
            unset($this->expandedFolderIds[$index]);
        }
        $this->expandedFolderIds = array_values($this->expandedFolderIds);
    }

    public function syncExpandedFolders(array $folderIds): void
    {
        $numeric = [];
        foreach ($folderIds as $folderId) {
            if (! is_int($folderId) && ! (is_string($folderId) && ctype_digit($folderId))) {
                continue;
            }
            $folderId = (int) $folderId;
            if ($folderId > 0) {
                $numeric[] = $folderId;
            }
        }

        if ($numeric === []) {
            $this->expandedFolderIds = [];

            return;
        }

        // Hanya folder pada modul aktif yang boleh disimpan sebagai state expand.
        $this->expandedFolderIds = ModuleFolder::query()
            ->where('module_key', $this->moduleKey)
            ->whereIn('id', array_unique($numeric))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    public function openManageMode(): void
    {
        $this->authorizeManage();
        $this->manageMode = true;
    }

    public function closeManageMode(): void
    {
        $this->manageMode = false;
    }

    public function openCreateFolder(): void
    {
        $this->authorizeManage();
        $this->resetFolderForm();
        $this->showFolderModal = true;
    }

    public function openEditFolder(int $folderId): void
    {
        $this->authorizeManage();

        $folder = ModuleFolder::query()
            ->where('module_key', $this->moduleKey)
            ->findOrFail($folderId);

        $this->resetFolderForm();
        $this->editingFolderId = $folder->id;
        $this->folderName = $folder->name;
        $this->folderDescription = $folder->description;
        $this->showFolderModal = true;
    }

    public function closeFolderModal(): void
    {
        $this->showFolderModal = false;
        $this->resetFolderForm();
        $this->resetValidation();
    }

    public function saveFolder(): void
    {
        $this->authorizeManage();

        $data = $this->validate([
            'folderName' => 'required|string|max:255',
            'folderDescription' => 'nullable|string|max:500',
        ]);

        if ($this->editingFolderId) {
            $folder = ModuleFolder::query()
                ->where('module_key', $this->moduleKey)
                ->findOrFail($this->editingFolderId);

            $folder->update([
                'name' => trim($data['folderName']),
                'description' => $data['folderDescription'] ?: null,
            ]);
        } else {
            ModuleFolder::create([
                'module_key' => $this->moduleKey,
                'parent_id' => $this->currentFolderId,
                'name' => trim($data['folderName']),
                'description' => $data['folderDescription'] ?: null,
                'created_by' => auth()->id(),
            ]);
        }

        $this->closeFolderModal();
        $this->dispatch('toast', message: 'Folder berhasil disimpan.');
    }

    public function deleteFolder(int $folderId): void
    {
        $this->authorizeManage();

        $folder = ModuleFolder::query()
            ->where('module_key', $this->moduleKey)
            ->findOrFail($folderId);

        if ($this->currentFolderId === $folder->id) {
            $this->currentFolderId = $folder->parent_id;
        }

        $folder->deleteWithFiles();
        $this->resetPage();
        $this->dispatch('toast', message: 'Folder beserta isinya berhasil dihapus.');
    }

    public function openUploadDocument(?int $folderId = null): void
    {
        $this->authorizeManage();
        $this->resetDocumentForm();

        $targetFolderId = $folderId ?? $this->currentFolderId;
        if ($targetFolderId !== null) {
            // Folder tujuan wajib milik modul yang sedang dibuka.
            $targetFolderId = ModuleFolder::query()
                ->where('module_key', $this->moduleKey)
                ->findOrFail($targetFolderId)
                ->id;
        }

        $this->targetFolderId = $targetFolderId;
        $this->showDocumentModal = true;
    }

    public function openEditDocument(int $documentId): void
    {
        $this->authorizeManage();

        $document = ModuleDocument::query()
            ->whereHas('folder', fn ($q) => $q->where('module_key', $this->moduleKey))
            ->findOrFail($documentId);

        $this->resetDocumentForm();
        $this->editingDocumentId = $document->id;
        $this->targetFolderId = $document->module_folder_id;
        $this->documentTitle = $document->title;
        $this->documentDescription = $document->description;
        $this->externalUrl = $document->external_url;

        // Tampilkan tag monitoring yang sudah tersimpan agar bisa diperbarui.
        if ($this->monitoringTagMode !== null) {
            $this->documentEmployeeId = $document->employee_id;
            $this->documentPeriodYear = $document->period_year;
            $this->documentPeriodMonth = $document->period_month;

            foreach ($this->numericMonitoringItemsForFolder($document->module_folder_id) as $jpItem) {
                $entry = MonitoringEntry::query()
                    ->where('module_document_id', $document->id)
                    ->where('monitoring_item_id', $jpItem->id)
                    ->first();
                $this->documentJpValues[$jpItem->id] = $entry ? (string) (float) $entry->value : '';
            }
        }

        $this->showDocumentModal = true;
    }

    public function closeDocumentModal(): void
    {
        $this->showDocumentModal = false;
        $this->resetDocumentForm();
        $this->resetValidation();
    }

    public function saveDocument(): void
    {
        $this->authorizeManage();

        $document = $this->editingDocumentId
            ? ModuleDocument::query()
                ->whereHas('folder', fn ($q) => $q->where('module_key', $this->moduleKey))
                ->findOrFail($this->editingDocumentId)
            : null;

        // Mode tag aktif hanya bila folder tujuan terhubung ke item monitoring.
        $tagMode = $this->monitoringTagMode;

        // Kumpulkan berkas: mode edit memakai satu berkas, mode tambah memakai array (fallback properti lama).
        $files = [];
        if ($document) {
            if ($this->fileUpload) {
                $files = [$this->fileUpload];
            }
        } else {
            $files = array_values($this->fileUploads);
            if ($files === [] && $this->fileUpload) {
                $files = [$this->fileUpload];
            }
        }
        $isMulti = count($files) > 1;

        $action = app(SaveModuleDocumentAction::class);

        // Isi otomatis judul dari nama berkas bila dikosongkan untuk satu berkas.
        if (blank($this->documentTitle) && count($files) === 1) {
            $this->documentTitle = $action->autoDocumentTitle($files[0]);
        }

        $fileRules = 'file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,zip|max:25600';

        $this->validate([
            'targetFolderId' => [
                'required',
                Rule::exists('module_folders', 'id')->where('module_key', $this->moduleKey),
            ],
            'documentTitle' => ($isMulti ? 'nullable' : 'required').'|string|max:255',
            'documentDescription' => 'nullable|string|max:1000',
            'externalUrl' => 'nullable|url:http,https|max:500',
            'fileUpload' => 'nullable|'.$fileRules,
            'fileUploads' => ['nullable', 'array', 'max:20'],
            'fileUploads.*' => $fileRules,
            // Folder yang terhubung ke item monitoring wajib ditandai pegawai dan periode.
            'documentEmployeeId' => [
                'nullable',
                'integer',
                Rule::requiredIf($tagMode !== null),
                Rule::exists('employees', 'id')->where('is_active', true),
            ],
            'documentPeriodYear' => [
                'nullable',
                'integer',
                'between:2000,2100',
                Rule::requiredIf($tagMode !== null),
            ],
            'documentPeriodMonth' => [
                'nullable',
                'integer',
                'between:1,12',
                Rule::requiredIf($tagMode === MonitoringItem::PERIOD_MONTHLY),
            ],
        ], [
            'fileUpload.max' => 'Ukuran berkas maksimal 25 MB.',
            'fileUploads.*.max' => 'Ukuran berkas maksimal 25 MB.',
            'fileUpload.mimes' => 'Tipe berkas tidak didukung. Gunakan PDF, Word, Excel, PPT, gambar, atau ZIP.',
            'fileUploads.*.mimes' => 'Tipe berkas tidak didukung. Gunakan PDF, Word, Excel, PPT, gambar, atau ZIP.',
            'fileUploads.max' => 'Maksimal 20 berkas dalam satu kali unggah.',
        ]);

        foreach ($this->numericMonitoringItemsForFolder($this->targetFolderId) as $jpItem) {
            $this->validate([
                "documentJpValues.{$jpItem->id}" => ['required', 'numeric', 'min:0.01', 'max:1000'],
            ], [
                "documentJpValues.{$jpItem->id}.required" => 'Jumlah '.($jpItem->unit_label ?: 'JP').' wajib diisi untuk sertifikat di folder ini.',
            ]);
        }

        $hasExistingFile = $document?->file_id !== null;
        if ($files === [] && blank($this->externalUrl) && ! $hasExistingFile) {
            $this->addError($document ? 'fileUpload' : 'fileUploads', 'Unggah minimal satu berkas atau isi tautan eksternal.');

            return;
        }

        if ($isMulti && filled($this->externalUrl)) {
            $this->addError('externalUrl', 'Tautan eksternal hanya dapat dipakai untuk satu dokumen.');

            return;
        }

        $tags = [];
        if ($tagMode !== null) {
            $tags = [
                'employee_id' => $this->documentEmployeeId,
                'period_year' => $this->documentPeriodYear,
                'period_month' => $tagMode === MonitoringItem::PERIOD_MONTHLY ? $this->documentPeriodMonth : null,
            ];
        }

        $action->execute([
            'module_key' => $this->moduleKey,
            'module_folder_id' => (int) $this->targetFolderId,
            'title' => $this->documentTitle,
            'description' => $this->documentDescription,
            'external_url' => $this->externalUrl,
            'files' => $files,
            'tags' => $tags,
            'jp_values' => $this->documentJpValues,
            'created_by' => auth()->id(),
        ], $this->editingDocumentId);

        // Edit dapat mengeluarkan dokumen dari filter aktif; kembali ke halaman pertama.
        $this->resetPage();
        $this->closeDocumentModal();
        $this->dispatch('toast', message: 'Dokumen berhasil disimpan.');
    }

    public function openRenameDocument(int $documentId): void
    {
        $this->authorizeManage();

        $document = ModuleDocument::query()
            ->whereHas('folder', fn ($q) => $q->where('module_key', $this->moduleKey))
            ->findOrFail($documentId);

        $this->resetValidation();
        $this->renamingDocumentId = $document->id;
        $this->renameTitle = $document->title;
        $this->showRenameModal = true;
    }

    public function closeRenameModal(): void
    {
        $this->showRenameModal = false;
        $this->renamingDocumentId = null;
        $this->renameTitle = '';
        $this->resetValidation();
    }

    public function saveRename(): void
    {
        $this->authorizeManage();

        $this->validate([
            'renameTitle' => 'required|string|max:255',
        ]);

        // Rename hanya mengubah judul tampilan; nama berkas fisik tetap.
        $document = ModuleDocument::query()
            ->whereHas('folder', fn ($q) => $q->where('module_key', $this->moduleKey))
            ->findOrFail($this->renamingDocumentId);

        $document->update(['title' => trim($this->renameTitle)]);
        // Judul entri JP tertaut mengikuti judul dokumen agar konsisten di halaman monitoring.
        MonitoringEntry::query()
            ->where('module_document_id', $document->id)
            ->update(['title' => trim($this->renameTitle)]);

        $this->resetPage();
        $this->closeRenameModal();
        $this->dispatch('toast', message: 'Judul dokumen berhasil diperbarui.');
    }

    public function deleteDocument(int $documentId): void
    {
        $this->authorizeManage();

        $document = ModuleDocument::query()
            ->with('file')
            ->whereHas('folder', fn ($q) => $q->where('module_key', $this->moduleKey))
            ->findOrFail($documentId);

        $file = $document->file;
        $document->delete();

        if ($file) {
            Storage::disk($file->storage_disk)->delete($file->storage_path);
            $file->delete();
        }

        // Setelah data berkurang, kembali ke halaman pertama agar tidak berhenti di halaman kosong.
        $this->resetPage();
        $this->dispatch('toast', message: 'Dokumen berhasil dihapus.');
    }

    public function render(): View
    {
        // Data facet hanya diperlukan pada mode dokumen; mode kelola memakai grid folder saja.
        $browser = $this->manageMode
            ? null
            : app(ModuleDocumentBrowser::class)->browse(
                $this->moduleKey,
                [
                    'search' => $this->search,
                    'folder_id' => $this->currentFolderId,
                    'year' => $this->yearFilter,
                    'employee_id' => $this->employeeFilter,
                    'type' => $this->typeFilter !== '' ? $this->typeFilter : null,
                    'uploader_id' => $this->uploaderFilter,
                    'expanded_folder_ids' => $this->expandedFolderIds,
                ],
                $this->sort,
            );

        return view('livewire.portal.shared.module-folder-manager', [
            'browser' => $browser,
        ]);
    }

    private function authorizeManage(): void
    {
        abort_unless($this->canManage, 403, 'Akses ditolak.');
    }

    private function resetFolderForm(): void
    {
        $this->editingFolderId = null;
        $this->folderName = '';
        $this->folderDescription = null;
    }

    private function resetDocumentForm(): void
    {
        $this->editingDocumentId = null;
        $this->targetFolderId = null;
        $this->documentTitle = '';
        $this->documentDescription = null;
        $this->externalUrl = null;
        $this->fileUpload = null;
        $this->fileUploads = [];
        $this->documentEmployeeId = null;
        $this->documentPeriodYear = null;
        $this->documentPeriodMonth = null;
        $this->documentJpValues = [];
    }
}
