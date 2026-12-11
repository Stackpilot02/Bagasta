<?php

namespace App\Domain\Performance\Actions;

use App\Domain\Performance\Models\PerformanceEntry;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class ExportPerformanceZipAction
{
    private ExportPerformanceWordAction $wordExporter;

    public function __construct(ExportPerformanceWordAction $wordExporter)
    {
        $this->wordExporter = $wordExporter;
    }

    public function execute(array $filters): string
    {
        $tempZipPath = tempnam(sys_get_temp_dir(), 'performance_');
        $zip = new ZipArchive;

        if ($zip->open($tempZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Gagal membuat file ZIP.');
        }

        $docxPath = $this->wordExporter->execute($filters);
        $docxFilename = sprintf(
            'Lembar_Kerja_TW%d_%d.docx',
            $filters['quarter'],
            $filters['year']
        );
        $zip->addFile($docxPath, $docxFilename);

        $entries = $this->getEvidenceFiles($filters);

        $usedNames = [];
        foreach ($entries as $entry) {
            foreach ($entry->evidences as $evidence) {
                $file = $evidence->file;

                if (! $file) {
                    continue;
                }

                $storagePath = $file->storage_path;

                if (Storage::disk('local')->exists($storagePath)) {
                    $originalName = $file->original_name;
                    $originalName = $this->getUniqueName($originalName, $usedNames);
                    $usedNames[] = $originalName;

                    $tempFile = sys_get_temp_dir().DIRECTORY_SEPARATOR.$originalName;
                    file_put_contents($tempFile, Storage::disk('local')->get($storagePath));
                    $zip->addFile($tempFile, 'bukti_dukung/'.$originalName);
                }
            }
        }

        $zip->close();

        @unlink($docxPath);
        foreach ($usedNames as $name) {
            @unlink(sys_get_temp_dir().DIRECTORY_SEPARATOR.$name);
        }

        return $tempZipPath;
    }

    private function getUniqueName(string $name, array $usedNames): string
    {
        $counter = 1;
        $newName = $name;
        while (in_array($newName, $usedNames)) {
            $pathInfo = pathinfo($name, PATHINFO_FILENAME);
            $extension = pathinfo($name, PATHINFO_EXTENSION);
            $newName = sprintf('%s_%d.%s', $pathInfo, $counter, $extension);
            $counter++;
        }

        return $newName;
    }

    private function getEvidenceFiles(array $filters)
    {
        return PerformanceEntry::with([
            'evidences.file',
        ])
            ->whereHas('period', function ($q) use ($filters) {
                $q->where('year', $filters['year'])
                    ->where('quarter', $filters['quarter']);

                if (isset($filters['team_leader_id'])) {
                    $q->where('team_leader_id', $filters['team_leader_id']);
                }
            })
            ->get();
    }
}
