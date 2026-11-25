<?php

namespace App\Http\Controllers;

use App\Domain\DocumentGenerator\Models\DocumentTemplate;
use App\Domain\Shared\Models\File;
use App\Domain\Shared\Models\ModuleDocument;
use App\Domain\Shared\Models\ModuleFolder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileDownloadController extends Controller
{
    public function download(File $file): StreamedResponse
    {
        abort_unless(auth()->user()->hasPermissionTo('file.download'), 403, 'Akses ditolak.');

        if (! Storage::disk($file->storage_disk)->exists($file->storage_path)) {
            abort(404, 'File tidak ditemukan.');
        }

        return Storage::disk($file->storage_disk)->download($file->storage_path, $file->original_name);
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

        abort_unless(
            $document->folder && ModuleFolder::userCanView(auth()->user(), $document->folder->module_key),
            403,
            'Akses ditolak.'
        );

        if ($document->file_id) {
            abort_unless(auth()->user()->hasPermissionTo('file.download'), 403, 'Akses ditolak.');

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
}
