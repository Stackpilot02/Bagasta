<?php

namespace App\Http\Controllers;

use App\Domain\DocumentGenerator\Models\DocumentTemplate;
use App\Domain\Performance\Models\PerformanceEvidence;
use App\Domain\Performance\Models\PerformanceOutputEntryEvidence;
use App\Domain\Shared\Models\File;
use App\Domain\Shared\Models\ModuleDocument;
use App\Domain\Shared\Support\FileSource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileDownloadController extends Controller
{
    public function download(File $file): StreamedResponse
    {
        Gate::authorize('download', $file);

        if (! Storage::disk($file->storage_disk)->exists($file->storage_path)) {
            abort(404, 'File tidak ditemukan.');
        }

        return Storage::disk($file->storage_disk)->download($file->storage_path, $file->original_name);
    }

    public function preview(File $file): BinaryFileResponse
    {
        Gate::authorize('preview', $file);

        abort_unless(Storage::disk($file->storage_disk)->exists($file->storage_path), 404, 'File tidak ditemukan.');

        $mime = FileSource::resolvePreviewMime($file->mime_type, $file->extension, $file->original_name);
        abort_if($mime === null, 415, 'Jenis berkas ini tidak dapat dipratinjau.');

        $nama = str_replace(['"', "\r", "\n"], '', $file->original_name);

        return response()->file(Storage::disk($file->storage_disk)->path($file->storage_path), [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="'.$nama.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function documentTemplate(DocumentTemplate $template): StreamedResponse|RedirectResponse
    {
        abort_unless(
            auth()->user()->canAny(['generator.use', 'generator.manage', 'file.download']),
            403,
            'Akses ditolak.'
        );

        if (! $template->template_file_id) {
            abort_if(blank($template->external_url), 404, 'Dokumen tidak tersedia.');

            return redirect()->away($template->external_url);
        }

        $file = $template->templateFile;

        if (! $file || ! Storage::disk($file->storage_disk)->exists($file->storage_path)) {
            abort(404, 'File tidak ditemukan.');
        }

        return Storage::disk($file->storage_disk)->download($file->storage_path, $file->original_name);
    }

    public function moduleDocument(ModuleDocument $document): StreamedResponse|RedirectResponse
    {
        $document->loadMissing(['folder', 'file']);

        Gate::authorize('view', $document);

        if ($document->file_id) {
            Gate::authorize('download', $document);

            $file = $document->file;
            if (! $file || ! Storage::disk($file->storage_disk)->exists($file->storage_path)) {
                abort(404, 'File tidak ditemukan.');
            }

            return Storage::disk($file->storage_disk)->download($file->storage_path, $file->original_name);
        }

        abort_if(
            blank($document->external_url) || ! Str::startsWith(strtolower($document->external_url), ['http://', 'https://']),
            404,
            'Tautan dokumen tidak tersedia.'
        );

        return redirect()->away($document->external_url);
    }

    public function performanceEvidence(PerformanceEvidence $evidence): StreamedResponse
    {
        Gate::authorize('download', $evidence);

        $file = $evidence->file;

        if (! $file || ! Storage::disk('local')->exists($file->storage_path)) {
            abort(404, 'File tidak ditemukan.');
        }

        return Storage::disk('local')->download($file->storage_path, $file->original_name);
    }

    public function performanceOutputEvidence(PerformanceOutputEntryEvidence $evidence): StreamedResponse
    {
        Gate::authorize('download', $evidence);

        $evidence->loadMissing('file');
        $file = $evidence->file;

        if (! $file || ! Storage::disk($file->storage_disk)->exists($file->storage_path)) {
            abort(404, 'File tidak ditemukan.');
        }

        return Storage::disk($file->storage_disk)->download($file->storage_path, $file->original_name);
    }
}
