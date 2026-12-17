<?php

namespace App\Domain\Employee\Actions;

use App\Domain\Employee\Models\EmployeeDocument;
use Illuminate\Support\Facades\Storage;

/**
 * Menghapus dokumen pegawai beserta berkas fisik dan metadata berkasnya.
 */
class DeleteEmployeeDocumentAction
{
    public function execute(int $documentId): void
    {
        $document = EmployeeDocument::with('file')->findOrFail($documentId);
        $file = $document->file;

        $document->delete();

        if ($file) {
            Storage::disk($file->storage_disk)->delete($file->storage_path);
            $file->delete();
        }
    }
}
