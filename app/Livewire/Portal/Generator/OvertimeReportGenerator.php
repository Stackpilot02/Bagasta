<?php

namespace App\Livewire\Portal\Generator;

use App\Domain\DocumentGenerator\Services\DocumentGeneratorService;
use App\Domain\Employee\Models\Employee;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithFileUploads;

class OvertimeReportGenerator extends Component
{
    use WithFileUploads;

    public string $documentType = 'laporan_lembur';

    public ?int $employeeId = null;

    public string $date = '';

    public string $spklNumber = '';

    public string $startTime = '18:00';

    public string $endTime = '21:00';

    public string $purpose = '';

    public string $result = '';

    public string $place = 'Padang Lawas';

    public array $documentations = [];

    public function mount(): void
    {
        Gate::allowIf(auth()->user()->canAny(['generator.use', 'generator.manage']));

        $this->employeeId = auth()->user()->employee_id;
    }

    public function getEmployeeNipProperty(): string
    {
        if (! $this->employeeId) {
            return '-';
        }

        return Employee::find($this->employeeId)?->nip ?? '-';
    }

    public function getEmployeeNameProperty(): string
    {
        if (! $this->employeeId) {
            return '-';
        }

        return Employee::find($this->employeeId)?->name ?? '-';
    }

    public function getEmployeesProperty()
    {
        return Employee::query()->where('is_active', true)->orderBy('name')->get();
    }

    public function getDocumentTypesProperty(): array
    {
        return DocumentGeneratorService::TYPES;
    }

    public function generate(DocumentGeneratorService $generator)
    {
        abort_unless(auth()->user()->canAny(['generator.use', 'generator.manage']), 403, 'Akses ditolak.');

        $rules = [
            'documentType' => 'required|in:'.implode(',', array_keys(DocumentGeneratorService::TYPES)),
            'employeeId' => 'required|exists:employees,id',
            'date' => 'required|date',
            'place' => 'required|string|max:255',
            'spklNumber' => 'required|string|max:100',
            'purpose' => 'required|string|max:1000',
        ];

        if ($this->documentType === 'laporan_lembur') {
            $rules['result'] = 'required|string|max:2000';
            $rules['documentations.*'] = 'nullable|file|image|max:10240';
        }

        if (in_array($this->documentType, ['surat_perintah_lembur', 'daftar_hadir_lembur'], true)) {
            $rules['startTime'] = 'required|date_format:H:i';
            $rules['endTime'] = 'required|date_format:H:i|after:startTime';
        }

        $this->validate($rules);

        $employee = Employee::findOrFail($this->employeeId);

        $documentations = [];

        if ($this->documentType === 'laporan_lembur' && $this->documentations) {
            foreach ($this->documentations as $file) {
                $realPath = $file->getRealPath();

                if ($realPath && is_file($realPath)) {
                    $documentations[] = $realPath;
                }
            }
        }

        $path = $generator->generate($this->documentType, [
            'employee_name' => $employee->name,
            'employee_nip' => $employee->nip,
            'number' => $this->spklNumber,
            'date' => $this->date,
            'place' => $this->place,
            'purpose' => $this->purpose,
            'result' => $this->result,
            'start_time' => $this->startTime,
            'end_time' => $this->endTime,
            'documentations' => $documentations,
        ]);

        $slug = str_replace('_', '-', $this->documentType);
        $filename = $slug.'-'.now()->format('YmdHis').'.docx';

        return response()->download($path, $filename)->deleteFileAfterSend(true);
    }

    public function render()
    {
        abort_unless(auth()->user()->canAny(['generator.use', 'generator.manage']), 403);

        return view('livewire.portal.generator.overtime-report-generator')->layout('components.layouts.portal', ['title' => 'Generator Lembur']);
    }
}
