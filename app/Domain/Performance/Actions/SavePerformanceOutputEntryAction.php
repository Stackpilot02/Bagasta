<?php

namespace App\Domain\Performance\Actions;

use App\Domain\Performance\Models\PerformanceOutputEntry;
use App\Domain\Performance\Models\PerformancePeriodOutput;
use App\Domain\Performance\Support\PerformanceOutputEntryType;
use App\Domain\Shared\Actions\StoreFile;
use App\Domain\Shared\Support\FileSource;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Menyimpan satu baris isian pada RO beserta bukti dukung miliknya.
 */
class SavePerformanceOutputEntryAction
{
    /**
     * @param  array<int, UploadedFile>  $evidenceFiles
     */
    public function execute(
        PerformancePeriodOutput $periodOutput,
        string $type,
        string $content,
        array $evidenceFiles = [],
        ?int $userId = null,
        ?int $entryId = null,
    ): PerformanceOutputEntry {
        PerformanceOutputEntryType::assertValid($type);

        $content = trim($content);

        if ($content === '') {
            throw new InvalidArgumentException('Isi baris kinerja wajib diisi.');
        }

        $entry = null;

        if ($entryId !== null) {
            $entry = PerformanceOutputEntry::query()
                ->whereKey($entryId)
                ->where('performance_period_output_id', $periodOutput->id)
                ->first();

            if (! $entry) {
                throw new InvalidArgumentException('Baris kinerja tidak ditemukan pada RO tersebut.');
            }
        }

        return DB::transaction(function () use ($periodOutput, $type, $content, $evidenceFiles, $userId, $entry) {
            if (! $entry) {
                $entry = new PerformanceOutputEntry([
                    'performance_period_output_id' => $periodOutput->id,
                    'sort_order' => (int) PerformanceOutputEntry::query()
                        ->where('performance_period_output_id', $periodOutput->id)
                        ->where('type', $type)
                        ->max('sort_order') + 1,
                ]);
            }

            $entry->type = $type;
            $entry->content = $content;
            $entry->save();

            if (! empty($evidenceFiles)) {
                $sort = (int) $entry->evidences()->max('sort_order') + 1;

                foreach ($evidenceFiles as $file) {
                    $fileModel = app(StoreFile::class)->handle(
                        $file,
                        'performance-evidence',
                        'kinerja',
                        FileSource::labelFor('kinerja', 'Bukti Dukung'),
                        null,
                        $userId ?? auth()->id(),
                    );

                    $entry->evidences()->create([
                        'file_id' => $fileModel->id,
                        'title' => $file->getClientOriginalName(),
                        'sort_order' => $sort++,
                    ]);
                }
            }

            return $entry->fresh(['evidences.file']);
        });
    }
}
