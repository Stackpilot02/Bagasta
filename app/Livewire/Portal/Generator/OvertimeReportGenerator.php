<?php

namespace App\Livewire\Portal\Generator;

use App\Domain\Employee\Models\Employee;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OvertimeReportGenerator extends Component
{
    use WithFileUploads;

    public ?int $employeeId = null;

    public string $date = '';

    public string $spklNumber = '';

    public string $purpose = '';

    public string $result = '';

    public string $place = 'Padang Lawas';

    public array $documentations = [];

    public function mount(): void
    {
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

    public function generate(): StreamedResponse
    {
        abort_unless(auth()->user()->can('generator.use'), 403);

        $employee = Employee::findOrFail($this->employeeId);

        $data = $this->validate([
            'employeeId' => 'required|exists:employees,id',
            'date' => 'required|date',
            'spklNumber' => 'required|string|max:100',
            'purpose' => 'required|string|max:1000',
            'result' => 'required|string|max:2000',
            'place' => 'required|string|max:255',
            'documentations.*' => 'nullable|file|image|max:10240',
        ]);

        $phpWord = new PhpWord;
        $phpWord->setDefaultFontName('Times New Roman');
        $phpWord->setDefaultFontSize(11);

        $section = $phpWord->addSection([
            'marginTop' => 900,
            'marginBottom' => 900,
            'marginLeft' => 1134,
            'marginRight' => 1134,
        ]);

        $section->addText('LAPORAN HASIL PELAKSANAAN LEMBUR', ['bold' => true, 'size' => 14], ['alignment' => 'center']);
        $section->addTextBreak(1);

        $this->writeLabelValue($section, 'Nomor SPKL', $data['spklNumber']);
        $dateLabel = Carbon::parse($data['date'])->translatedFormat('d F Y');
        $this->writeLabelValue($section, 'Waktu Pelaksanaan', $dateLabel);
        $this->writeLabelValue($section, 'Tujuan Pelaksanaan', $data['purpose']);
        $this->writeLabelValue($section, 'Hasil Pelaksanaan', $data['result']);

        $section->addTextBreak(1);
        $section->addText('Dokumentasi Pelaksanaan:', ['bold' => true]);
        $section->addTextBreak(1);

        foreach ($data['documentations'] as $index => $file) {
            try {
                $tempPath = sys_get_temp_dir().'/lembur_'.$index.'_'.now()->timestamp.'.'.pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION);
                $file->storeAs('temp-lembur', pathinfo($tempPath, PATHINFO_BASENAME), 'local');
                $stored = Storage::disk('local')->path('temp-lembur/'.pathinfo($tempPath, PATHINFO_BASENAME));
                $section->addImage($stored, ['width' => 140, 'height' => 100, 'alignment' => 'center']);
                $section->addText('Gambar '.($index + 1), ['italic' => true, 'size' => 9], ['alignment' => 'center']);
                $section->addTextBreak(1);
                Storage::disk('local')->delete('temp-lembur/'.pathinfo($tempPath, PATHINFO_BASENAME));
            } catch (\Throwable $e) {
                $section->addText('Dokumentasi '.($index + 1).' tidak dapat ditampilkan.', ['italic' => true, 'size' => 9]);
            }
        }

        $section->addTextBreak(1);
        $right = ['alignment' => 'right'];
        $section->addText($data['place'].', '.$dateLabel, [], $right);
        $section->addText('Yang Melaksanakan Lembur', [], $right);
        $section->addTextBreak(3);
        $section->addText($employee->name, ['bold' => true, 'underline' => 'single'], $right);
        $section->addText('NIP. '.$employee->nip, [], $right);

        $filename = 'laporan-lembur-'.now()->format('YmdHis').'.docx';
        $phpWord->setTitle('Laporan Hasil Pelaksanaan Lembur');

        return response()->streamDownload(function () use ($phpWord) {
            IOFactory::createWriter($phpWord, 'Word2007')->save('php://output');
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']);
    }

    private function writeLabelValue($section, string $label, string $value): void
    {
        $section->addTextRun()->addText($label.': ', ['bold' => true]);
        $section->addText($value, ['size' => 11], ['indentation' => ['left' => 900]]);
    }

    public function render()
    {
        abort_unless(auth()->user()->can('generator.use'), 403);

        return view('livewire.portal.generator.overtime-report-generator')->layout('components.layouts.portal', ['title' => 'Generator Laporan Lembur']);
    }
}
