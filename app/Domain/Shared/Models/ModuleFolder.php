<?php

namespace App\Domain\Shared\Models;

use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class ModuleFolder extends Model
{
    // Daftar konfigurasi hak akses folder dokumen untuk 9 menu layanan aktif
    public const MODULES = [
        'kepegawaian' => [
            'label' => 'Kepegawaian',
            'view' => ['pegawai.view', 'pegawai.manage'],
            'manage' => ['pegawai.manage'],
        ],
        'keuangan' => [
            'label' => 'Keuangan',
            'view' => ['keuangan.view', 'keuangan.manage'],
            'manage' => ['keuangan.manage'],
        ],
        'kinerja' => [
            'label' => 'Kinerja Pegawai',
            'view' => ['kinerja.view_own', 'kinerja.view_all', 'kinerja.manage_master', 'kinerja.manage_entries'],
            'manage' => ['kinerja.manage_master', 'kinerja.manage_entries'],
        ],
        'bmn' => [
            'label' => 'BMN',
            'view' => ['bmn.view', 'bmn.manage'],
            'manage' => ['bmn.manage'],
        ],
        'perlengkapan' => [
            'label' => 'Perlengkapan & Rumah Tangga',
            'view' => ['perlengkapan.view', 'perlengkapan.manage'],
            'manage' => ['perlengkapan.manage'],
        ],
        'perencanaan_hukum' => [
            'label' => 'Perencanaan & Hukum',
            'view' => ['perencanaan_hukum.view', 'perencanaan_hukum.manage'],
            'manage' => ['perencanaan_hukum.manage'],
        ],
        'persuratan' => [
            'label' => 'Persuratan',
            'view' => ['persuratan.view', 'persuratan.manage'],
            'manage' => ['persuratan.manage'],
        ],
        'arsip' => [
            'label' => 'Arsip',
            'view' => ['arsip.view', 'arsip.upload', 'arsip.manage'],
            'manage' => ['arsip.manage'],
        ],
        'pengumuman' => [
            'label' => 'Pengumuman',
            'view' => ['pengumuman.view', 'pengumuman.manage'],
            'manage' => ['pengumuman.manage'],
        ],
    ];

    protected $guarded = [];

    public static function isValidModule(string $moduleKey): bool
    {
        return array_key_exists($moduleKey, self::MODULES);
    }

    public static function userCanView(?Authenticatable $user, string $moduleKey): bool
    {
        if (! $user instanceof User || ! self::isValidModule($moduleKey)) {
            return false;
        }

        return $user->hasAnyPermission(self::MODULES[$moduleKey]['view']);
    }

    public static function userCanManage(?Authenticatable $user, string $moduleKey): bool
    {
        if (! $user instanceof User || ! self::isValidModule($moduleKey)) {
            return false;
        }

        return $user->hasAnyPermission(self::MODULES[$moduleKey]['manage']);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ModuleDocument::class, 'module_folder_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Hapus folder beserta seluruh berkas fisik pada folder dan sub-folder.
     */
    public function deleteWithFiles(): void
    {
        $this->purgeNestedFiles();
        $this->delete();
    }

    private function purgeNestedFiles(): void
    {
        $this->loadMissing(['documents.file', 'children']);

        foreach ($this->documents as $document) {
            if ($document->file) {
                Storage::disk($document->file->storage_disk)->delete($document->file->storage_path);
                $document->file->delete();
            }
        }

        foreach ($this->children as $child) {
            $child->purgeNestedFiles();
        }
    }
}
