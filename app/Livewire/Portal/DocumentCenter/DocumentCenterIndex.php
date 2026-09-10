<?php

namespace App\Livewire\Portal\DocumentCenter;

use App\Domain\DocumentGenerator\Models\DocumentTemplate;
use App\Domain\Shared\Models\File;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;

class DocumentCenterIndex extends Component
{
    use WithFileUploads;

    public string $search = '';

    public bool $showUploadModal = false;

    public string $name = '';

    public string $documentType = 'Word';

    public string $version = '1.0';

    public $fileUpload;

    public function openUploadModal(): void
    {
        abort_unless($this->canUpload(), 403);

        $this->resetUploadForm();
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

        $data = $this->validate([
            'name' => 'required|string|max:200',
            'documentType' => 'required|string|max:50',
            'version' => 'required|string|max:30',
            'fileUpload' => 'required|file|max:20480|mimes:doc,docx,xls,xlsx,ppt,pptx,pdf,zip',
        ]);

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

        DocumentTemplate::create([
            'code' => $this->generateCode($data['name']),
            'name' => $data['name'],
            'document_type' => $data['documentType'],
            'template_file_id' => $fileModel->id,
            'version' => $data['version'],
            'is_active' => true,
        ]);

        $this->closeUploadModal();
        session()->flash('success', 'Dokumen berhasil diunggah.');
    }

    public function render(): View
    {
        abort_unless($this->canView(), 403);

        return view('livewire.portal.document-center.document-center-index', [
            'templates' => DocumentTemplate::query()
                ->with('templateFile.uploader')
                ->where('is_active', true)
                ->when($this->search, fn ($query) => $query->where(fn ($q) => $q->where('name', 'like', "%{$this->search}%")->orWhere('code', 'like', "%{$this->search}%")->orWhere('document_type', 'like', "%{$this->search}%")))
                ->orderBy('name')
                ->limit(50)
                ->get(),
        ])->layout('components.layouts.portal', ['title' => 'Pusat Dokumen']);
    }

    private function resetUploadForm(): void
    {
        $this->name = '';
        $this->documentType = 'Word';
        $this->version = '1.0';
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
        return auth()->user()->canAny(['generator.use', 'generator.manage', 'file.download']);
    }
}
