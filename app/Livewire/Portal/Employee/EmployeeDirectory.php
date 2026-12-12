<?php

namespace App\Livewire\Portal\Employee;

use App\Domain\Employee\Actions\ImportSimpegXlsAction;
use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeDocument;
use App\Domain\Employee\Models\SimpegImport;
use App\Domain\Employee\Models\Team;
use App\Domain\Shared\Actions\StoreFile;
use App\Domain\Shared\Support\FileSource;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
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
        $total = $employees->count();
        $male = $employees->where('gender', 'L')->count();
        $female = $employees->where('gender', 'P')->count();

        $gradeDistribution = $employees
            ->countBy(fn (Employee $employee) => $employee->grade?->code ?? 'Belum diisi')
            ->sortKeysUsing(fn (string $a, string $b) => $this->compareGradeCodes($a, $b));

        $retirementProjection = $this->countByYearRanges(
            $employees->pluck('retirement_date')->filter()->map(fn ($date) => Carbon::parse($date)->year)
        );
        $ageGroups = $this->countAges($employees, Carbon::today());
        $serviceGroups = $this->countServiceYears($employees, Carbon::today());

        return [
            'total' => $total,
            'male' => $male,
            'female' => $female,
            'malePercentage' => $total ? round($male / $total * 100) : 0,
            'femalePercentage' => $total ? round($female / $total * 100) : 0,
            'education' => $employees->filter->education->countBy('education')->sortDesc(),
            'employmentStatus' => $employees->countBy('employment_status')->sortDesc(),
            'gradeDistribution' => $gradeDistribution,
            'retirementProjection' => $retirementProjection,
            'ageGroups' => $ageGroups,
            'serviceGroups' => $serviceGroups,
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

    /**
     * Membandingkan kode golongan ASN secara numerik agar jenjang terurut alami.
     */
    private function compareGradeCodes(string $a, string $b): int
    {
        $order = ['I' => 1, 'II' => 2, 'III' => 3, 'IV' => 4];
        preg_match('/^(I{1,3}|IV)(?:\\/([a-e]))?$/i', $a, $matchA);
        preg_match('/^(I{1,3}|IV)(?:\\/([a-e]))?$/i', $b, $matchB);

        $rankA = $a === 'Belum diisi' ? 100 : (isset($matchA[1]) ? ($order[strtoupper($matchA[1])] ?? 99) : 99);
        $rankB = $b === 'Belum diisi' ? 100 : (isset($matchB[1]) ? ($order[strtoupper($matchB[1])] ?? 99) : 99);

        return ($rankA <=> $rankB)
            ?: (strtolower($matchA[2] ?? '') <=> strtolower($matchB[2] ?? ''))
            ?: (strnatcasecmp($a, $b));
    }

    /**
     * Menghitung jumlah per kelompok usia dan masa kerja dengan label tetap.
     *
     * @param  Collection<int, Employee>  $employees
     * @return Collection<string, int>
     */
    private function countAges($employees, Carbon $today)
    {
        $groups = collect(['<30' => 0, '30–39' => 0, '40–49' => 0, '50–57' => 0, '58+' => 0]);

        foreach ($employees as $employee) {
            if (! $employee->birth_date) {
                continue;
            }

            $age = Carbon::parse($employee->birth_date)->diffInYears($today);
            $group = match (true) {
                $age < 30 => '<30',
                $age < 40 => '30–39',
                $age < 50 => '40–49',
                $age < 58 => '50–57',
                default => '58+',
            };
            $groups[$group] = $groups[$group] + 1;
        }

        return $groups;
    }

    /**
     * @param  Collection<int, Employee>  $employees
     * @return Collection<string, int>
     */
    private function countServiceYears($employees, Carbon $today)
    {
        $groups = collect(['<3' => 0, '3–5' => 0, '6–10' => 0, '>10' => 0]);

        foreach ($employees as $employee) {
            if (! $employee->cpns_start_date) {
                continue;
            }

            $years = Carbon::parse($employee->cpns_start_date)->diffInYears($today);
            $group = match (true) {
                $years < 3 => '<3',
                $years < 6 => '3–5',
                $years <= 10 => '6–10',
                default => '>10',
            };
            $groups[$group] = $groups[$group] + 1;
        }

        return $groups;
    }

    /**
     * @param  Collection<int, int>  $years
     * @return Collection<string, int>
     */
    private function countByYearRanges($years)
    {
        $ranges = collect();
        $currentYear = Carbon::today()->year;

        foreach ($years as $year) {
            if ($year <= $currentYear) {
                continue;
            }

            $start = $currentYear + (intdiv($year - $currentYear - 1, 5) * 5) + 1;
            $label = $start.'-'.($start + 4);
            $ranges[$label] = ($ranges[$label] ?? 0) + 1;
        }

        return $ranges->sortKeysUsing(fn (string $a, string $b) => (int) $a <=> (int) $b);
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

        if ($editing) {
            // Edit metadata saja; berkas lama tidak diganti agar dokumen yang sudah diunggah tetap utuh.
            $editing->update($metadata);

            $this->closeDocumentForm();
            $this->dispatch('toast', message: 'Dokumen pegawai berhasil diperbarui.');

            return;
        }

        $file = app(StoreFile::class)->handle(
            $this->documentFile,
            'employee-documents',
            'kepegawaian',
            FileSource::labelFor('kepegawaian', 'Dokumen Pegawai'),
            $this->documentExternalUrl ?: null,
        );

        EmployeeDocument::create([
            'employee_id' => $this->documentEmployeeId,
            ...$metadata,
            'file_id' => $file->id,
        ]);

        $this->closeDocumentForm();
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
