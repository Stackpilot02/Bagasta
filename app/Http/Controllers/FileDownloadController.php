<?php

namespace App\Http\Controllers;

use App\Domain\DocumentGenerator\Models\DocumentTemplate;
use App\Domain\Shared\Models\File;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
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
}
