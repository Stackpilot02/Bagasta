<?php

namespace Tests\Feature;

use App\Domain\Shared\Models\File;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class FileActionsComponentTest extends TestCase
{
    use RefreshDatabase;

    public function test_komponen_menampilkan_pratinjau_unduh_dan_salin_tautan(): void
    {
        $file = $this->file('application/pdf', 'pdf');

        $html = $this->blade('<x-portal.file-actions :file="$file" />', ['file' => $file]);

        $html->assertSee(route('files.preview', $file), false);
        $html->assertSee(route('files.download', $file), false);
        $html->assertSee('file-preview', false);
        $html->assertSee('Salin', false);
    }

    public function test_berkas_non_pratinjau_tidak_menampilkan_tombol_mata(): void
    {
        $file = $this->file('application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'docx');

        $html = $this->blade('<x-portal.file-actions :file="$file" />', ['file' => $file]);

        $html->assertDontSee('file-preview', false);
        $html->assertSee('Salin', false);
    }

    private function file(string $mime, string $extension): File
    {
        $user = User::factory()->create(['username' => 'uji-'.Str::lower(Str::random(8))]);

        return File::create([
            'uuid' => (string) Str::uuid(),
            'original_name' => 'berkas.'.$extension,
            'storage_disk' => 'local',
            'storage_path' => 'uji/berkas.'.$extension,
            'mime_type' => $mime,
            'extension' => $extension,
            'size_bytes' => 10,
            'uploaded_by' => $user->id,
            'source_module' => 'arsip',
            'visibility' => 'internal',
        ]);
    }
}
