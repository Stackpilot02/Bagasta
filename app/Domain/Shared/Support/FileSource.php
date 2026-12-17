<?php

namespace App\Domain\Shared\Support;

use App\Domain\Shared\Models\File;
use App\Domain\Shared\Models\ModuleDocument;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Pusat aturan asal, visibilitas, dan pratinjau berkas.
 */
final class FileSource
{
    public const LABELS = [
        'arsip' => 'Arsip',
        'persuratan' => 'Persuratan',
        'pusat-dokumen' => 'Pusat Dokumen',
        'kepegawaian' => 'Kepegawaian',
        'keuangan' => 'Keuangan',
        'perencanaan_hukum' => 'Perencanaan & Hukum',
        'kinerja' => 'Kinerja Pegawai',
        'bmn' => 'BMN',
        'perlengkapan' => 'Perlengkapan & Rumah Tangga',
        'dokumentasi' => 'Dokumentasi',
        'pengumuman' => 'Pengumuman',
        'monitoring' => 'Monitoring',
        'lainnya' => 'Lainnya',
    ];

    /** Modul yang berkas transaksionalnya tidak masuk daftar Arsip; dokumen folder tetap masuk. */
    public const ARCHIVE_EXCLUDED = ['keuangan', 'kinerja'];

    /** Modul yang berkasnya hanya boleh dilihat Super Admin / Admin Kepegawaian. */
    public const RESTRICTED = ['kepegawaian'];

    private const PREVIEWABLE_MIMES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
    ];

    /** Pemetaan ekstensi cadangan bila MIME tidak terbaca sebagai PDF/gambar. */
    private const PREVIEWABLE_EXTENSIONS = [
        'pdf' => 'application/pdf',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
    ];

    public static function labelFor(string $module, ?string $detail = null): string
    {
        $label = self::LABELS[$module] ?? self::LABELS['lainnya'];

        if ($detail === null || trim($detail) === '') {
            return $label;
        }

        return $label.' › '.trim($detail);
    }

    public static function visibilityFor(string $module): string
    {
        return in_array($module, self::RESTRICTED, true) ? 'restricted' : 'internal';
    }

    /**
     * Query berkas yang tampil di menu Arsip > Semua Berkas untuk pengguna tertentu.
     * Dipakai bersama oleh daftar berkas dan kartu "Arsip Digital" di dashboard
     * agar angka kartu selalu sama dengan isi menu Arsip.
     */
    public static function archiveFilesQuery(?Authenticatable $user): Builder
    {
        $query = File::query()
            ->whereNotNull('source_module')
            // Berkas transaksi keuangan/kinerja hanya tampil bila terdaftar sebagai dokumen folder.
            ->where(function (Builder $q) {
                $q->whereNotIn('source_module', self::ARCHIVE_EXCLUDED)
                    ->orWhereIn('id', ModuleDocument::query()->whereNotNull('file_id')->select('file_id'));
            });

        if (! $user instanceof User || (! $user->hasRole('Super Admin') && ! $user->hasPermissionTo('pegawai.manage'))) {
            $query->where('visibility', '!=', 'restricted')
                ->whereNotIn('source_module', self::RESTRICTED);
        }

        return $query;
    }

    /**
     * MIME yang aman ditampilkan inline, atau null bila berkas tidak bisa dipratinjau.
     * Memakai ekstensi/nama sebagai cadangan karena sebagian berkas lama tersimpan
     * dengan MIME generik (application/octet-stream) padahal isinya PDF/gambar.
     */
    public static function resolvePreviewMime(?string $mime, ?string $extension = null, ?string $originalName = null): ?string
    {
        $mime = strtolower(trim((string) $mime));

        if ($mime !== '' && in_array($mime, self::PREVIEWABLE_MIMES, true)) {
            return $mime;
        }

        $ext = strtolower(trim((string) $extension));

        if ($ext === '' && $originalName !== null) {
            $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        }

        return self::PREVIEWABLE_EXTENSIONS[$ext] ?? null;
    }

    public static function isPreviewable(?string $mime, ?string $extension = null, ?string $originalName = null): bool
    {
        return self::resolvePreviewMime($mime, $extension, $originalName) !== null;
    }

    public static function canView(?Authenticatable $user, File $file): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        if ($file->visibility !== 'restricted' && ! in_array($file->source_module, self::RESTRICTED, true)) {
            return true;
        }

        return $user->hasRole('Super Admin') || $user->hasPermissionTo('pegawai.manage');
    }
}
