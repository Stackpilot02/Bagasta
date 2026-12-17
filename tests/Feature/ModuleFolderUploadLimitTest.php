<?php

namespace Tests\Feature;

use App\Domain\Shared\Models\ModuleDocument;
use App\Domain\Shared\Models\ModuleFolder;
use App\Livewire\Portal\Shared\ModuleFolderManager;
use App\Models\User;
use Database\Seeders\ModuleFolderSeeder;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Livewire;
use Tests\TestCase;

class ModuleFolderUploadLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_aturan_unggah_sementara_livewire_menerima_berkas_sampai_25_mb(): void
    {
        $rules = FileUploadConfiguration::rules();

        $this->assertTrue(Validator::make(
            ['files' => [UploadedFile::fake()->create('sertifikat-20mb.pdf', 20000, 'application/pdf')]],
            ['files.*' => $rules],
        )->passes());

        $this->assertTrue(Validator::make(
            ['files' => [UploadedFile::fake()->create('sertifikat-25mb.pdf', 25600, 'application/pdf')]],
            ['files.*' => $rules],
        )->passes());
    }

    public function test_berkas_lebih_dari_25_mb_ditolak_dengan_pesan_yang_jelas(): void
    {
        Storage::fake('local');
        $this->seed([RbacSeeder::class, ModuleFolderSeeder::class]);

        $admin = User::factory()->create(['username' => 'admin_bmn_oversize']);
        $admin->assignRole('Admin BMN');

        $folder = ModuleFolder::where('module_key', 'bmn')
            ->where('name', 'Sertifikat Tanah Kantor dan Rumah Dinas')
            ->firstOrFail();

        $component = Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->call('enterFolder', $folder->id)
            ->call('openUploadDocument')
            ->set('fileUploads', [UploadedFile::fake()->create('sertifikat-besar.pdf', 25601, 'application/pdf')]);

        $component
            ->assertHasErrors('fileUploads.0')
            ->assertSee('Ukuran berkas melebihi batas maksimal (25600 KB).');

        $this->assertSame(0, ModuleDocument::where('module_folder_id', $folder->id)->count());
    }

    public function test_tipe_berkas_tidak_didukung_ditolak_dengan_pesan_bahasa_indonesia(): void
    {
        Storage::fake('local');
        $this->seed([RbacSeeder::class, ModuleFolderSeeder::class]);

        $admin = User::factory()->create(['username' => 'admin_bmn_mime']);
        $admin->assignRole('Admin BMN');

        $folder = ModuleFolder::where('module_key', 'bmn')
            ->where('name', 'Sertifikat Tanah Kantor dan Rumah Dinas')
            ->firstOrFail();

        $component = Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->call('enterFolder', $folder->id)
            ->call('openUploadDocument')
            ->set('fileUploads', [UploadedFile::fake()->create('catatan.txt', 10, 'text/plain')]);

        $component
            ->call('saveDocument')
            ->assertHasErrors('fileUploads.0')
            ->assertSee('Tipe berkas tidak didukung. Gunakan PDF, Word, Excel, PPT, gambar, atau ZIP.');

        $this->assertSame(0, ModuleDocument::where('module_folder_id', $folder->id)->count());
    }

    public function test_pesan_gagal_unggah_menggunakan_bahasa_indonesia(): void
    {
        $this->assertSame(
            'Berkas gagal diunggah. Pastikan ukuran tiap berkas maksimal 25 MB dan total berkas dalam satu kali unggah tidak melebihi batas server.',
            trans('validation.uploaded'),
        );
    }

    public function test_pesan_ukuran_mengikuti_batas_rule_yang_berbeda(): void
    {
        $this->assertSame(
            'Ukuran berkas melebihi batas maksimal (10240 KB).',
            trans('validation.max.file', ['attribute' => 'berkas', 'max' => 10240]),
        );
    }

    public function test_upload_dokumen_ke_folder_sertifikat_tanah_kantor_dan_rumah_dinas(): void
    {
        Storage::fake('local');
        $this->seed([RbacSeeder::class, ModuleFolderSeeder::class]);

        $admin = User::factory()->create(['username' => 'admin_bmn_sertifikat']);
        $admin->assignRole('Admin BMN');

        $folder = ModuleFolder::where('module_key', 'bmn')
            ->where('name', 'Sertifikat Tanah Kantor dan Rumah Dinas')
            ->firstOrFail();

        Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->call('enterFolder', $folder->id)
            ->call('openUploadDocument')
            ->set('fileUploads', [UploadedFile::fake()->create('Sertifikat Tanah Kantor.pdf', 1024, 'application/pdf')])
            ->set('documentTitle', '')
            ->call('saveDocument')
            ->assertHasNoErrors();

        $this->assertSame(1, ModuleDocument::where('module_folder_id', $folder->id)->count());
        $this->assertSame(1, count(Storage::disk('local')->allFiles('module-documents/bmn')));
    }
}
