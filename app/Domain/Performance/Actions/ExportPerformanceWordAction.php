<?php

namespace App\Domain\Performance\Actions;

use App\Domain\Performance\Models\PerformanceEntry;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\Element\Section;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;

class ExportPerformanceWordAction
{
    public function execute(array $filters): string
    {
        Settings::setZipClass(Settings::ZIPARCHIVE);

        $phpWord = new PhpWord;
        $section = $phpWord->addSection([
            'orientation' => 'landscape',
            'marginLeft' => 500,
            'marginRight' => 500,
            'marginTop' => 500,
            'marginBottom' => 500,
        ]);

        $entries = $this->getEntries($filters);

        $this->addHeaderSection($section, $entries->first(), $filters);
        $this->addDataTable($section, $entries);
        $this->addEvidenceSection($phpWord, $section, $entries);

        $tempPath = tempnam(sys_get_temp_dir(), 'docx_');
        $writer = IOFactory::createWriter($phpWord, 'Word2007');
        $writer->save($tempPath);

        return $tempPath;
    }

    private function addHeaderSection(Section $section, $firstEntry, array $filters): void
    {
        $section->addText('LEMBAR KERJA TRIWULANAN KINERJA', [
            'bold' => true,
            'size' => 14,
            'name' => 'Arial',
        ]);

        $headerText = sprintf(
            'Tahun: %d | Triwulan: %d | Ketua Tim: %s',
            $filters['year'],
            $filters['quarter'],
            $firstEntry->period->teamLeader->name ?? '-'
        );

        $section->addText($headerText, [
            'bold' => true,
            'size' => 11,
            'name' => 'Arial',
        ]);

        $section->addText('', ['size' => 8]);
    }

    private function addDataTable(Section $section, $entries): void
    {
        $table = $section->addTable([
            'borderSize' => 1,
            'borderColor' => '000000',
            'cellMargin' => 50,
        ]);

        $headers = [
            'No/Kode',
            'Sasaran Strategis',
            'IKU',
            'Aktivitas TW',
            'Kendala',
            'Solusi',
            'Rencana Tindak Lanjut',
            'PIC',
            'Batas Waktu',
            'Bukti Dukung',
        ];

        $row = $table->addRow();
        foreach ($headers as $header) {
            $cell = $row->addCell();
            $cell->addText($header, [
                'bold' => true,
                'size' => 10,
                'name' => 'Arial',
            ]);
        }

        $no = 1;
        foreach ($entries as $entry) {
            $row = $table->addRow();

            $pics = $entry->pics->pluck('name')->implode(', ');
            $evidenceCount = $entry->evidences->count();

            $rowData = [
                $no++.'. '.$entry->strategicTarget->code,
                $entry->strategicTarget->name,
                $entry->indicator->name,
                $entry->activity_text,
                $entry->obstacle_text ?? '-',
                $entry->solution_text ?? '-',
                $entry->follow_up_plan ?? '-',
                $pics ?: '-',
                $entry->follow_up_deadline ? $entry->follow_up_deadline->format('d/m/Y') : '-',
                $evidenceCount.' file',
            ];

            foreach ($rowData as $text) {
                $cell = $row->addCell();
                $cell->addText($text, [
                    'size' => 10,
                    'name' => 'Arial',
                ]);
            }
        }
    }

    private function addEvidenceSection(PhpWord $phpWord, Section $section, $entries): void
    {
        $imageEntries = collect();
        $nonImageEntries = collect();

        foreach ($entries as $entry) {
            foreach ($entry->evidences as $evidence) {
                $file = $evidence->file;

                if (! $file) {
                    $nonImageEntries->push([
                        'entry' => $entry,
                        'evidence' => $evidence,
                        'path' => null,
                        'original_name' => $evidence->external_url ?: ($evidence->title ?: 'Bukti tanpa berkas'),
                    ]);

                    continue;
                }

                $storagePath = $file->storage_path;

                if (in_array(strtolower($file->extension), ['jpg', 'jpeg', 'png', 'gif'])) {
                    $imageEntries->push([
                        'entry' => $entry,
                        'evidence' => $evidence,
                        'path' => $storagePath,
                    ]);
                } else {
                    $nonImageEntries->push([
                        'entry' => $entry,
                        'evidence' => $evidence,
                        'path' => $storagePath,
                        'original_name' => $file->original_name,
                    ]);
                }
            }
        }

        if ($imageEntries->isNotEmpty()) {
            $section->addPageBreak();
            $section->addText('LAMPIRAN GAMBAR', [
                'bold' => true,
                'size' => 12,
                'name' => 'Arial',
            ]);

            foreach ($imageEntries as $image) {
                $section->addText(
                    sprintf(
                        '%s - %s',
                        $image['entry']->strategicTarget->code,
                        $image['evidence']->title ?? $image['entry']->indicator->name
                    ),
                    ['bold' => true, 'size' => 10, 'name' => 'Arial']
                );

                $tempImage = tempnam(sys_get_temp_dir(), 'img_');
                file_put_contents($tempImage, Storage::disk('local')->get($image['path']));
                $section->addImage($tempImage, ['width' => 500, 'height' => 375]);
                $section->addText('');
            }
        }

        if ($nonImageEntries->isNotEmpty()) {
            $section->addPageBreak();
            $section->addText('DAFTAR LAMPIRAN BUKTI DUKUNG', [
                'bold' => true,
                'size' => 12,
                'name' => 'Arial',
            ]);

            foreach ($nonImageEntries as $index => $fileData) {
                $section->addText(
                    sprintf('%d. %s (%s)', $index + 1, $fileData['original_name'], $fileData['entry']->strategicTarget->code),
                    ['size' => 10, 'name' => 'Arial']
                );
            }
        }
    }

    private function getEntries(array $filters)
    {
        $query = PerformanceEntry::with([
            'period.teamLeader',
            'strategicTarget',
            'indicator',
            'pics',
            'evidences.file',
        ]);

        $query->whereHas('period', function ($q) use ($filters) {
            $q->where('year', $filters['year'])
                ->where('quarter', $filters['quarter']);

            if (isset($filters['team_leader_id'])) {
                $q->where('team_leader_id', $filters['team_leader_id']);
            }
        });

        return $query->orderBy('performance_entries.sort_order')
            ->orderBy('performance_entries.id')
            ->get();
    }
}
