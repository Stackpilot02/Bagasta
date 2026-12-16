<?php

namespace App\Domain\Shared\Actions;

use App\Domain\Shared\Models\File;
use App\Domain\Shared\Support\FileSource;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Menyimpan berkas unggahan beserta metadata asal dan visibilitasnya.
 */
class StoreFile
{
    public function handle(
        UploadedFile $upload,
        string $directory,
        string $sourceModule,
        ?string $sourceLabel = null,
        ?string $externalUrl = null,
        ?int $uploadedBy = null,
    ): File {
        $storagePath = $upload->store($directory, 'local');

        try {
            return File::create([
                'uuid' => (string) Str::uuid(),
                'original_name' => $upload->getClientOriginalName(),
                'storage_disk' => 'local',
                'storage_path' => $storagePath,
                'mime_type' => $upload->getMimeType() ?? 'application/octet-stream',
                'extension' => strtolower($upload->getClientOriginalExtension()),
                'size_bytes' => $upload->getSize() ?? 0,
                'uploaded_by' => $uploadedBy ?? auth()->id(),
                'source_module' => $sourceModule,
                'source_label' => $sourceLabel ?? FileSource::labelFor($sourceModule),
                'visibility' => FileSource::visibilityFor($sourceModule),
                'external_url' => $externalUrl ?: null,
            ]);
        } catch (\Throwable $exception) {
            // Jangan tinggalkan berkas fisik orphan bila pencatatan metadata gagal.
            Storage::disk('local')->delete($storagePath);

            throw $exception;
        }
    }
}
