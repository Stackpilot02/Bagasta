<?php

namespace App\Livewire\Portal\Correspondence;

use App\Domain\Correspondence\Models\IncomingLetter;
use App\Domain\Correspondence\Models\OutgoingLetter;
use App\Domain\Shared\Models\File;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class CorrespondenceIndex extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $activeTab = 'incoming'; // incoming or outgoing

    public string $search = '';

    public bool $showForm = false;

    // Form fields
    public string $letterNumber = '';

    public ?string $letterDate = null;

    public ?string $receivedDate = null; // for incoming

    public string $party = ''; // sender (incoming) or recipient (outgoing)

    public string $subject = '';

    public $fileUpload;

    protected $queryString = ['activeTab', 'search'];

    public function mount(): void
    {
        Gate::allowIf(auth()->user()->hasAnyPermission(['persuratan.view', 'persuratan.manage']));
        $this->letterDate = date('Y-m-d');
        $this->receivedDate = date('Y-m-d');
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
        $this->resetPage();
    }

    public function getIncomingLettersProperty()
    {
        return IncomingLetter::query()
            ->with('file')
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where('letter_number', 'like', $term)
                    ->orWhere('sender', 'like', $term)
                    ->orWhere('subject', 'like', $term);
            })
            ->orderByDesc('id')
            ->paginate(15);
    }

    public function getOutgoingLettersProperty()
    {
        return OutgoingLetter::query()
            ->with('file')
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where('letter_number', 'like', $term)
                    ->orWhere('recipient', 'like', $term)
                    ->orWhere('subject', 'like', $term);
            })
            ->orderByDesc('id')
            ->paginate(15);
    }

    public function openCreate(): void
    {
        $this->authorizeManage();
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
        $this->authorizeManage();

        $rules = [
            'letterNumber' => 'required|string|max:150',
            'letterDate' => 'required|date',
            'party' => 'required|string|max:255',
            'subject' => 'required|string',
            'fileUpload' => 'nullable|file|max:20480',
        ];

        if ($this->activeTab === 'incoming') {
            $rules['receivedDate'] = 'required|date';
        }

        $this->validate($rules);

        $fileId = null;
        if ($this->fileUpload) {
            $storagePath = $this->fileUpload->store('letters', 'local');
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
            $fileId = $fileModel->id;
        }

        if ($this->activeTab === 'incoming') {
            IncomingLetter::create([
                'letter_number' => $this->letterNumber,
                'letter_date' => $this->letterDate,
                'received_date' => $this->receivedDate,
                'sender' => $this->party,
                'subject' => $this->subject,
                'file_id' => $fileId,
            ]);
        } else {
            OutgoingLetter::create([
                'letter_number' => $this->letterNumber,
                'letter_date' => $this->letterDate,
                'recipient' => $this->party,
                'subject' => $this->subject,
                'file_id' => $fileId,
            ]);
        }

        $this->closeForm();
        $this->dispatch('toast', message: 'Surat berhasil dicatat.');
    }

    public function render(): View
    {
        return view('livewire.portal.correspondence.correspondence-index')
            ->layout('components.layouts.portal', [
                'title' => 'Persuratan',
                'subtitle' => 'Pencatatan surat masuk dan surat keluar',
            ]);
    }

    private function authorizeManage(): void
    {
        abort_unless(auth()->user()->hasPermissionTo('persuratan.manage'), 403, 'Akses ditolak.');
    }

    private function resetForm(): void
    {
        $this->letterNumber = '';
        $this->letterDate = date('Y-m-d');
        $this->receivedDate = date('Y-m-d');
        $this->party = '';
        $this->subject = '';
        $this->fileUpload = null;
    }
}
