<?php

namespace App\Livewire\Portal\Archive;

use App\Domain\Archive\Models\Archive;
use App\Domain\Archive\Models\ArchiveCategory;
use App\Domain\Shared\Models\File;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class ArchiveIndex extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $search = '';

    public ?int $categoryId = null;

    public bool $showForm = false;

    // Form fields
    public ?int $formCategoryId = null;

    public string $title = '';

    public ?string $documentNumber = null;

    public ?string $documentDate = null;

    public ?string $description = null;

    public $fileUpload;

    protected $queryString = ['search', 'categoryId'];

    public function mount(): void
    {
        Gate::allowIf(auth()->user()->hasAnyPermission(['arsip.view', 'arsip.upload', 'arsip.manage']));
    }

    public function getCategoriesProperty()
    {
        return ArchiveCategory::query()->orderBy('name')->get();
    }

    public function getArchivesProperty()
    {
        return Archive::query()
            ->with(['category', 'file', 'creator'])
            ->when($this->categoryId, fn ($q) => $q->where('archive_category_id', $this->categoryId))
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(function ($w) use ($term) {
                    $w->where('title', 'like', $term)
                        ->orWhere('document_number', 'like', $term)
                        ->orWhere('description', 'like', $term);
                });
            })
            ->orderByDesc('id')
            ->paginate(15);
    }

    public function openCreate(): void
    {
        $this->authorizeUpload();
        $this->resetForm();
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    public function save(): void
    {
        $this->authorizeUpload();

        $this->validate([
            'formCategoryId' => 'required|exists:archive_categories,id',
            'title' => 'required|string|max:255',
            'documentNumber' => 'nullable|string|max:150',
            'documentDate' => 'nullable|date',
            'description' => 'nullable|string',
            'fileUpload' => 'required|file|max:20480',
        ]);

        $storagePath = $this->fileUpload->store('archives', 'local');

        $fileModel = File::create([
            'uuid' => (string) Str::uuid(),
            'original_name' => $this->fileUpload->getClientOriginalName(),
            'storage_disk' => 'local',
            'storage_path' => $storagePath,
            'mime_type' => $this->fileUpload->getMimeType() ?? 'application/octet-stream',
            'extension' => strtolower($this->fileUpload->getClientOriginalExtension()),
            'size_bytes' => $this->fileUpload->getSize() ?? 0,
            'uploaded_by' => auth()->id(),
        ]);

        Archive::create([
            'archive_category_id' => $this->formCategoryId,
            'title' => $this->title,
            'document_number' => $this->documentNumber ?: null,
            'document_date' => $this->documentDate ?: null,
            'description' => $this->description ?: null,
            'file_id' => $fileModel->id,
            'created_by' => auth()->id(),
        ]);

        $this->closeForm();
        $this->dispatch('toast', message: 'Arsip berhasil disimpan.');
    }

    public function delete(int $id): void
    {
        abort_unless(auth()->user()->hasAnyPermission(['arsip.delete', 'arsip.manage']), 403, 'Akses ditolak.');

        $archive = Archive::findOrFail($id);
        $archive->delete();

        $this->dispatch('toast', message: 'Arsip berhasil dihapus.');
    }

    public function render(): View
    {
        return view('livewire.portal.archive.archive-index')
            ->layout('components.layouts.portal', [
                'title' => 'Arsip Digital',
                'subtitle' => 'Pusat penyimpanan arsip kantor',
            ]);
    }

    private function authorizeUpload(): void
    {
        abort_unless(auth()->user()->hasAnyPermission(['arsip.upload', 'arsip.manage']), 403, 'Akses ditolak.');
    }

    private function resetForm(): void
    {
        $this->formCategoryId = null;
        $this->title = '';
        $this->documentNumber = null;
        $this->documentDate = null;
        $this->description = null;
        $this->fileUpload = null;
    }
}
