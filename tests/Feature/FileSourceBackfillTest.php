<?php

namespace Tests\Feature;

use App\Domain\Archive\Models\Archive;
use App\Domain\Archive\Models\ArchiveCategory;
use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeDocument;
use App\Domain\Shared\Models\File;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class FileSourceBackfillTest extends TestCase
{
    use RefreshDatabase;

    public function test_perintah_mengisi_asal_berkas_dari_relasi(): void
    {
        $user = $this->user();
        $kategori = ArchiveCategory::create(['code' => 'UMUM', 'name' => 'Umum']);
        $pegawai = Employee::create([
            'nip' => '199001012020011001',
            'name' => 'Uji',
            'employment_status' => 'PNS',
            'is_active' => true,
        ]);

        $arsipFile = $this->file($user);
        $arsip = Archive::create([
            'archive_category_id' => $kategori->id,
            'title' => 'Arsip Uji',
            'file_id' => $arsipFile->id,
            'created_by' => $user->id,
        ]);

        $pegawaiFile = $this->file($user);
        EmployeeDocument::create([
            'employee_id' => $pegawai->id,
            'document_type' => 'SK',
            'file_id' => $pegawaiFile->id,
        ]);

        $this->artisan('files:backfill-source')->assertExitCode(0);

        $this->assertSame('arsip', $arsipFile->fresh()->source_module);
        $this->assertSame('Arsip › Umum', $arsipFile->fresh()->source_label);
        $this->assertSame('kepegawaian', $pegawaiFile->fresh()->source_module);
        $this->assertSame('restricted', $pegawaiFile->fresh()->visibility);
        $this->assertSame('arsip', $arsip->fresh()->file->source_module);
    }

    public function test_perintah_aman_dijalankan_dua_kali(): void
    {
        $file = $this->file($this->user());

        $this->artisan('files:backfill-source')->assertExitCode(0);
        $this->artisan('files:backfill-source')->assertExitCode(0);

        $this->assertNull($file->fresh()->source_module);
    }

    private function user(): User
    {
        return User::factory()->create(['username' => 'uji-'.Str::lower(Str::random(8))]);
    }

    private function file(User $user): File
    {
        return File::create([
            'uuid' => (string) Str::uuid(),
            'original_name' => 'uji.pdf',
            'storage_disk' => 'local',
            'storage_path' => 'uji/uji.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size_bytes' => 10,
            'uploaded_by' => $user->id,
        ]);
    }
}
