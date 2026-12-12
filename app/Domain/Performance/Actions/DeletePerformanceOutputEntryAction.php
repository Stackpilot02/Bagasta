<?php

namespace App\Domain\Performance\Actions;

use App\Domain\Performance\Models\PerformanceOutputEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Menghapus satu baris isian RO beserta berkas bukti miliknya.
 */
class DeletePerformanceOutputEntryAction
{
    public function execute(PerformanceOutputEntry $entry): void
    {
        DB::transaction(function () use ($entry) {
            $entry->loadMissing('evidences.file');

            foreach ($entry->evidences as $evidence) {
                if (! $evidence->file) {
                    $evidence->delete();

                    continue;
                }

                if (Storage::disk($evidence->file->storage_disk)->exists($evidence->file->storage_path)) {
                    Storage::disk($evidence->file->storage_disk)->delete($evidence->file->storage_path);
                }

                $file = $evidence->file;
                $evidence->delete();
                $file->delete();
            }

            $entry->delete();
        });
    }
}
