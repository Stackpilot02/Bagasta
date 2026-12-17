<?php

namespace App\Livewire\Portal\Employee;

use App\Domain\Employee\Actions\DeleteEmployeeDocumentAction;
use App\Domain\Employee\Actions\ImportSimpegXlsAction;
use App\Domain\Employee\Actions\SaveEmployeeDocumentAction;
use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeDocument;
use App\Domain\Employee\Models\SimpegImport;
use App\Domain\Employee\Models\Team;
use App\Domain\Employee\Services\EmployeeStatisticsService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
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

    public bool $showDocumentForm = false;

    public ?int $editingDocumentId = null;

    public ?int $documentEmployeeId = null;

    public string $documentType = '';

    public ?string $documentNumber = null;

    public ?string $documentDate = null;

    public ?string $validUntil = null;

    public ?string $documentNotes = null;

    public ?string $documentExternalUrl = null;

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
            ->with('grade')
            ->where('is_active', true)
            ->where('nip', '!=', '000000000000000000')
            ->get();

        return app(EmployeeStatisticsService::class)->summarize($employees, Carbon::today());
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
        // Daftar dokumen memuat berkas restricted; batasi ke pengelola kepegawaian.
        abort_unless(auth()->user()->hasPermissionTo('pegawai.manage'), 403, 'Akses ditolak.');

        Employee::findOrFail($employeeId);

        $this->resetDocumentForm();
        $this->editingDocumentId = null;
        $this->showDocumentForm = false;
        $this->documentEmployeeId = $employeeId;
        $this->showDocuments = true;
    }

    public function closeDocuments(): void
    {
        $this->showDocuments = false;
        $this->closeDocumentForm();
    }

    public function openDocumentForm(): void
    {
        abort_unless(auth()->user()->hasPermissionTo('pegawai.manage'), 403, 'Akses ditolak.');

        $this->resetDocumentForm();
        $this->editingDocumentId = null;
        $this->showDocumentForm = true;
    }

    public function editDocument(int $id): void
    {
        abort_unless(auth()->user()->hasPermissionTo('pegawai.manage'), 403, 'Akses ditolak.');

        $document = EmployeeDocument::query()
            ->where('employee_id', $this->documentEmployeeId)
            ->findOrFail($id);

        $this->resetErrorBag();
        $this->editingDocumentId = $document->id;
        $this->documentType = $document->document_type;
        $this->documentNumber = $document->document_number;
        $this->documentDate = $document->document_date?->format('Y-m-d');
        $this->validUntil = $document->valid_until?->format('Y-m-d');
        $this->documentNotes = $document->notes;
        $this->showDocumentForm = true;
    }

    public function closeDocumentForm(): void
    {
        $this->showDocumentForm = false;
        $this->resetDocumentForm();
    }

    public function saveDocument(): void
    {
        abort_unless(auth()->user()->hasPermissionTo('pegawai.manage'), 403, 'Akses ditolak.');

        $editing = $this->editingDocumentId
            ? EmployeeDocument::query()
                ->where('employee_id', $this->documentEmployeeId)
                ->findOrFail($this->editingDocumentId)
            : null;

        $this->validate([
            'documentEmployeeId' => 'required|integer|exists:employees,id',
            'documentType' => 'required|string|max:100',
            'documentNumber' => 'nullable|string|max:100',
            'documentDate' => 'nullable|date',
            'validUntil' => 'nullable|date|after_or_equal:documentDate',
            'documentNotes' => 'nullable|string|max:1000',
            'documentExternalUrl' => 'nullable|url:http,https|max:500',
            'documentFile' => ($editing ? 'nullable' : 'required').'|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:10240',
        ]);

        $metadata = [
            'document_type' => $this->documentType,
            'document_number' => $this->documentNumber ?: null,
            'document_date' => $this->documentDate ?: null,
            'valid_until' => $this->validUntil ?: null,
            'notes' => $this->documentNotes ?: null,
        ];

        app(SaveEmployeeDocumentAction::class)->execute(
            $metadata,
            $editing ? null : $this->documentFile,
            $this->editingDocumentId,
            $this->documentEmployeeId,
            $this->documentExternalUrl ?: null,
            auth()->id(),
        );

        $this->closeDocumentForm();
        $this->dispatch(
            'toast',
            message: $editing
                ? 'Dokumen pegawai berhasil diperbarui.'
                : 'Dokumen pegawai berhasil disimpan.'
        );
    }

    public function deleteDocument(int $id): void
    {
        abort_unless(auth()->user()->hasPermissionTo('pegawai.manage'), 403, 'Akses ditolak.');

        app(DeleteEmployeeDocumentAction::class)->execute($id);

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
        $this->documentExternalUrl = null;
        $this->documentFile = null;
        $this->resetErrorBag();
    }

    private function resetSimpegImportForm(): void
    {
        $this->simpegImportFile = null;
        $this->resetErrorBag();
    }
}
