<?php

namespace App\Livewire\Portal\Correspondence;

use App\Domain\Correspondence\Models\BastLetter;
use App\Domain\Correspondence\Models\DutyLetter;
use App\Domain\Correspondence\Models\IncomingLetter;
use App\Domain\Correspondence\Models\OutgoingLetter;
use App\Domain\Correspondence\Models\SkLetter;
use App\Domain\Correspondence\Models\SpdLetter;
use App\Domain\Shared\Actions\StoreFile;
use App\Domain\Shared\Support\FileSource;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class CorrespondenceIndex extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $activeTab = 'dashboard'; // dashboard, incoming, outgoing, sk, bast, spd, duty

    public string $search = '';

    public string $sortBy = 'letter_date';

    public string $sortDir = 'desc';

    public bool $showForm = false;

    public ?int $editingId = null;

    // Form fields
    public bool $autoGenerateNumber = true;

    public string $referenceCode = 'KU.320';

    public string $letterNumber = '';

    public ?string $letterDate = null;

    public ?string $receivedDate = null; // for incoming

    public string $party = ''; // sender (incoming), recipient (outgoing, sk, spd), or employee name (duty)

    public string $bastType = 'BAST Pengadaan Barang';

    public ?string $departureDate = null;

    public ?string $returnDate = null;

    public string $subject = '';

    public ?string $externalUrl = null;

    public $fileUpload;

    protected $queryString = ['activeTab', 'search'];

    public function mount(): void
    {
        Gate::allowIf(auth()->user()->hasAnyPermission(['persuratan.view', 'persuratan.manage']));
        $today = date('Y-m-d');
        $this->letterDate = $today;
        $this->receivedDate = $today;
        $this->departureDate = $today;
        $this->returnDate = $today;
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
        $this->sortBy = 'letter_date';
        $this->sortDir = 'desc';
        $this->resetPage();
    }

    public function sort(string $column): void
    {
        if ($this->sortBy === $column) {
            $this->sortDir = $this->sortDir === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDir = 'asc';
        }
    }

    public function openCreate(): void
    {
        $this->authorizeManage();
        $this->resetForm();
        if ($this->activeTab === 'dashboard') {
            $this->activeTab = 'incoming';
        }
        $this->generatePreviewNumber();
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $this->authorizeManage();
        $this->resetForm();
        $this->editingId = $id;
        $this->autoGenerateNumber = false;

        switch ($this->activeTab) {
            case 'incoming':
                $item = IncomingLetter::findOrFail($id);
                $this->letterNumber = $item->letter_number;
                $this->letterDate = $item->letter_date->format('Y-m-d');
                $this->receivedDate = $item->received_date->format('Y-m-d');
                $this->party = $item->sender;
                $this->subject = $item->subject;
                break;
            case 'outgoing':
                $item = OutgoingLetter::findOrFail($id);
                $this->letterNumber = $item->letter_number;
                $this->letterDate = $item->letter_date->format('Y-m-d');
                $this->party = $item->recipient;
                $this->subject = $item->subject;
                break;
            case 'sk':
                $item = SkLetter::findOrFail($id);
                $this->letterNumber = $item->letter_number;
                $this->letterDate = $item->letter_date->format('Y-m-d');
                $this->party = $item->recipient ?? '';
                $this->subject = $item->subject;
                break;
            case 'bast':
                $item = BastLetter::findOrFail($id);
                $this->letterNumber = $item->letter_number;
                $this->letterDate = $item->letter_date->format('Y-m-d');
                $this->bastType = $item->bast_type;
                $this->subject = $item->subject;
                break;
            case 'spd':
                $item = SpdLetter::findOrFail($id);
                $this->letterNumber = $item->letter_number;
                $this->letterDate = $item->letter_date->format('Y-m-d');
                $this->party = $item->recipient;
                $this->departureDate = $item->departure_date ? $item->departure_date->format('Y-m-d') : null;
                $this->returnDate = $item->return_date ? $item->return_date->format('Y-m-d') : null;
                $this->subject = $item->subject;
                break;
            case 'duty':
                $item = DutyLetter::findOrFail($id);
                $this->letterNumber = $item->letter_number;
                $this->letterDate = $item->letter_date->format('Y-m-d');
                $this->party = $item->employee_name;
                $this->subject = $item->subject;
                break;
        }

        $this->externalUrl = $item->file?->external_url;
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
        $this->resetValidation();
    }

    public function updatedAutoGenerateNumber(): void
    {
        if ($this->autoGenerateNumber) {
            $this->generatePreviewNumber();
        }
    }

    public function updatedLetterDate(): void
    {
        if ($this->autoGenerateNumber) {
            $this->generatePreviewNumber();
        }
    }

    public function updatedReferenceCode(): void
    {
        if ($this->autoGenerateNumber) {
            $this->generatePreviewNumber();
        }
    }

    private function generatePreviewNumber(): void
    {
        $year = $this->letterDate ? date('Y', strtotime($this->letterDate)) : date('Y');
        $month = $this->letterDate ? date('m', strtotime($this->letterDate)) : date('m');

        if ($this->activeTab === 'outgoing') {
            $count = OutgoingLetter::whereYear('letter_date', $year)->count() + 1;
            $padded = str_pad((string) $count, 4, '0', STR_PAD_LEFT);
            $ref = $this->referenceCode ?: 'KU.320';
            $this->letterNumber = "B-{$padded}/1221/{$ref}/{$year}";
        } elseif ($this->activeTab === 'sk') {
            $count = SkLetter::whereYear('letter_date', $year)->count() + 1;
            $padded = str_pad((string) $count, 3, '0', STR_PAD_LEFT);
            $this->letterNumber = "{$padded} Tahun {$year}";
        } elseif ($this->activeTab === 'spd') {
            $count = SpdLetter::whereYear('letter_date', $year)->count() + 1;
            $padded = str_pad((string) $count, 3, '0', STR_PAD_LEFT);
            $this->letterNumber = "{$padded}/1221/SPD/{$month}/{$year}";
        } elseif ($this->activeTab === 'duty') {
            $count = DutyLetter::whereYear('letter_date', $year)->count() + 1;
            $padded = str_pad((string) $count, 3, '0', STR_PAD_LEFT);
            $this->letterNumber = "{$padded}/1221/{$month}/{$year}";
        }
    }

    public function save(): void
    {
        $this->authorizeManage();

        $rules = [
            'letterDate' => 'required|date',
            'subject' => 'required|string',
            'fileUpload' => 'nullable|file|max:20480',
            'externalUrl' => 'nullable|url:http,https|max:500',
        ];

        if ($this->activeTab === 'incoming') {
            $rules['letterNumber'] = 'required|string|max:150';
            $rules['receivedDate'] = 'required|date';
            $rules['party'] = 'required|string|max:255';
        } elseif ($this->activeTab === 'outgoing') {
            $rules['party'] = 'required|string|max:255';
            if (! $this->autoGenerateNumber) {
                $rules['letterNumber'] = 'required|string|max:150';
            }
        } elseif ($this->activeTab === 'sk') {
            $rules['party'] = 'nullable|string|max:255';
            if (! $this->autoGenerateNumber) {
                $rules['letterNumber'] = 'required|string|max:150';
            }
        } elseif ($this->activeTab === 'bast') {
            $rules['letterNumber'] = 'required|string|max:150';
            $rules['bastType'] = 'required|string|max:100';
        } elseif ($this->activeTab === 'spd') {
            $rules['party'] = 'required|string|max:255';
            $rules['departureDate'] = 'nullable|date';
            $rules['returnDate'] = 'nullable|date|after_or_equal:departureDate';
            if (! $this->autoGenerateNumber) {
                $rules['letterNumber'] = 'required|string|max:150';
            }
        } elseif ($this->activeTab === 'duty') {
            $rules['party'] = 'required|string|max:255';
            if (! $this->autoGenerateNumber) {
                $rules['letterNumber'] = 'required|string|max:150';
            }
        }

        $this->validate($rules);

        if ($this->autoGenerateNumber && ! $this->editingId && in_array($this->activeTab, ['outgoing', 'sk', 'spd', 'duty'])) {
            $this->generatePreviewNumber();
        }

        $fileId = null;
        if ($this->fileUpload) {
            $fileModel = app(StoreFile::class)->handle(
                $this->fileUpload,
                'letters',
                'persuratan',
                FileSource::labelFor('persuratan', $this->letterTypeLabel()),
                $this->externalUrl ?: null,
            );
            $fileId = $fileModel->id;
        }

        if ($this->activeTab === 'incoming') {
            $payload = [
                'letter_number' => $this->letterNumber,
                'letter_date' => $this->letterDate,
                'received_date' => $this->receivedDate,
                'sender' => $this->party,
                'subject' => $this->subject,
            ];
            if ($fileId) {
                $payload['file_id'] = $fileId;
            }
            if ($this->editingId) {
                IncomingLetter::findOrFail($this->editingId)->update($payload);
            } else {
                if ($fileId) {
                    $payload['file_id'] = $fileId;
                }
                IncomingLetter::create($payload);
            }
        } elseif ($this->activeTab === 'outgoing') {
            $payload = [
                'letter_number' => $this->letterNumber,
                'letter_date' => $this->letterDate,
                'recipient' => $this->party,
                'subject' => $this->subject,
            ];
            if ($fileId) {
                $payload['file_id'] = $fileId;
            }
            if ($this->editingId) {
                OutgoingLetter::findOrFail($this->editingId)->update($payload);
            } else {
                OutgoingLetter::create($payload);
            }
        } elseif ($this->activeTab === 'sk') {
            $payload = [
                'letter_number' => $this->letterNumber,
                'letter_date' => $this->letterDate,
                'recipient' => $this->party ?: null,
                'subject' => $this->subject,
            ];
            if ($fileId) {
                $payload['file_id'] = $fileId;
            }
            if ($this->editingId) {
                SkLetter::findOrFail($this->editingId)->update($payload);
            } else {
                SkLetter::create($payload);
            }
        } elseif ($this->activeTab === 'bast') {
            $payload = [
                'letter_number' => $this->letterNumber,
                'letter_date' => $this->letterDate,
                'bast_type' => $this->bastType,
                'subject' => $this->subject,
            ];
            if ($fileId) {
                $payload['file_id'] = $fileId;
            }
            if ($this->editingId) {
                BastLetter::findOrFail($this->editingId)->update($payload);
            } else {
                BastLetter::create($payload);
            }
        } elseif ($this->activeTab === 'spd') {
            $payload = [
                'letter_number' => $this->letterNumber,
                'letter_date' => $this->letterDate,
                'recipient' => $this->party,
                'departure_date' => $this->departureDate ?: null,
                'return_date' => $this->returnDate ?: null,
                'subject' => $this->subject,
            ];
            if ($fileId) {
                $payload['file_id'] = $fileId;
            }
            if ($this->editingId) {
                SpdLetter::findOrFail($this->editingId)->update($payload);
            } else {
                SpdLetter::create($payload);
            }
        } elseif ($this->activeTab === 'duty') {
            $payload = [
                'letter_number' => $this->letterNumber,
                'letter_date' => $this->letterDate,
                'employee_name' => $this->party,
                'subject' => $this->subject,
            ];
            if ($fileId) {
                $payload['file_id'] = $fileId;
            }
            if ($this->editingId) {
                DutyLetter::findOrFail($this->editingId)->update($payload);
            } else {
                DutyLetter::create($payload);
            }
        }

        if ($this->editingId && ! $fileId) {
            $existingFile = $this->editedLetterFile();
            $existingFile?->update(['external_url' => $this->externalUrl ?: null]);
        }

        $this->closeForm();
        session()->flash('success', 'Data surat berhasil disimpan.');
    }

    public function delete(int $id): void
    {
        $this->authorizeManage();

        switch ($this->activeTab) {
            case 'incoming':
                IncomingLetter::findOrFail($id)->delete();
                break;
            case 'outgoing':
                OutgoingLetter::findOrFail($id)->delete();
                break;
            case 'sk':
                SkLetter::findOrFail($id)->delete();
                break;
            case 'bast':
                BastLetter::findOrFail($id)->delete();
                break;
            case 'spd':
                SpdLetter::findOrFail($id)->delete();
                break;
            case 'duty':
                DutyLetter::findOrFail($id)->delete();
                break;
        }

        session()->flash('success', 'Data surat berhasil dihapus.');
    }

    public function render(): View
    {
        $term = '%'.$this->search.'%';

        $counts = [
            'incoming' => IncomingLetter::count(),
            'outgoing' => OutgoingLetter::count(),
            'sk' => SkLetter::count(),
            'bast' => BastLetter::count(),
            'spd' => SpdLetter::count(),
            'duty' => DutyLetter::count(),
        ];

        $latestIncoming = IncomingLetter::query()->with('file')->orderByDesc('letter_date')->orderByDesc('id')->limit(5)->get();
        $latestOutgoing = OutgoingLetter::query()->with('file')->orderByDesc('letter_date')->orderByDesc('id')->limit(5)->get();

        $incomingLetters = $this->activeTab === 'incoming'
            ? IncomingLetter::query()->with('file')
                ->when($this->search !== '', fn ($q) => $q->where('letter_number', 'like', $term)->orWhere('sender', 'like', $term)->orWhere('subject', 'like', $term))
                ->orderBy($this->sortBy, $this->sortDir)
                ->orderByDesc('id')
                ->paginate(10)
            : null;

        $outgoingLetters = $this->activeTab === 'outgoing'
            ? OutgoingLetter::query()->with('file')
                ->when($this->search !== '', fn ($q) => $q->where('letter_number', 'like', $term)->orWhere('recipient', 'like', $term)->orWhere('subject', 'like', $term))
                ->orderBy($this->sortBy, $this->sortDir)
                ->orderByDesc('id')
                ->paginate(10)
            : null;

        $skLetters = $this->activeTab === 'sk'
            ? SkLetter::query()->with('file')
                ->when($this->search !== '', fn ($q) => $q->where('letter_number', 'like', $term)->orWhere('recipient', 'like', $term)->orWhere('subject', 'like', $term))
                ->orderBy($this->sortBy, $this->sortDir)
                ->orderByDesc('id')
                ->paginate(10)
            : null;

        $bastLetters = $this->activeTab === 'bast'
            ? BastLetter::query()->with('file')
                ->when($this->search !== '', fn ($q) => $q->where('letter_number', 'like', $term)->orWhere('bast_type', 'like', $term)->orWhere('subject', 'like', $term))
                ->orderBy($this->sortBy, $this->sortDir)
                ->orderByDesc('id')
                ->paginate(10)
            : null;

        $spdLetters = $this->activeTab === 'spd'
            ? SpdLetter::query()->with('file')
                ->when($this->search !== '', fn ($q) => $q->where('letter_number', 'like', $term)->orWhere('recipient', 'like', $term)->orWhere('subject', 'like', $term))
                ->orderBy($this->sortBy, $this->sortDir)
                ->orderByDesc('id')
                ->paginate(10)
            : null;

        $dutyLetters = $this->activeTab === 'duty'
            ? DutyLetter::query()->with('file')
                ->when($this->search !== '', fn ($q) => $q->where('letter_number', 'like', $term)->orWhere('employee_name', 'like', $term)->orWhere('subject', 'like', $term))
                ->orderBy($this->sortBy, $this->sortDir)
                ->orderByDesc('id')
                ->paginate(10)
            : null;

        return view('livewire.portal.correspondence.correspondence-index', [
            'counts' => $counts,
            'latestIncoming' => $latestIncoming,
            'latestOutgoing' => $latestOutgoing,
            'incomingLetters' => $incomingLetters,
            'outgoingLetters' => $outgoingLetters,
            'skLetters' => $skLetters,
            'bastLetters' => $bastLetters,
            'spdLetters' => $spdLetters,
            'dutyLetters' => $dutyLetters,
        ])->layout('components.layouts.portal', [
            'title' => 'Sistem Manajemen Surat',
        ]);
    }

    private function authorizeManage(): void
    {
        abort_unless(auth()->user()->hasPermissionTo('persuratan.manage'), 403, 'Akses ditolak.');
    }

    private function editedLetterFile(): ?\App\Domain\Shared\Models\File
    {
        $letter = match ($this->activeTab) {
            'incoming' => IncomingLetter::find($this->editingId),
            'outgoing' => OutgoingLetter::find($this->editingId),
            'sk' => SkLetter::find($this->editingId),
            'bast' => BastLetter::find($this->editingId),
            'spd' => SpdLetter::find($this->editingId),
            'duty' => DutyLetter::find($this->editingId),
            default => null,
        };

        return $letter?->file;
    }

    private function letterTypeLabel(): string
    {        return match ($this->activeTab) {
            'incoming' => 'Surat Masuk',
            'outgoing' => 'Surat Keluar',
            'sk' => 'Surat Keputusan',
            'bast' => 'BAST',
            'spd' => 'SPD',
            'duty' => 'Surat Tugas',
            default => strtoupper($this->activeTab),
        };
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->autoGenerateNumber = true;
        $this->referenceCode = 'KU.320';
        $this->letterNumber = '';
        $this->letterDate = date('Y-m-d');
        $this->receivedDate = date('Y-m-d');
        $this->party = '';
        $this->bastType = 'BAST Pengadaan Barang';
        $this->departureDate = date('Y-m-d');
        $this->returnDate = date('Y-m-d');
        $this->subject = '';
        $this->externalUrl = null;
        $this->fileUpload = null;
    }
}
