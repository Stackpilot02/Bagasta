<?php

namespace App\Livewire\Portal\PlanningLegal;

use App\Domain\PlanningLegal\Models\LegalDocument;
use App\Domain\Shared\Models\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class PlanningLegalIndex extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $search = '';

    public string $categoryFilter = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $category = '';

    public ?string $number = null;

    public string $title = '';

    public ?string $issuedDate = null;

    public ?string $effectiveDate = null;

    public ?string $version = null;

    public ?string $notes = null;

    public bool $isActive = true;

    public $documentFile;

    public const CATEGORIES = ['SOP', 'SK', 'Surat Edaran', 'Perjanjian', 'MoU', 'Rencana Kerja', 'Lainnya'];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->authorizeManage();
        $this->resetForm();
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $this->authorizeManage();

        $document = LegalDocument::findOrFail($id);

        $this->editingId = $document->id;
        $this->category = $document->category;
        $this->number = $document->number;
        $this->title = $document->title;
        $this->issuedDate = $document->issued_date?->toDateString();
        $this->effectiveDate = $document->effective_date?->toDateString();
        $this->version = $document->version;
        $this->notes = $document->notes;
        $this->isActive = (bool) $document->is_active;
        $this->documentFile = null;
        $this->resetErrorBag();
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    public function save(): void
    {
        $this->authorizeManage();

        $this->validate([
            'category' => 'required|string|in:'.implode(',', self::CATEGORIES),
            'number' => 'nullable|string|max:100',
            'title' => 'required|string|max:255',
            'issuedDate' => 'nullable|date',
            'effectiveDate' => 'nullable|date|after_or_equal:issuedDate',
            'version' => 'nullable|string|max:30',
            'notes' => 'nullable|string|max:2000',
            'isActive' => 'boolean',
            'documentFile' => ($this->editingId ? 'nullable' : 'required').'|file|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png|max:20480',
        ]);

        $document = $this->editingId ? LegalDocument::findOrFail($this->editingId) : new LegalDocument();
        $oldFile = $document->exists ? $document->file : null;

        if ($this->documentFile) {
            $storagePath = $this->documentFile->store('legal-documents', 'local');

            $newFile = File::create([
                'uuid' => (string) Str::uuid(),
                'original_name' => $this->documentFile->getClientOriginalName(),
                'storage_disk' => 'local',
                'storage_path' => $storagePath,
                'mime_type' => $this->documentFile->getMimeType() ?? 'application/octet-stream',
                'extension' => strtolower($this->documentFile->getClientOriginalExtension()),
                'size_bytes' => $this->documentFile->getSize() ?? 0,
                'uploaded_by' => auth()->user()->getKey(),
            ]);

            $document->file_id = $newFile->id;
        }

        $document->fill([
            'category' => $this->category,
            'number' => $this->number ?: null,
            'title' => $this->title,
            'issued_date' => $this->issuedDate ?: null,
            'effective_date' => $this->effectiveDate ?: null,
            'version' => $this->version ?: null,
            'notes' => $this->notes ?: null,
            'is_active' => $this->isActive,
        ]);
        $document->save();

        if ($oldFile && $oldFile->id !== $document->file_id) {
            Storage::disk($oldFile->storage_disk)->delete($oldFile->storage_path);
            $oldFile->delete();
        }

        $this->closeForm();
        $this->dispatch('toast', message: 'Dokumen perencanaan dan hukum berhasil disimpan.');
    }

    public function toggleActive(int $id): void
    {
        $this->authorizeManage();

        $document = LegalDocument::findOrFail($id);
        $document->update(['is_active' => ! $document->is_active]);

        $this->dispatch('toast', message: 'Status dokumen diperbarui.');
    }

    public function delete(int $id): void
    {
        $this->authorizeManage();

        $document = LegalDocument::with('file')->findOrFail($id);
        $file = $document->file;

        $document->delete();

        if ($file) {
            Storage::disk($file->storage_disk)->delete($file->storage_path);
            $file->delete();
        }

        $this->dispatch('toast', message: 'Dokumen berhasil dihapus.');
    }

    public function render()
    {
        abort_unless(auth()->user()->canAny(['perencanaan_hukum.view', 'perencanaan_hukum.manage']), 403);

        $documents = LegalDocument::query()
            ->with('file')
            ->when($this->search, fn ($q) => $q->where('title', 'like', '%'.$this->search.'%')->orWhere('number', 'like', '%'.$this->search.'%'))
            ->when($this->categoryFilter, fn ($q) => $q->where('category', $this->categoryFilter))
            ->latest()
            ->paginate(15);

        return view('livewire.portal.planning-legal.planning-legal-index', [
            'documents' => $documents,
        ])->layout('components.layouts.portal', ['title' => 'Perencanaan & Produk Hukum']);
    }

    private function authorizeManage(): void
    {
        abort_unless(auth()->user()->hasPermissionTo('perencanaan_hukum.manage'), 403, 'Akses ditolak.');
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->category = '';
        $this->number = null;
        $this->title = '';
        $this->issuedDate = null;
        $this->effectiveDate = null;
        $this->version = null;
        $this->notes = null;
        $this->isActive = true;
        $this->documentFile = null;
        $this->resetErrorBag();
    }
}
