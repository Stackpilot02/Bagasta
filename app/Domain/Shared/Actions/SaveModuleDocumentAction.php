<?php

namespace App\Domain\Shared\Actions;

use App\Domain\Monitoring\Models\MonitoringEntry;
use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Shared\Models\ModuleDocument;
use App\Domain\Shared\Models\ModuleFolder;
use App\Domain\Shared\Support\FileSource;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Menyimpan dokumen folder modul (tunggal, banyak berkas, atau tautan eksternal)
 * beserta sinkronisasi entri monitoring JP untuk folder yang termonitor.
 */
class SaveModuleDocumentAction
{
    public function __construct(private readonly StoreFile $storeFile)
    {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data, ?int $editingDocumentId = null): ModuleDocument
    {
        $moduleKey = (string) $data['module_key'];
        $folderId = (int) $data['module_folder_id'];
        $externalUrl = ($data['external_url'] ?? null) ?: null;
        $description = ($data['description'] ?? null) ?: null;
        $tags = $data['tags'] ?? [];
        $jpValues = $data['jp_values'] ?? [];
        $createdBy = $data['created_by'] ?? auth()->id();
        $folderLabel = FileSource::labelFor($moduleKey, $this->folderLabel($moduleKey, $folderId));

        if ($editingDocumentId !== null) {
            return $this->update(
                $editingDocumentId,
                $moduleKey,
                $folderId,
                $folderLabel,
                (string) ($data['title'] ?? ''),
                $description,
                $externalUrl,
                array_values($data['files'] ?? []),
                $tags,
                $jpValues,
                $createdBy,
            );
        }

        return $this->create(
            $moduleKey,
            $folderId,
            $folderLabel,
            (string) ($data['title'] ?? ''),
            $description,
            $externalUrl,
            array_values($data['files'] ?? []),
            $tags,
            $jpValues,
            $createdBy,
        );
    }

    /**
     * @param  array<int, UploadedFile>  $files
     * @param  array<string, mixed>  $tags
     * @param  array<int|string, mixed>  $jpValues
     */
    private function create(
        string $moduleKey,
        int $folderId,
        string $folderLabel,
        string $title,
        ?string $description,
        ?string $externalUrl,
        array $files,
        array $tags,
        array $jpValues,
        ?int $createdBy,
    ): ModuleDocument {
        $isMulti = count($files) > 1;

        if ($files === []) {
            return DB::transaction(function () use ($folderId, $title, $description, $externalUrl, $tags, $jpValues, $createdBy) {
                $document = ModuleDocument::create([
                    'module_folder_id' => $folderId,
                    'title' => trim($title),
                    'description' => $description,
                    'external_url' => $externalUrl,
                    'file_id' => null,
                    'created_by' => $createdBy,
                    ...$tags,
                ]);
                $this->syncDocumentJpEntries($document, $jpValues, $createdBy);

                return $document;
            });
        }

        $storedFiles = [];

        try {
            return DB::transaction(function () use ($moduleKey, $folderId, $folderLabel, $title, $description, $externalUrl, $files, $isMulti, $tags, $jpValues, $createdBy, &$storedFiles) {
                $saved = null;

                foreach ($files as $file) {
                    $stored = $this->storeFile->handle(
                        $file,
                        'module-documents/'.$moduleKey,
                        $moduleKey,
                        $folderLabel,
                        $isMulti ? null : $externalUrl,
                        $createdBy,
                    );
                    $storedFiles[] = $stored;

                    $documentTitle = $isMulti
                        ? $this->autoDocumentTitle($file)
                        : (trim($title) !== '' ? trim($title) : $this->autoDocumentTitle($file));

                    $saved = ModuleDocument::create([
                        'module_folder_id' => $folderId,
                        'title' => $documentTitle,
                        'description' => $description,
                        'external_url' => $isMulti ? null : $externalUrl,
                        'file_id' => $stored->id,
                        'created_by' => $createdBy,
                        ...$tags,
                    ]);
                    $this->syncDocumentJpEntries($saved, $jpValues, $createdBy);
                }

                return $saved;
            });
        } catch (\Throwable $exception) {
            // Record File sudah di-rollback; hapus berkas fisik yang sempat tersimpan.
            foreach ($storedFiles as $stored) {
                Storage::disk($stored->storage_disk)->delete($stored->storage_path);
            }

            throw $exception;
        }
    }

