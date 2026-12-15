<?php

namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Shared\Models\File;
use App\Domain\Shared\Models\ModuleDocument;
use App\Domain\Shared\Models\ModuleFolder;
use App\Livewire\Portal\Shared\ModuleFolderManager;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class ModuleFolderFacetedTest extends TestCase
{
    use RefreshDatabase;

    private function admin(string $username = 'admin_faceted'): User
    {
        $this->seed(RbacSeeder::class);
        $user = User::factory()->create(['username' => $username]);
        $user->assignRole('Admin BMN');

        return $user;
    }

    private function folder(string $moduleKey, string $name, ?int $parentId = null): ModuleFolder
    {
        return ModuleFolder::create([
            'module_key' => $moduleKey,
            'parent_id' => $parentId,
            'name' => $name,
        ]);
    }

    private function file(User $user, string $name, string $extension): File
    {
        return File::create([
            'uuid' => (string) Str::uuid(),
            'original_name' => $name,
            'storage_disk' => 'local',
            'storage_path' => 'module-documents/uji/'.$name,
            'mime_type' => 'application/octet-stream',
            'extension' => $extension,
            'size_bytes' => 100,
            'uploaded_by' => $user->id,
        ]);
    }

    private function document(ModuleFolder $folder, string $title, array $attributes = []): ModuleDocument
    {
        return ModuleDocument::create(array_merge([
            'module_folder_id' => $folder->id,
            'title' => $title,
        ], $attributes));
    }

    public function test_mode_dokumen_menampilkan_semua_dokumen_lintas_folder_dengan_path_dan_facet(): void
    {
        $admin = $this->admin();
        $induk = $this->folder('bmn', 'Dokumen Lelang');
        $anak = $this->folder('bmn', '2026', $induk->id);
        $lain = $this->folder('bmn', 'Sertifikat');

        $this->document($anak, 'Dokumen Anak', ['created_by' => $admin->id]);
        $this->document($lain, 'Dokumen Sertifikat', ['created_by' => $admin->id]);

        Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->assertSee('Dokumen Anak')
            ->assertSee('Dokumen Sertifikat')
            ->assertSee('Dokumen Lelang › 2026')
            ->assertSee('Kategori Folder')
            ->assertSee('Tahun Periode')
            ->assertSee('Tipe Berkas')
            ->assertSee('Pengunggah')
            ->assertSee('Menampilkan 2 dari 2 dokumen')
            ->assertSee('Kelola Folder')
            ->assertSee('Upload Dokumen');
    }

    public function test_filter_folder_induk_pencarian_dan_reset_filter(): void
    {
        $admin = $this->admin();
        $induk = $this->folder('bmn', 'Dokumen Lelang');
        $anak = $this->folder('bmn', '2026', $induk->id);
        $lain = $this->folder('bmn', 'Sertifikat');

        $this->document($anak, 'Dokumen Anak', ['created_by' => $admin->id]);
        $this->document($lain, 'Dokumen Lain', ['created_by' => $admin->id]);

        $component = Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->assertSee('Dokumen Anak')
            ->assertSee('Dokumen Lain')
            ->call('enterFolder', $induk->id)
            ->assertSet('currentFolderId', $induk->id)
            ->assertSee('Dokumen Anak')
            ->assertDontSee('Dokumen Lain')
            ->assertSee('Hapus semua')
            ->set('search', 'Anak')
            ->assertSee('Dokumen Anak')
            ->set('search', 'tidak-ada-judul')
            ->assertSee('Tidak ada dokumen yang cocok dengan filter.')
            ->call('clearFilters')
            ->assertSet('search', '')
            ->assertSet('currentFolderId', null)
            ->assertSee('Dokumen Anak')
            ->assertSee('Dokumen Lain');

        $this->assertNotNull($component);
    }

    public function test_filter_tahun_pegawai_tipe_pengunggah_digabung(): void
    {
        $admin = $this->admin();
        $userLain = User::factory()->create(['username' => 'pengunggah_lain', 'name' => 'Pengunggah Lain']);
        $pegawai = Employee::create([
            'nip' => '199001012020011051',
            'name' => 'Pegawai Tagged',
            'employment_status' => 'PNS',
            'is_active' => true,
        ]);
        $folder = $this->folder('bmn', 'Dokumen Lelang');
        $pdf = $this->file($admin, 'bukti.pdf', 'pdf');

        $this->document($folder, 'Dokumen Tagged', [
            'period_year' => 2026,
            'period_month' => 12,
            'employee_id' => $pegawai->id,
            'file_id' => $pdf->id,
            'created_by' => $admin->id,
        ]);
        $this->document($folder, 'Tautan Luar', [
            'external_url' => 'https://contoh.go.id/tautan',
            'created_by' => $userLain->id,
        ]);

        Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->assertSee('Dokumen Tagged')
            ->assertSee('Tautan Luar')
            ->assertSee('Pegawai')
            ->set('yearFilter', 2026)
            ->assertSee('Dokumen Tagged')
            ->assertDontSee('Tautan Luar')
            ->set('employeeFilter', $pegawai->id)
            ->assertSee('Dokumen Tagged')
            ->set('typeFilter', 'pdf')
            ->assertSee('Dokumen Tagged')
            ->set('uploaderFilter', $admin->id)
            ->assertSee('Dokumen Tagged')
            ->set('typeFilter', 'link')
            ->assertDontSee('Dokumen Tagged')
            ->assertSee('Tidak ada dokumen yang cocok dengan filter.')
            ->call('clearFilters')
            ->assertSet('yearFilter', null)
            ->assertSet('employeeFilter', null)
            ->assertSet('typeFilter', '')
            ->assertSet('uploaderFilter', null)
            ->assertSee('Dokumen Tagged')
            ->assertSee('Tautan Luar');
    }

    public function test_pagination_mereset_halaman_saat_filter_berubah(): void
    {
        $admin = $this->admin();
        $folder = $this->folder('bmn', 'Dokumen Lelang');

        for ($i = 1; $i <= 25; $i++) {
            $this->document($folder, 'Dokumen '.str_pad((string) $i, 2, '0', STR_PAD_LEFT), [
                'period_year' => 2026,
                'created_by' => $admin->id,
            ]);
        }

        Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->assertSee('Dokumen 25')
            ->assertDontSee('Dokumen 01')
            ->call('gotoPage', 2)
            ->assertSee('Dokumen 05')
            ->assertDontSee('Dokumen 25')
            ->set('yearFilter', 2026)
            ->assertSee('Dokumen 25')
            ->assertDontSee('Dokumen 05');
    }

    public function test_folder_kosong_tetap_dirender_dalam_grup_terlipat(): void
    {
        $admin = $this->admin();
        $kosong = $this->folder('bmn', 'Folder Masih Kosong');
        $isi = $this->folder('bmn', 'Folder Berisi');
        $this->document($isi, 'Dokumen Isi', ['created_by' => $admin->id]);

        Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->assertSee('Folder tanpa dokumen')
            ->assertSee($kosong->name)
            ->assertSee('Dokumen Isi');
    }

    public function test_mode_kelola_hanya_untuk_pengelola_dan_berbagi_folder_aktif(): void
    {
        $admin = $this->admin();
        $pimpinan = User::factory()->create(['username' => 'pimpinan_faceted']);
        $pimpinan->assignRole('Pimpinan');

        $induk = $this->folder('bmn', 'Dokumen Lelang');
        $anak = $this->folder('bmn', '2026', $induk->id);
        $lain = $this->folder('bmn', 'Sertifikat');
        $this->document($anak, 'Dokumen Anak', ['created_by' => $admin->id]);
        $this->document($lain, 'Dokumen Lain', ['created_by' => $admin->id]);

        Livewire::actingAs($pimpinan)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->assertDontSee('Kelola Folder')
            ->call('openManageMode')
            ->assertForbidden();

        $component = Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->call('enterFolder', $induk->id)
            ->call('openManageMode')
            ->assertSet('manageMode', true)
            ->assertSet('currentFolderId', $induk->id)
            ->assertSee('Kembali ke Daftar Dokumen')
            ->assertSee('Mode Kelola Folder')
            ->assertSee('Subfolder Baru')
            ->assertSee('2026')
            ->call('closeManageMode')
            ->assertSet('manageMode', false)
            ->assertSet('currentFolderId', $induk->id)
            ->assertSee('Dokumen Anak')
            ->assertDontSee('Dokumen Lain');

        $this->assertNotNull($component);
    }

    public function test_upload_default_mengikuti_folder_aktif_dan_kosong_bila_tidak_ada(): void
    {
        $admin = $this->admin();
        $folder = $this->folder('bmn', 'Dokumen Lelang');

        Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->call('openUploadDocument')
            ->assertSet('targetFolderId', null)
            ->assertSet('showDocumentModal', true)
            ->call('closeDocumentModal')
            ->call('enterFolder', $folder->id)
            ->call('openUploadDocument')
            ->assertSet('targetFolderId', $folder->id);
    }

    public function test_upload_dari_filter_folder_termonitor_menampilkan_field_tag(): void
    {
        $admin = $this->admin();
        $folder = $this->folder('bmn', 'Dokumen Lelang');

        MonitoringItem::create([
            'name' => 'SKP Bulanan',
            'slug' => 'skp-bulanan-uji',
            'type' => MonitoringItem::TYPE_DOCUMENT,
            'period_type' => MonitoringItem::PERIOD_MONTHLY,
            'target_value' => 1,
            'source_module_key' => 'bmn',
            'source_folder_id' => $folder->id,
            'is_active' => true,
            'sort_order' => 10,
        ]);

        Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->call('enterFolder', $folder->id)
            ->call('openUploadDocument')
            ->assertSet('targetFolderId', $folder->id)
            ->assertSee('Pegawai *')
            ->assertSee('Tahun Periode *')
            ->assertSee('Bulan Periode *');
    }
}
