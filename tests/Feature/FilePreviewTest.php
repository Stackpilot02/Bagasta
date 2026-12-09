<?php

namespace Tests\Feature;

use App\Domain\Shared\Models\File;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class FilePreviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
        Storage::fake('local');
    }

    public function test_pdf_ditampilkan_inline(): void
    {
        $user = $this->user('Pegawai');
        $file = $this->file('application/pdf', 'pdf');

        $response = $this->actingAs($user)->get(route('files.preview', $file));

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('inline', $response->headers->get('Content-Disposition'));
    }

    public function test_berkas_word_ditolak_415(): void
    {
        $user = $this->user('Pegawai');
        $file = $this->file('application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'docx');

        $this->actingAs($user)->get(route('files.preview', $file))->assertStatus(415);
    }

    public function test_pdf_dengan_mime_generik_tetap_ditampilkan_inline(): void
    {
        $user = $this->user('Pegawai');
        $file = $this->file('application/octet-stream', 'pdf');

        $response = $this->actingAs($user)->get(route('files.preview', $file));

        $response->assertOk();
        $this->assertStringStartsWith('application/pdf', (string) $response->headers->get('Content-Type'));
    }

    public function test_berkas_kepegawaian_ditolak_untuk_pegawai_biasa(): void
    {
        $file = $this->file('application/pdf', 'pdf', [
            'source_module' => 'kepegawaian',
            'visibility' => 'restricted',
        ]);

        $this->actingAs($this->user('Pegawai'))->get(route('files.preview', $file))->assertForbidden();
        $this->actingAs($this->user('Super Admin'))->get(route('files.preview', $file))->assertOk();
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $file = $this->file('application/pdf', 'pdf');

        $this->get(route('files.preview', $file))->assertRedirect(route('login'));
    }

    private function user(string $role): User
    {
        $user = User::factory()->create(['username' => 'peran-'.Str::lower(Str::random(8))]);
        $user->assignRole($role);

        return $user;
    }

    private function file(string $mime, string $extension, array $overrides = []): File
    {
        $uploader = User::factory()->create(['username' => 'unggah-'.Str::lower(Str::random(8))]);
        Storage::disk('local')->put('uji/berkas.'.$extension, '%PDF-1.4 dummy');

        return File::create(array_merge([
            'uuid' => (string) Str::uuid(),
            'original_name' => 'berkas "uji" café.'.$extension,
            'storage_disk' => 'local',
            'storage_path' => 'uji/berkas.'.$extension,
            'mime_type' => $mime,
            'extension' => $extension,
            'size_bytes' => 12,
            'uploaded_by' => $uploader->id,
            'source_module' => 'arsip',
            'visibility' => 'internal',
        ], $overrides));
    }
}