    /**
     * @param  array<int, UploadedFile>  $files
     * @param  array<string, mixed>  $tags
     * @param  array<int|string, mixed>  $jpValues
     */
    private function update(
        int $documentId,
        string $moduleKey,
        int $folderId,
        string $folderLabel,
        string $title,
        ?string $description,
        ?string $externalUrl,
        array $files,
        array $tags,
        array $jpValues,
        ?int $createdBy,
    ): ModuleDocument {
        $document = ModuleDocument::query()
            ->whereHas('folder', fn ($query) => $query->where('module_key', $moduleKey))
            ->findOrFail($documentId);

        $oldFile = $document->file;
        $newFileModel = null;

        if ($files !== []) {
            $newFileModel = $this->storeFile->handle(
                $files[0],
                'module-documents/'.$moduleKey,
                $moduleKey,
                $folderLabel,
                $externalUrl,
                $createdBy,
            );
        }

        try {
            DB::transaction(function () use ($document, $folderId, $title, $description, $externalUrl, $newFileModel, $oldFile, $tags, $jpValues, $createdBy) {
                $document->update([
                    'module_folder_id' => $folderId,
                    'title' => trim($title) !== '' ? trim($title) : $document->title,
                    'description' => $description,
                    'external_url' => $externalUrl,
                    'file_id' => $newFileModel ? $newFileModel->id : $document->file_id,
                    ...$tags,
                ]);

                // Tanpa berkas baru, perbarui tautan pada berkas lama agar metadata tetap sinkron.
                if (! $newFileModel && $oldFile) {
                    $oldFile->update(['external_url' => $externalUrl]);
                }

                // Sinkronisasi entri JP harus satu transaksi dengan perubahan dokumen agar tidak ada data parsial.
                $this->syncDocumentJpEntries($document, $jpValues, $createdBy);
            });
        } catch (\Throwable $exception) {
            if ($newFileModel) {
                Storage::disk($newFileModel->storage_disk)->delete($newFileModel->storage_path);
                $newFileModel->delete();
            }

            throw $exception;
        }

        if ($newFileModel && $oldFile && $oldFile->id !== $newFileModel->id) {
            Storage::disk($oldFile->storage_disk)->delete($oldFile->storage_path);
            $oldFile->delete();
        }

        return $document;
    }

    /**
     * Judul dokumen otomatis dari nama berkas tanpa ekstensi.
     */
    public function autoDocumentTitle(UploadedFile $file): string
    {
        $name = trim(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));

        return mb_substr($name !== '' ? $name : 'Dokumen', 0, 255);
    }

    private function folderLabel(string $moduleKey, int $folderId): ?string
    {
        $names = [];
        $cursor = ModuleFolder::query()
            ->where('module_key', $moduleKey)
            ->find($folderId);
        $guard = 0;

        while ($cursor && $guard < 20) {
            array_unshift($names, $cursor->name);
            $cursor = $cursor->parent_id
                ? ModuleFolder::query()->where('module_key', $moduleKey)->find($cursor->parent_id)
                : null;
            $guard++;
        }

        return $names === [] ? null : implode(' / ', $names);
    }

    /**
     * Item monitoring numerik aktif yang folder sumbernya mencakup folder tujuan.
     *
     * @return Collection<int, MonitoringItem>
     */
    private function numericMonitoringItemsForFolder(int $folderId): Collection
    {
        return MonitoringItem::query()
            ->active()
            ->where('type', MonitoringItem::TYPE_NUMERIC)
            ->whereNotNull('source_folder_id')
            ->orderBy('sort_order')
            ->get()
            ->filter(fn (MonitoringItem $item) => in_array($folderId, $item->folderIds(), true))
            ->values();
    }

    /**
     * Sinkronkan entri JP terverifikasi yang tertaut ke dokumen pada folder item numerik.
     *
     * @param  array<int|string, mixed>  $jpValues
     */
    private function syncDocumentJpEntries(ModuleDocument $document, array $jpValues, ?int $recordedBy): void
    {
        $items = $this->numericMonitoringItemsForFolder((int) $document->module_folder_id);
        $itemIds = $items->pluck('id')->map(fn ($id) => (int) $id)->all();

        // Hapus entri untuk item yang tidak lagi terkait (mis. dokumen dipindah keluar folder JP).
        MonitoringEntry::query()
            ->where('module_document_id', $document->id)
            ->when($itemIds !== [], fn ($query) => $query->whereNotIn('monitoring_item_id', $itemIds))
            ->delete();

        foreach ($items as $item) {
            $value = (float) ($jpValues[$item->id] ?? 0);
            if ($value < 0.01) {
                continue;
            }

            MonitoringEntry::updateOrCreate(
                [
                    'module_document_id' => $document->id,
                    'monitoring_item_id' => $item->id,
                ],
                [
                    'employee_id' => $document->employee_id,
                    'period_year' => $document->period_year,
                    'period_month' => $document->period_month,
                    'title' => $document->title,
                    'value' => $value,
                    'source' => 'document',
                    'recorded_by' => $recordedBy,
                ],
            );
        }
    }
}
