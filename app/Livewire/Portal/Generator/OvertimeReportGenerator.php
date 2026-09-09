<?php

namespace App\Livewire\Portal\Generator;

use Livewire\Component;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OvertimeReportGenerator extends Component
{
    public string $employeeName = '';

    public string $date = '';

    public string $startTime = '';

    public string $endTime = '';

    public string $activity = '';

    public string $description = '';

    public function generate(): StreamedResponse
    {
        abort_unless(auth()->user()->can('generator.use'), 403);

        $data = $this->validate([
            'employeeName' => 'required|string|max:255',
            'date' => 'required|date',
            'startTime' => 'required|date_format:H:i',
            'endTime' => 'required|date_format:H:i|after:startTime',
            'activity' => 'required|string|max:255',
            'description' => 'required|string|max:2000',
        ]);

        $phpWord = new PhpWord;
        $section = $phpWord->addSection();
        $section->addText('Laporan Lembur', ['bold' => true, 'size' => 16]);
        $section->addText('Nama Pegawai: '.$data['employeeName']);
        $section->addText('Tanggal: '.$data['date']);
        $section->addText('Jam: '.$data['startTime'].' - '.$data['endTime']);
        $section->addText('Kegiatan: '.$data['activity']);
        $section->addText('Uraian: '.$data['description']);

        return response()->streamDownload(function () use ($phpWord) {
            IOFactory::createWriter($phpWord, 'Word2007')->save('php://output');
        }, 'laporan-lembur-'.now()->format('YmdHis').'.docx');
    }

    public function render()
    {
        abort_unless(auth()->user()->can('generator.use'), 403);

        return view('livewire.portal.generator.overtime-report-generator')->layout('components.layouts.portal', ['title' => 'Generator Laporan Lembur']);
    }
}
