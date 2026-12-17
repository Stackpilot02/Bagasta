<?php

namespace App\Domain\Employee\Actions;

use App\Domain\Employee\Models\EmployeeDocument;
use App\Domain\Shared\Actions\StoreFile;
use App\Domain\Shared\Support\FileSource;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

/**
 * Menyimpan dokumen pegawai baru atau memperbarui metadata dokumen yang ada.
 */
class SaveEmployeeDocumentAction
{
    public function __construct(private readonly StoreFile $storeFile)
    {
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function execute(
        array $metadata,
        ?UploadedFile $file = null,
        ?int $editingId = null,
        ?int $employeeId = null,
        ?string $externalUrl = null,
        ?int $userId = null,
    ): EmployeeDocument {
        if ($editingId !== null) {
            // Edit metadata saja; berkas lama tidak diganti agar dokumen yang sudah diunggah tetap utuh.
            $document = EmployeeDocument::query()
                ->when($employeeId !== null, fn ($query) => $query->where('employee_id', $employeeId))
                ->findOrFail($editingId);
            $document->update($metadata);

            return $document;
        }

        if ($file === null) {
            throw new InvalidArgumentException('Berkas dokumen wajib diunggah untuk dokumen baru.');
        }

        if ($employeeId === null) {
            throw new InvalidArgumentException('Pegawai pemilik dokumen wajib diisi.');
        }

        $stored = $this->storeFile->handle(
            $file,
            'employee-documents',
            'kepegawaian',
            FileSource::labelFor('kepegawaian', 'Dokumen Pegawai'),
            $externalUrl ?: null,
            $userId,
        );

        return EmployeeDocument::create([
            'employee_id' => $employeeId,
            ...$metadata,
            'file_id' => $stored->id,
        ]);
    }
}
