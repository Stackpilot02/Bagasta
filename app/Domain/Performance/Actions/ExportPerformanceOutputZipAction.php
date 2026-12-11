<?php

namespace App\Domain\Performance\Actions;

use App\Domain\Performance\Models\PerformanceOutputEntry;
use App\Domain\Performance\Models\PerformancePeriodOutput;
use App\Domain\Performance\Support\PerformanceOutputEntryType;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use ZipArchive;

/**
 * Mengekspor Word dan bukti dari satu jenis isian RO ke ZIP.
 */
class ExportPerformanceOutputZipAction
{
    public function __construct(private readonly ExportPerformanceOutputWordAction $wordExporter) {}

    public function execute(array $filters): string
    {
        $periodOutput = PerformancePeriodOutput::with(['period', 'output'])
            ->find($filters['period_output_id'] ?? null);
        $type = (string) ($filters['type'] ?? '');
        PerformanceOutputEntryType::assertValid($type);

        if (! $periodOutput) {
            throw new InvalidArgumentException('Unit RO-periode tidak ditemukan.');
        }

        if (auth()->check()
            && ! auth()->user()->hasPermissionTo('kinerja.view_all')
            && (int) $periodOutput->period->team_leader_id !== (int) auth()->user()->employee_id) {
            throw new InvalidArgumentException('Anda tidak memiliki akses ke unit RO-periode tersebut.');
        }

        $docxPath = $this->wordExporter->execute($filters);
        $filename = sprintf(
            'Kinerja_%d_TW%d_%s_%s.zip',
            $periodOutput->period->year,
            $periodOutput->period->quarter,
            $this->safeFilename($periodOutput->output->code),
            $type,
        );
        $zipPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.$filename;
        @unlink($zipPath);

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($docxPath);
            throw new \RuntimeException('Gagal membuat file ZIP.');
        }
        $zip->addFile($docxPath, basename($docxPath));

        $periodOutput->load(['entries' => fn ($query) => $query->where('type', $type)->with('evidences.file')]);
        $usedNames = [];
        $temporaryFiles = [];
        foreach ($periodOutput->entries as $entry) {
            foreach ($entry->evidences as $evidence) {
                $file = $evidence->file;
                if (! $file) {
                    continue;
                }
                $disk = Storage::disk($file->storage_disk);
                if (! $disk->exists($file->storage_path)) {
                    continue;
                }
                $name = $this->uniqueName($file->original_name, $usedNames);
                $usedNames[] = $name;
                $temporaryPath = tempnam(sys_get_temp_dir(), 'kinerja_');
                file_put_contents($temporaryPath, $disk->get($file->storage_path));
                $temporaryFiles[] = $temporaryPath;
                $zip->addFile($temporaryPath, 'bukti_dukung/'.$name);
            }
        }
        $zip->close();

        @unlink($docxPath);
        foreach ($temporaryFiles as $temporaryPath) {
            @unlink($temporaryPath);
        }

        return $zipPath;
    }

    private function uniqueName(string $name, array $usedNames): string
    {
        $candidate = $name;
        $counter = 1;
        while (in_array($candidate, $usedNames, true)) {
            $info = pathinfo($name);
            $candidate = $info['filename'].'_'.$counter.(! empty($info['extension']) ? '.'.$info['extension'] : '');
            $counter++;
        }

        return $candidate;
    }

    private function safeFilename(string $value): string
    {
        return preg_replace('/[^A-Za-z0-9_-]+/', '-', trim($value)) ?: 'RO';
    }
}
