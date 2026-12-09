<?php

namespace Tests\Feature;

use App\Domain\Shared\Models\File;
use App\Domain\Shared\Support\FileSource;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class FileSourceTest extends TestCase
{
    use RefreshDatabase;

    private function file(array $overrides = []): File
    {
        $uploader = User::factory()->create(['username' => 'unggah-'.Str::lower(Str::random(8))]);

        return File::create(array_merge([
            'uuid' => (string) Str::uuid(),
            'original_name' => 'dokumen.pdf',
            'storage_disk' => 'local',
            'storage_path' => 'uji/dokumen.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size_bytes' => 10,
            'uploaded_by' => $uploader->id,
            'source_module' => 'arsip',
            'visibility' => 'internal',
        ], $overrides));
    }

    private function userDengan(string $role): User
    {
        $this->seed(RbacSeeder::class);
        $user = User::factory()->create(['username' => 'peran-'.Str::lower(Str::random(8))]);
        $user->assignRole($role);

        return $user;
    }

    public function test_berkas_internal_bisa_dilihat_pegawai_biasa(): void
    {
        $pegawai = $this->userDengan('Pegawai');

        $this->assertTrue(FileSource::canView($pegawai, $this->file()));
    }

    public function test_berkas_kepegawaian_hanya_untuk_super_admin_dan_admin_kepegawaian(): void
    {
        $berkas = $this->file(['source_module' => 'kepegawaian', 'visibility' => 'restricted']);

        $this->assertFalse(FileSource::canView($this->userDengan('Pegawai'), $berkas));
        $this->assertFalse(FileSource::canView($this->userDengan('Pimpinan'), $berkas));
        $this->assertTrue(FileSource::canView($this->userDengan('Super Admin'), $berkas));
        $this->assertTrue(FileSource::canView($this->userDengan('Admin Kepegawaian'), $berkas));
    }

    public function test_hanya_pdf_dan_gambar_yang_bisa_dipratinjau(): void
    {
        $this->assertTrue(FileSource::isPreviewable('application/pdf'));
        $this->assertTrue(FileSource::isPreviewable('image/png'));
        $this->assertFalse(FileSource::isPreviewable('application/vnd.openxmlformats-officedocument.wordprocessingml.document'));
        $this->assertFalse(FileSource::isPreviewable('application/zip'));
    }

    public function test_mime_generik_memakai_ekstensi_sebagai_cadangan_pratinjau(): void
    {
        $this->assertSame('application/pdf', FileSource::resolvePreviewMime('application/octet-stream', 'pdf'));
        $this->assertSame('image/jpeg', FileSource::resolvePreviewMime('', 'jpg'));
        $this->assertSame('application/pdf', FileSource::resolvePreviewMime(null, null, 'surat.pdf'));
        $this->assertNull(FileSource::resolvePreviewMime('application/octet-stream', 'docx'));
    }
}
