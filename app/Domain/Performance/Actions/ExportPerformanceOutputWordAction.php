<?php

namespace App\Domain\Performance\Actions;

use App\Domain\Performance\Models\PerformanceOutputEntry;
use App\Domain\Performance\Models\PerformancePeriodOutput;
use App\Domain\Performance\Support\PerformanceOutputEntryType;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use PhpOffice\PhpWord\Element\Section;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;

/**
 * Mengekspor satu jenis isian dari satu RO-periode.
 */
class ExportPerformanceOutputWordAction
{
    public function execute(array $filters): string
    {
        $periodOutput = $this->periodOutput($filters['period_output_id'] ?? null);
        $type = (string) ($filters['type'] ?? '');
        PerformanceOutputEntryType::assertValid($type);

        $periodOutput->loadMissing([
            'period.teamLeader',
            'output.indicator.strategicTarget',
            'pic',
            'entries' => fn ($query) => $query->where('type', $type)->with('evidences.file'),
        ]);

        Settings::setZipClass(Settings::ZIPARCHIVE);
        $phpWord = new PhpWord;
        $section = $phpWord->addSection([
            'orientation' => 'portrait',
            'marginLeft' => 900,
            'marginRight' => 900,
            'marginTop' => 900,
            'marginBottom' => 900,
        ]);

        $this->addHeader($section, $periodOutput, $type);
        $this->addEntries($section, $periodOutput->entries);
        $this->addSignature($section, $periodOutput);

        $filename = sprintf(
            'Kinerja_%d_TW%d_%s_%s.docx',
            $periodOutput->period->year,
            $periodOutput->period->quarter,
            $this->safeFilename($periodOutput->output->code),
            $type,
        );
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.$filename;
        if (file_exists($path)) {
            @unlink($path);
        }
        IOFactory::createWriter($phpWord, 'Word2007')->save($path);

        return $path;
    }

    private function periodOutput(?int $id): PerformancePeriodOutput
    {
        $periodOutput = PerformancePeriodOutput::query()->find($id);

        if (! $periodOutput) {
            throw new InvalidArgumentException('Unit RO-periode tidak ditemukan.');
        }

        if (auth()->check()
            && ! auth()->user()->hasPermissionTo('kinerja.view_all')
            && (int) $periodOutput->period()->value('team_leader_id') !== (int) auth()->user()->employee_id) {
            throw new InvalidArgumentException('Anda tidak memiliki akses ke unit RO-periode tersebut.');
        }

        return $periodOutput;
    }

    private function addHeader(Section $section, PerformancePeriodOutput $periodOutput, string $type): void
    {
        $output = $periodOutput->output;
        $indicator = $output->indicator;
        $target = $indicator->strategicTarget;
        $titleStyle = ['bold' => true, 'size' => 14, 'name' => 'Arial'];
        $bodyStyle = ['size' => 10, 'name' => 'Arial'];
        $labelStyle = ['bold' => true, 'size' => 10, 'name' => 'Arial'];

        $section->addText('BADAN PUSAT STATISTIK', ['bold' => true, 'size' => 12, 'name' => 'Arial'], ['alignment' => 'center']);
        $section->addText('KABUPATEN PADANG LAWAS', ['bold' => true, 'size' => 12, 'name' => 'Arial'], ['alignment' => 'center']);
        $section->addText('LEMBAR KERJA KINERJA PER RINCIAN OUTPUT', $titleStyle, ['alignment' => 'center', 'spaceBefore' => 240]);
        $section->addTextBreak(1);
        $section->addText('A. IDENTITAS KINERJA', $labelStyle);

        // Tabel tanpa garis agar label dan nilai rata dalam dua kolom.
        $identity = $section->addTable([
            'borderSize' => 0,
            'borderColor' => 'FFFFFF',
            'cellMargin' => 0,
        ]);
        $rows = [
            ['Tahun', (string) $periodOutput->period->year],
            ['Triwulan', 'TW '.$periodOutput->period->quarter],
            ['Sasaran Strategis', $target->display_code.' - '.$target->name],
            ['IKU', $indicator->code.' - '.$indicator->name],
            ['Rincian Output', $output->code.' - '.$output->name],
            ['Jenis Isian', PerformanceOutputEntryType::label($type)],
            ['PIC', $periodOutput->pic?->name ?? '-'],
            ['Batas Waktu', $periodOutput->follow_up_deadline?->format('d/m/Y') ?? '-'],
        ];

        foreach ($rows as [$label, $value]) {
            $identity->addRow();
            $identity->addCell(2600, ['valign' => 'top'])->addText($label, $labelStyle, ['spaceAfter' => 0]);
            $identity->addCell(6400, ['valign' => 'top'])->addText($value, $bodyStyle, ['spaceAfter' => 0]);
        }

        $section->addTextBreak(1);
    }

