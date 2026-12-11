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
            'orientation' => 'landscape',
            'marginLeft' => 500,
            'marginRight' => 500,
            'marginTop' => 500,
            'marginBottom' => 500,
        ]);

        $this->addHeader($section, $periodOutput, $type);
        $this->addEntries($section, $periodOutput->entries);
        $this->addEvidenceSection($section, $periodOutput->entries);

        $filename = sprintf(
            'Kinerja_%d_TW%d_%s_%s.docx',
            $periodOutput->period->year,
            $periodOutput->period->quarter,
            $this->safeFilename($periodOutput->output->code),
            $type,
        );
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.$filename;
        @unlink($path);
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
        $section->addText('LEMBAR KERJA KINERJA PER RINCIAN OUTPUT', ['bold' => true, 'size' => 14, 'name' => 'Arial']);
        $section->addText(sprintf(
            'Tahun: %d | Triwulan: %d | Sasaran: %s | IKU: %s',
            $periodOutput->period->year,
            $periodOutput->period->quarter,
            $target->code.' - '.$target->name,
            $indicator->code.' - '.$indicator->name,
        ), ['size' => 10, 'name' => 'Arial']);
        $section->addText(sprintf(
            'RO: %s - %s | Jenis Isian: %s | PIC: %s | Batas Waktu: %s',
            $output->code,
            $output->name,
            PerformanceOutputEntryType::label($type),
            $periodOutput->pic?->name ?? '-',
            $periodOutput->follow_up_deadline?->format('d/m/Y') ?? '-',
        ), ['bold' => true, 'size' => 10, 'name' => 'Arial']);
        $section->addText('');
    }

    private function addEntries(Section $section, $entries): void
    {
        $table = $section->addTable(['borderSize' => 1, 'borderColor' => '000000', 'cellMargin' => 80]);
        $table->addRow();
        foreach (['No', 'Isian', 'Bukti Dukung'] as $header) {
            $table->getRows()[0]->addCell()->addText($header, ['bold' => true, 'size' => 10, 'name' => 'Arial']);
        }

        foreach ($entries as $index => $entry) {
            $row = $table->addRow();
            $row->addCell()->addText((string) ($index + 1), ['size' => 10, 'name' => 'Arial']);
            $row->addCell()->addText($entry->content, ['size' => 10, 'name' => 'Arial']);
            $row->addCell()->addText($entry->evidences->pluck('title')->filter()->implode(', ') ?: '-', ['size' => 10, 'name' => 'Arial']);
        }
    }

    private function addEvidenceSection(Section $section, $entries): void
    {
        $images = [];
        $references = [];
        foreach ($entries as $entry) {
            foreach ($entry->evidences as $evidence) {
                $file = $evidence->file;
                if (! $file) {
                    $references[] = $evidence->external_url ?: ($evidence->title ?: 'Bukti tanpa berkas');
                    continue;
                }
                $disk = Storage::disk($file->storage_disk);
                if (! $disk->exists($file->storage_path)) {
                    $references[] = $file->original_name.' (berkas tidak ditemukan)';
                    continue;
                }
                if (in_array(strtolower($file->extension), ['jpg', 'jpeg', 'png', 'gif'], true)) {
                    $images[] = [$file, $disk];
                } else {
                    $references[] = $file->original_name;
                }
            }
        }

        if ($images !== []) {
            $section->addPageBreak();
            $section->addText('LAMPIRAN GAMBAR', ['bold' => true, 'size' => 12, 'name' => 'Arial']);
            foreach ($images as [$file, $disk]) {
                $tempImage = tempnam(sys_get_temp_dir(), 'kinerja_');
                file_put_contents($tempImage, $disk->get($file->storage_path));
                $section->addText($file->original_name, ['bold' => true, 'size' => 10, 'name' => 'Arial']);
                $section->addImage($tempImage, ['width' => 500, 'height' => 375]);
                @unlink($tempImage);
            }
        }

        if ($references !== []) {
            $section->addPageBreak();
            $section->addText('DAFTAR LAMPIRAN BUKTI DUKUNG', ['bold' => true, 'size' => 12, 'name' => 'Arial']);
            foreach ($references as $index => $reference) {
                $section->addText(($index + 1).'. '.$reference, ['size' => 10, 'name' => 'Arial']);
            }
        }
    }

    private function safeFilename(string $value): string
    {
        return preg_replace('/[^A-Za-z0-9_-]+/', '-', trim($value)) ?: 'RO';
    }
}
