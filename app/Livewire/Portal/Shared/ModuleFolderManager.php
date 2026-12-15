<?php

namespace App\Livewire\Portal\Shared;

use App\Domain\Employee\Models\Employee;
use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Shared\Actions\StoreFile;
use App\Domain\Shared\Models\ModuleDocument;
use App\Domain\Shared\Models\ModuleFolder;
use App\Domain\Shared\Services\ModuleDocumentBrowser;
use App\Domain\Shared\Support\FileSource;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class ModuleFolderManager extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $moduleKey;

    public ?int $currentFolderId = null;

    public string $search = '';

    // State facet mode Dokumen-first
    public ?int $yearFilter = null;

    public ?int $employeeFilter = null;

    public string $typeFilter = '';

    public ?int $uploaderFilter = null;

    public string $sort = 'newest';

    public bool $manageMode = false;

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

    // Penandaan dokumen untuk monitoring kepatuhan (pegawai + periode)
    public ?int $documentEmployeeId = null;

    public ?int $documentPeriodYear = null;

    public ?int $documentPeriodMonth = null;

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
        return ModuleFolder::query()
            ->where('module_key', $this->moduleKey)
            ->when(
                $this->search !== '' && $this->currentFolderId === null,
                fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'),
                fn ($q) => $q->where('parent_id', $this->currentFolderId)
                    ->when($this->search !== '', fn ($sq) => $sq->where('name', 'like', '%'.$this->search.'%'))
            )
            ->withCount(['children', 'documents'])
            ->orderBy('name')
            ->get();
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

    public function getDocumentsProperty(): Collection
    {
        if ($this->currentFolderId === null && $this->search === '') {
            return new Collection;
        }

        // ponytail: ambil seluruh dokumen dalam 1 folder tanpa pagination (batas aman ~200 berkas/folder); ubah ke paginate(25) jika satu folder menampung ratusan arsip.
        return ModuleDocument::query()
            ->with(['file', 'creator', 'folder'])
            ->whereHas('folder', fn ($q) => $q->where('module_key', $this->moduleKey))
            ->when($this->currentFolderId !== null, fn ($q) => $q->where('module_folder_id', $this->currentFolderId))
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(function ($w) use ($term) {
                    $w->where('title', 'like', $term)
                        ->orWhere('description', 'like', $term);
                });
            })
            ->orderByDesc('id')
            ->get();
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
        $this->dispatch('toast', message: 'Folder beserta isinya berhasil dihapus.');
    }

    public function openUploadDocument(?int $folderId = null): void
    {
        $this->authorizeManage();
        $this->resetDocumentForm();

        $defaultFolderId = $folderId ?? $this->currentFolderId ?? $this->allModuleFolders->first()?->id;
        $this->targetFolderId = $defaultFolderId;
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

        // Isi otomatis judul dari nama berkas bila dikosongkan untuk memudahkan pengguna
        if (blank($this->documentTitle) && $this->fileUpload) {
            $this->documentTitle = pathinfo($this->fileUpload->getClientOriginalName(), PATHINFO_FILENAME);
        }

        $this->validate([
            'targetFolderId' => [
                'required',
                Rule::exists('module_folders', 'id')->where('module_key', $this->moduleKey),
            ],
            'documentTitle' => 'required|string|max:255',
            'documentDescription' => 'nullable|string|max:1000',
            'externalUrl' => 'nullable|url:http,https|max:500',
            'fileUpload' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,zip|max:25600',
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
        ]);

        $hasExistingFile = $document?->file_id !== null;
        if (! $this->fileUpload && blank($this->externalUrl) && ! $hasExistingFile) {
            $this->addError('fileUpload', 'Unggah berkas dokumen atau isi tautan eksternal.');

            return;
        }

        $oldFile = $document?->file;
        $newFileModel = null;

        if ($this->fileUpload) {
            $newFileModel = app(StoreFile::class)->handle(
                $this->fileUpload,
                'module-documents/'.$this->moduleKey,
                $this->moduleKey,
                FileSource::labelFor($this->moduleKey, $this->folderLabel((int) $this->targetFolderId)),
                $this->externalUrl ?: null,
            );
        }

        $tags = [];
        if ($tagMode !== null) {
            $tags = [
                'employee_id' => $this->documentEmployeeId,
                'period_year' => $this->documentPeriodYear,
                'period_month' => $tagMode === MonitoringItem::PERIOD_MONTHLY ? $this->documentPeriodMonth : null,
            ];
        }

        if ($document) {
            $document->update([
                'module_folder_id' => $this->targetFolderId,
                'title' => trim($this->documentTitle),
                'description' => $this->documentDescription ?: null,
                'external_url' => $this->externalUrl ?: null,
                'file_id' => $newFileModel ? $newFileModel->id : $document->file_id,
                ...$tags,
            ]);
            $savedDocument = $document;
        } else {
            $savedDocument = ModuleDocument::create([
                'module_folder_id' => $this->targetFolderId,
                'title' => trim($this->documentTitle),
                'description' => $this->documentDescription ?: null,
                'external_url' => $this->externalUrl ?: null,
                'file_id' => $newFileModel?->id,
                'created_by' => auth()->id(),
                ...$tags,
            ]);
        }

        $savedDocument->file?->update(['external_url' => $this->externalUrl ?: null]);

        if ($newFileModel && $oldFile && $oldFile->id !== $newFileModel->id) {
            Storage::disk($oldFile->storage_disk)->delete($oldFile->storage_path);
            $oldFile->delete();
        }

        $this->closeDocumentModal();
        $this->dispatch('toast', message: 'Dokumen berhasil disimpan.');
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

        $this->dispatch('toast', message: 'Dokumen berhasil dihapus.');
    }

    public function render(): View
    {
        $browser = app(ModuleDocumentBrowser::class)->browse(
            $this->moduleKey,
            [
                'search' => $this->search,
                'folder_id' => $this->currentFolderId,
                'year' => $this->yearFilter,
                'employee_id' => $this->employeeFilter,
                'type' => $this->typeFilter !== '' ? $this->typeFilter : null,
                'uploader_id' => $this->uploaderFilter,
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

    private function folderLabel(int $folderId): ?string
    {
        $names = [];
        $cursor = ModuleFolder::query()
            ->where('module_key', $this->moduleKey)
            ->find($folderId);
        $guard = 0;

        while ($cursor && $guard < 20) {
            array_unshift($names, $cursor->name);
            $cursor = $cursor->parent_id
                ? ModuleFolder::query()->where('module_key', $this->moduleKey)->find($cursor->parent_id)
                : null;
            $guard++;
        }

        return $names === [] ? null : implode(' / ', $names);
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
        $this->documentEmployeeId = null;
        $this->documentPeriodYear = null;
        $this->documentPeriodMonth = null;
    }
}
