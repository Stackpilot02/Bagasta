<?php

namespace App\Livewire\Portal\DocumentCenter;

use App\Domain\DocumentGenerator\Models\DocumentTemplate;
use App\Domain\Shared\Models\File;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;

class DocumentCenterIndex extends Component
{
    use WithFileUploads;

    public string $search = '';

    public bool $showUploadModal = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $documentType = 'Word';

    public string $version = '1.0';

    public ?string $externalUrl = null;

    public $fileUpload;

    public function openUploadModal(): void
    {
        abort_unless($this->canUpload(), 403);

        $this->resetUploadForm();
        $this->showUploadModal = true;
    }

    public function openEdit(int $id): void
    {
        abort_unless($this->canUpload(), 403);

        $template = DocumentTemplate::findOrFail($id);

        $this->resetUploadForm();
        $this->editingId = $template->id;
        $this->name = $template->name;
        $this->documentType = $template->document_type;
        $this->version = $template->version;
        $this->externalUrl = $template->external_url;
        $this->showUploadModal = true;
    }

    public function closeUploadModal(): void
    {
        $this->showUploadModal = false;
        $this->resetUploadForm();
        $this->resetValidation();
    }

    public function saveDocument(): void
    {
        abort_unless($this->canUpload(), 403);

        $template = $this->editingId ? DocumentTemplate::findOrFail($this->editingId) : null;

        $data = $this->validate([
            'name' => 'required|string|max:200',
            'documentType' => 'required|string|max:50',
            'version' => 'required|string|max:30',
            'externalUrl' => 'nullable|url|max:500',
            'fileUpload' => 'nullable|file|mimes:doc,docx,xls,xlsx,ppt,pptx,pdf,zip|max:20480',
        ]);

        $hasExistingFile = $template?->template_file_id !== null;

        if (! $this->fileUpload && blank($this->externalUrl) && ! $hasExistingFile) {
            $this->addError('fileUpload', 'Unggah berkas atau isi tautan dokumen.');

            return;
        }

        $oldFile = $template?->templateFile;

        if ($this->fileUpload) {
            $storagePath = $this->fileUpload->store('document-templates', 'local');

            $fileModel = File::create([
                'uuid' => (string) Str::uuid(),
                'original_name' => $this->fileUpload->getClientOriginalName(),
                'storage_disk' => 'local',
                'storage_path' => $storagePath,
                'mime_type' => $this->fileUpload->getMimeType() ?? 'application/octet-stream',
                'extension' => strtolower($this->fileUpload->getClientOriginalExtension()),
                'size_bytes' => $this->fileUpload->getSize() ?? 0,
                'uploaded_by' => auth()->user()->getKey(),
            ]);
        }

        if ($template) {
            $template->update([
                'name' => $data['name'],
                'document_type' => $data['documentType'],
                'version' => $data['version'],
                'external_url' => $this->externalUrl ?: null,
                'template_file_id' => isset($fileModel) ? $fileModel->id : $template->template_file_id,
            ]);
        } else {
            DocumentTemplate::create([
                'code' => $this->generateCode($data['name']),
                'name' => $data['name'],
                'document_type' => $data['documentType'],
                'template_file_id' => isset($fileModel) ? $fileModel->id : null,
                'external_url' => $this->externalUrl ?: null,
                'version' => $data['version'],
                'is_active' => true,
            ]);
        }

        if (isset($fileModel) && $oldFile && $oldFile->id !== $fileModel->id) {
            Storage::disk($oldFile->storage_disk)->delete($oldFile->storage_path);
            $oldFile->delete();
        }

        $this->closeUploadModal();
        session()->flash('success', 'Dokumen berhasil disimpan.');
    }

    public function toggleActive(int $id): void
    {
        abort_unless($this->canUpload(), 403);

        $template = DocumentTemplate::findOrFail($id);
        $template->update(['is_active' => ! $template->is_active]);

        session()->flash('success', 'Status dokumen diperbarui.');
    }

    public function deleteTemplate(int $id): void
    {
        abort_unless($this->canUpload(), 403);

        $template = DocumentTemplate::with('templateFile')->findOrFail($id);
        $file = $template->templateFile;

        $template->delete();

        if ($file) {
            Storage::disk($file->storage_disk)->delete($file->storage_path);
            $file->delete();
        }

        session()->flash('success', 'Dokumen berhasil dihapus.');
    }

    public function render(): View
    {
        abort_unless($this->canView(), 403);

        $canManage = $this->canUpload();

        return view('livewire.portal.document-center.document-center-index', [
            'templates' => DocumentTemplate::query()
                ->with('templateFile.uploader')
                ->when(! $canManage, fn ($query) => $query->where('is_active', true))
                ->when($this->search, fn ($query) => $query->where(fn ($q) => $q->where('name', 'like', "%{$this->search}%")->orWhere('code', 'like', "%{$this->search}%")->orWhere('document_type', 'like', "%{$this->search}%")))
                ->orderBy('name')
                ->limit(50)
                ->get(),
            'canManage' => $canManage,
        ])->layout('components.layouts.portal', ['title' => 'Pusat Dokumen']);
    }

    private function resetUploadForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->documentType = 'Word';
        $this->version = '1.0';
        $this->externalUrl = null;
        $this->fileUpload = null;
    }

    private function generateCode(string $name): string
    {
        $base = 'TPL-'.Str::upper(Str::slug($name));
        $code = Str::limit($base, 90, '');
        $suffix = 1;

        while (DocumentTemplate::where('code', $code)->exists()) {
            $code = Str::limit($base, 85, '').'-'.$suffix++;
        }

        return $code;
    }

    private function canView(): bool
    {
        return auth()->user()->canAny(['generator.use', 'generator.manage', 'file.download']);
    }

    private function canUpload(): bool
    {
        return auth()->user()->hasPermissionTo('generator.manage');
    }
}
