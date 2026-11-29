<?php

namespace App\Livewire\Portal\Employee;

use App\Domain\Employee\Actions\ImportSimpegXlsAction;
use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeDocument;
use App\Domain\Employee\Models\SimpegImport;
use App\Domain\Employee\Models\Team;
use App\Domain\Shared\Models\File;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class EmployeeDirectory extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $search = '';

    public ?int $teamId = null;

    public ?int $selectedImportId = null;

    public bool $showDocuments = false;

    public ?int $documentEmployeeId = null;

    public string $documentType = '';

    public ?string $documentNumber = null;

    public ?string $documentDate = null;

    public ?string $validUntil = null;

    public ?string $documentNotes = null;

    public $documentFile;

    public bool $showSimpegImport = false;

    public $simpegImportFile;

    protected $queryString = ['search', 'teamId'];

    public function mount(): void
    {
        Gate::allowIf(auth()->user()->hasAnyPermission(['pegawai.view', 'pegawai.manage']));
    }

    public function getTeamsProperty()
    {
        return Team::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    public function getStatisticsProperty(): array
    {
        $employees = Employee::query()
            ->where('is_active', true)
            ->where('nip', '!=', '000000000000000000')
            ->get();
        $total = $employees->count();
        $male = $employees->where('gender', 'L')->count();
        $female = $employees->where('gender', 'P')->count();

        return [
            'total' => $total,
            'male' => $male,
            'female' => $female,
            'malePercentage' => $total ? round($male / $total * 100) : 0,
            'femalePercentage' => $total ? round($female / $total * 100) : 0,
            'education' => $employees->filter->education->countBy('education')->sortDesc(),
            'employmentStatus' => $employees->countBy('employment_status')->sortDesc(),
        ];
    }

    public function getEmployeesProperty()
    {
        return Employee::query()
            ->with(['team', 'position', 'rank', 'grade'])
            ->where('is_active', true)
            ->where('nip', '!=', '000000000000000000')
            ->when($this->teamId, fn ($q) => $q->where('team_id', $this->teamId))
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(function ($w) use ($term) {
                    $w->where('name', 'like', $term)
                        ->orWhere('nip', 'like', $term)
                        ->orWhere('email', 'like', $term);
                });
            })
            ->orderBy('name')
            ->paginate(15);
    }

    public function getDocumentEmployeeProperty(): ?Employee
    {
        if (! $this->documentEmployeeId) {
            return null;
        }

        return Employee::find($this->documentEmployeeId);
    }

    public function getDocumentsProperty()
    {
        if (! $this->documentEmployeeId) {
            return collect();
        }

        return EmployeeDocument::query()
            ->with('file')
            ->where('employee_id', $this->documentEmployeeId)
            ->orderByDesc('document_date')
            ->orderByDesc('id')
            ->get();
    }

    public function getSimpegImportsProperty()
    {
        if (! auth()->user()->hasPermissionTo('pegawai.manage')) {
            return collect();
        }

        return SimpegImport::query()
            ->orderByDesc('id')
            ->limit(10)
            ->get();
    }

    public function getSelectedImportProperty(): ?SimpegImport
    {
        if (! $this->selectedImportId || ! auth()->user()->hasPermissionTo('pegawai.manage')) {
            return null;
        }

        return SimpegImport::find($this->selectedImportId);
    }

    public function getSelectedImportIssuesProperty()
    {
        if (! $this->selectedImport) {
            return collect();
        }

        return $this->selectedImport->issues()
            ->orderBy('id')
            ->paginate(10, ['*'], 'issuePage');
    }

    public function viewImportIssues(int $importId): void
    {
        abort_unless(auth()->user()->hasPermissionTo('pegawai.manage'), 403, 'Akses ditolak.');

        SimpegImport::findOrFail($importId);
        $this->selectedImportId = $importId;
        $this->resetPage('issuePage');
    }

    public function closeImportIssues(): void
    {
        abort_unless(auth()->user()->hasPermissionTo('pegawai.manage'), 403, 'Akses ditolak.');

        $this->selectedImportId = null;
        $this->resetPage('issuePage');
    }

    public function openSimpegImport(): void
    {
        abort_unless(auth()->user()->hasPermissionTo('pegawai.manage'), 403, 'Akses ditolak.');

        $this->resetSimpegImportForm();
        $this->showSimpegImport = true;
    }

    public function closeSimpegImport(): void
    {
        $this->showSimpegImport = false;
        $this->resetSimpegImportForm();
    }

    public function saveSimpegImport(): void
    {
        abort_unless(auth()->user()->hasPermissionTo('pegawai.manage'), 403, 'Akses ditolak.');

        $this->validate([
            'simpegImportFile' => [
                'required',
                'file',
                'max:5120',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! $value instanceof UploadedFile) {
                        return;
                    }
                    $ext = strtolower($value->getClientOriginalExtension());
                    if (! in_array($ext, ['xls', 'xlsx'], true)) {
                        $fail('Berkas harus berekstensi .xls atau .xlsx hasil ekspor SIMPEG.');
                    }
                },
            ],
        ]);

        try {
            $action = app(ImportSimpegXlsAction::class);
            $import = $action->handle($this->simpegImportFile);

            $this->closeSimpegImport();

            $message = sprintf(
                'Impor data SIMPEG selesai: %d data diperbarui dari total %d baris.',
                $import->updated_records,
                $import->total_records
            );

            if ($import->issue_records > 0) {
                $message .= sprintf(' (%d data perlu pemeriksaan admin).', $import->issue_records);
            }

            $this->dispatch('toast', message: $message);
        } catch (\Throwable $e) {
            $this->addError('simpegImportFile', 'Gagal memproses berkas: '.$e->getMessage());
        }
    }

    public function openDocuments(int $employeeId): void
    {
        Employee::findOrFail($employeeId);

        $this->resetDocumentForm();
        $this->documentEmployeeId = $employeeId;
        $this->showDocuments = true;
    }

    public function closeDocuments(): void
    {
        $this->showDocuments = false;
        $this->resetDocumentForm();
    }

    public function saveDocument(): void
    {
        abort_unless(auth()->user()->hasPermissionTo('pegawai.manage'), 403, 'Akses ditolak.');

        $this->validate([
            'documentEmployeeId' => 'required|integer|exists:employees,id',
            'documentType' => 'required|string|max:100',
            'documentNumber' => 'nullable|string|max:100',
            'documentDate' => 'nullable|date',
            'validUntil' => 'nullable|date|after_or_equal:documentDate',
            'documentNotes' => 'nullable|string|max:1000',
            'documentFile' => 'required|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:10240',
        ]);

        $storagePath = $this->documentFile->store('employee-documents', 'local');

        $file = File::create([
            'uuid' => (string) Str::uuid(),
            'original_name' => $this->documentFile->getClientOriginalName(),
            'storage_disk' => 'local',
            'storage_path' => $storagePath,
            'mime_type' => $this->documentFile->getMimeType() ?? 'application/octet-stream',
            'extension' => strtolower($this->documentFile->getClientOriginalExtension()),
            'size_bytes' => $this->documentFile->getSize() ?? 0,
            'uploaded_by' => auth()->user()->getKey(),
        ]);

        EmployeeDocument::create([
            'employee_id' => $this->documentEmployeeId,
            'document_type' => $this->documentType,
            'document_number' => $this->documentNumber ?: null,
            'document_date' => $this->documentDate ?: null,
            'valid_until' => $this->validUntil ?: null,
            'file_id' => $file->id,
            'notes' => $this->documentNotes ?: null,
        ]);

        $this->resetDocumentForm();
        $this->dispatch('toast', message: 'Dokumen pegawai berhasil disimpan.');
    }

    public function deleteDocument(int $id): void
    {
        abort_unless(auth()->user()->hasPermissionTo('pegawai.manage'), 403, 'Akses ditolak.');

        $document = EmployeeDocument::with('file')->findOrFail($id);
        $file = $document->file;

        $document->delete();

        if ($file) {
            Storage::disk($file->storage_disk)->delete($file->storage_path);
            $file->delete();
        }

        $this->dispatch('toast', message: 'Dokumen pegawai berhasil dihapus.');
    }

    public function render(): View
    {
        return view('livewire.portal.employee.employee-directory')
            ->layout('components.layouts.portal', [
                'title' => 'Direktori Pegawai',
                'subtitle' => 'Data induk pegawai BPS Kabupaten Padang Lawas',
            ]);
    }

    private function resetDocumentForm(): void
    {
        $this->documentType = '';
        $this->documentNumber = null;
        $this->documentDate = null;
        $this->validUntil = null;
        $this->documentNotes = null;
        $this->documentFile = null;
        $this->resetErrorBag();
    }

    private function resetSimpegImportForm(): void
    {
        $this->simpegImportFile = null;
        $this->resetErrorBag();
    }
}