    private function addEntries(Section $section, iterable $entries): void
    {
        $section->addText('B. URAIAN ISIAN DAN BUKTI DUKUNG', ['bold' => true, 'size' => 11, 'name' => 'Arial']);

        foreach ($entries as $index => $entry) {
            $section->addText(
                ($index + 1).'. '.$entry->content,
                ['size' => 10, 'name' => 'Arial'],
                ['spaceBefore' => 160, 'spaceAfter' => 80],
            );

            $this->addEntryEvidence($section, $entry);
        }
    }

    private function addEntryEvidence(Section $section, PerformanceOutputEntry $entry): void
    {
        foreach ($entry->evidences as $evidence) {
            $file = $evidence->file;

            if (! $file) {
                $section->addText('Bukti: '.($evidence->external_url ?: ($evidence->title ?: 'Bukti tanpa berkas')), ['italic' => true, 'size' => 9, 'name' => 'Arial']);

                continue;
            }

            $disk = Storage::disk($file->storage_disk);
            if (! $disk->exists($file->storage_path)) {
                $section->addText('Bukti: '.$file->original_name.' (berkas tidak ditemukan)', ['italic' => true, 'size' => 9, 'name' => 'Arial']);

                continue;
            }

            if (in_array(strtolower($file->extension), ['jpg', 'jpeg', 'png', 'gif'], true)) {
                $section->addText('Bukti: '.$file->original_name, ['italic' => true, 'size' => 9, 'name' => 'Arial']);
                $contents = $disk->get($file->storage_path);
                // Batasi area gambar dan pertahankan rasio asli agar tidak memenuhi halaman.
                $section->addImage($contents, $this->evidenceImageStyle($contents));
            } else {
                $section->addText('Bukti: '.$file->original_name, ['italic' => true, 'size' => 9, 'name' => 'Arial']);
            }
        }
    }

    private function evidenceImageStyle(string $contents): array
    {
        $dimensions = @getimagesizefromstring($contents);
        if (! $dimensions || $dimensions[0] < 1 || $dimensions[1] < 1) {
            return ['width' => 300];
        }

        $width = min(300, $dimensions[0]);

        return [
            'width' => $width,
            'height' => $dimensions[1] * ($width / $dimensions[0]),
        ];
    }

    private function addSignature(Section $section, PerformancePeriodOutput $periodOutput): void
    {
        $leader = $periodOutput->period->teamLeader;
        $style = ['size' => 10, 'name' => 'Arial'];
        $right = ['alignment' => 'right'];

        $section->addTextBreak(2);
        $section->addText('Padang Lawas, '.$this->indonesianDate(now()), $style, $right);
        $section->addText('Ketua Tim,', $style, $right);
        $section->addTextBreak(3);
        $section->addText($leader?->name ?? '-', ['bold' => true, 'size' => 10, 'name' => 'Arial'], $right);
        $section->addText('NIP. '.($leader?->nip ?? '-'), $style, $right);
    }

    private function indonesianDate(\DateTimeInterface $date): string
    {
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return $date->format('d').' '.$months[(int) $date->format('n')].' '.$date->format('Y');
    }

    private function safeFilename(string $value): string
    {
        return preg_replace('/[^A-Za-z0-9_-]+/', '-', trim($value)) ?: 'RO';
    }
}
