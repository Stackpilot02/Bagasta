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
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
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

    public function test_folder_kosong_tetap_dirender_di_pohon_sidebar(): void
    {
        $admin = $this->admin();
        $kosong = $this->folder('bmn', 'Folder Masih Kosong');
        $anakKosong = $this->folder('bmn', 'Anak Masih Kosong', $kosong->id);
        $isi = $this->folder('bmn', 'Folder Berisi');
        $this->document($isi, 'Dokumen Isi', ['created_by' => $admin->id]);

        Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->assertSee($kosong->name)
            ->assertDontSee($anakKosong->name)
            ->assertDontSee('Folder tanpa dokumen')
            ->call('toggleFolder', $kosong->id)
            ->assertSee($anakKosong->name);
    }

    public function test_sidebar_default_hanya_folder_level_pertama(): void
    {
        $admin = $this->admin();
        $induk = $this->folder('bmn', 'Induk');
        $this->folder('bmn', 'Anak', $induk->id);
        $this->folder('bmn', 'Lainnya');

        Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->assertSee($induk->name)
            ->assertSee('Lainnya')
            ->assertDontSee('Anak');
    }

    public function test_toggle_folder_menampilkan_anak(): void
    {
        $admin = $this->admin();
        $induk = $this->folder('bmn', 'Induk');
        $this->folder('bmn', 'Anak', $induk->id);

        Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->assertDontSee('Anak')
            ->call('toggleFolder', $induk->id)
            ->assertSee('Anak');
    }

    public function test_sync_expanded_folder_membersihkan_id_invalid(): void
    {
        $admin = $this->admin();
        $rootSatu = $this->folder('bmn', 'Root Satu');
        $this->folder('bmn', 'Root Dua');

        Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->call('syncExpandedFolders', ['1234', 'x', (string) $rootSatu->id, $rootSatu->id])
            ->assertSet('expandedFolderIds', [$rootSatu->id]);
    }

    public function test_chevron_mempunyai_state_aria(): void
    {
        $admin = $this->admin();
        $induk = $this->folder('bmn', 'Induk');
        $this->folder('bmn', 'Anak', $induk->id);

        Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->assertSeeHtml('@click="toggle('.$induk->id.')"')
            ->assertSeeHtml('data-testid="folder-toggle-'.$induk->id.'"', false)
            ->assertSeeHtml('aria-expanded="false"', false);
    }

    public function test_modal_rename_hanya_mengubah_judul_dokumen(): void
    {
        $admin = $this->admin();
        $folder = $this->folder('bmn', 'Folder Rename');
        $berkas = $this->file($admin, 'dokumen-rename.pdf', 'pdf');
        $dokumen = $this->document($folder, 'Judul Lama', [
            'created_by' => $admin->id,
            'file_id' => $berkas->id,
        ]);

        Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->call('openRenameDocument', $dokumen->id)
            ->assertSet('showRenameModal', true)
            ->assertSet('renameTitle', 'Judul Lama')
            ->set('renameTitle', 'Judul Baru')
            ->call('saveRename')
            ->assertSet('showRenameModal', false)
            ->assertDispatched('toast', message: 'Judul dokumen berhasil diperbarui.');

        $this->assertDatabaseHas('module_documents', [
            'id' => $dokumen->id,
            'title' => 'Judul Baru',
            'file_id' => $berkas->id,
        ]);
        $this->assertDatabaseHas('files', ['id' => $berkas->id]);
    }

    public function test_action_dropdown_mengandung_menu_dan_aria(): void
    {
        $admin = $this->admin();
        $folder = $this->folder('bmn', 'Folder Aksi');
        $berkas = $this->file($admin, 'dokumen-aksi.pdf', 'pdf');
        $this->document($folder, 'Dokumen Aksi', [
            'created_by' => $admin->id,
            'file_id' => $berkas->id,
            'external_url' => 'https://drive.google.com/berkas-uji',
        ]);

        Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->assertSeeHtml('aria-haspopup="menu"', false)
            ->assertSeeHtml('role="menu"', false)
            ->assertSeeHtml('aria-label="Aksi dokumen"', false)
            ->assertSeeHtml('data-testid="document-more-actions"', false)
            ->assertSeeHtml('data-testid="document-action-download"', false)
            ->assertSeeHtml('data-testid="document-action-copy"', false)
            ->assertSeeHtml('data-testid="document-action-open-link"', false)
            ->assertSeeHtml('data-testid="document-action-rename"', false)
            ->assertSeeHtml('data-testid="document-action-edit"', false)
            ->assertSeeHtml('data-testid="document-action-delete"', false);
    }

    public function test_pengguna_lihat_tidak_melihat_rename_edit_delete(): void
    {
        $admin = $this->admin();
        $pimpinan = User::factory()->create(['username' => 'pimpinan_aksi']);
        $pimpinan->assignRole('Pimpinan');
        $folder = $this->folder('bmn', 'Folder Lihat');
        $berkas = $this->file($admin, 'dokumen-lihat.pdf', 'pdf');
        $dokumen = $this->document($folder, 'Dokumen Lihat', [
            'created_by' => $admin->id,
            'file_id' => $berkas->id,
        ]);

        Livewire::actingAs($pimpinan)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->assertSee('Dokumen Lihat')
            ->assertSeeHtml('data-testid="document-action-download"', false)
            ->assertDontSeeHtml('data-testid="document-action-rename"', false)
            ->assertDontSeeHtml('data-testid="document-action-edit"', false)
            ->assertDontSeeHtml('data-testid="document-action-delete"', false)
            ->call('openRenameDocument', $dokumen->id)
            ->assertForbidden();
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

    public function test_lokasi_folder_menampilkan_breadcrumb_dapat_diklik(): void
    {
        $admin = $this->admin();
        $induk = $this->folder('bmn', 'Induk');
        $anak = $this->folder('bmn', 'Anak', $induk->id);
        $this->document($anak, 'Dokumen Breadcrumb', ['created_by' => $admin->id]);

        Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->assertSee('Dokumen Breadcrumb')
            ->assertSeeHtml('folder-location-breadcrumb', false)
            ->assertSeeHtml('data-folder-crumb="'.$induk->id.'"', false)
            ->assertSeeHtml('data-folder-crumb="'.$anak->id.'"', false)
            ->assertSeeHtml('title="Induk › Anak"', false)
            ->assertDontSeeHtml('class="max-w-[240px] text-left text-xs font-medium text-bps-blue-700 hover:underline focus:outline-none focus:ring-2 focus:ring-bps-blue-500/40"');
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

    public function test_properti_modul_tidak_dapat_diubah_client(): void
    {
        $admin = $this->admin();

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->set('moduleKey', 'keuangan');
    }

    public function test_mode_kelola_tidak_dapat_diaktifkan_langsung_oleh_client(): void
    {
        $admin = $this->admin();

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->set('manageMode', true);
    }

    public function test_folder_aktif_tidak_dapat_diubah_langsung_oleh_client(): void
    {
        $admin = $this->admin();
        $folder = $this->folder('bmn', 'Dokumen Lelang');

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->set('currentFolderId', $folder->id);
    }

    public function test_upload_dengan_folder_lain_modul_ditolak(): void
    {
        $admin = $this->admin();
        $folderLain = $this->folder('keuangan', 'Dokumen Keuangan');

        $this->expectException(ModelNotFoundException::class);

        Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->call('openUploadDocument', $folderLain->id);
    }

    public function test_pencarian_dokumen_tidak_mengganggu_mode_kelola_folder(): void
    {
        $admin = $this->admin();
        $folder = $this->folder('bmn', 'Dokumen Lelang');
        $anak = $this->folder('bmn', '2026', $folder->id);

        Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->set('search', '%_tidak-ada')
            ->call('openManageMode')
            ->assertSee($folder->name)
            ->call('enterFolder', $folder->id)
            ->assertSee($anak->name);
    }

    public function test_mode_kelola_menampilkan_dokumen_langsung_di_folder_aktif(): void
    {
        $admin = $this->admin();
        $muslikhatun = $this->folder('bmn', 'Muslikhatun');
        $sub = $this->folder('bmn', 'Sub Muslikhatun', $muslikhatun->id);
        $this->document($muslikhatun, 'SKP Muslikhatun', ['created_by' => $admin->id]);
        $this->document($muslikhatun, 'CKP Muslikhatun', ['created_by' => $admin->id]);
        $this->document($sub, 'Dokumen Subfolder', ['created_by' => $admin->id]);

        Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->call('enterFolder', $muslikhatun->id)
            ->call('openManageMode')
            ->assertSee('Dokumen di Folder Ini')
            ->assertSee('SKP Muslikhatun')
            ->assertSee('CKP Muslikhatun')
            // Dokumen di subfolder tetap terpisah agar tidak menduplikasi isi kartu subfolder.
            ->assertDontSee('Dokumen Subfolder')
            ->assertDontSee('Folder ini masih kosong.');
    }

    public function test_mode_kelola_folder_tanpa_subfolder_dan_dokumen_menampilkan_pesan_kosong(): void
    {
        $admin = $this->admin();
        $folder = $this->folder('bmn', 'Folder Kosong');

        Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->call('enterFolder', $folder->id)
            ->call('openManageMode')
            ->assertSee('Folder ini masih kosong.')
            ->assertDontSee('Dokumen di Folder Ini');
    }

    public function test_dokumen_tidak_memakai_tag_main_di_dalam_komponen(): void
    {
        $admin = $this->admin();
        $folder = $this->folder('bmn', 'Dokumen Lelang');
        $this->document($folder, 'Dokumen Uji', ['created_by' => $admin->id]);

        Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->assertDontSee('<main', false)
            ->assertDontSee('</main>', false);
    }

    public function test_buka_tautan_tidak_menjadi_aksi_utama_untuk_dokumen_yang_juga_punya_file(): void
    {
        $admin = $this->admin();
        $folder = $this->folder('bmn', 'Dokumen Lelang');
        $file = $this->file($admin, 'gabungan.pdf', 'pdf');
        $this->document($folder, 'Dokumen Gabungan', [
            'file_id' => $file->id,
            'external_url' => 'https://contoh.go.id/tautan',
            'created_by' => $admin->id,
        ]);

        Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->assertSee('Dokumen Gabungan')
            // Aksi utama tetap pratinjau/unduh; tautan eksternal hanya di menu.
            ->assertDontSeeHtml('data-testid="document-action-primary-link"', false)
            ->assertSeeHtml('data-testid="document-action-open-link"', false);
    }

    public function test_buka_tautan_tampil_untuk_dokumen_tautan_saja(): void
    {
        $admin = $this->admin();
        $folder = $this->folder('bmn', 'Dokumen Lelang');
        $this->document($folder, 'Tautan Saja', [
            'external_url' => 'https://contoh.go.id/tautan',
            'created_by' => $admin->id,
        ]);

        Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->assertSee('Tautan Saja')
            ->assertSee('Buka Tautan');
    }

    public function test_hapus_dokumen_di_halaman_terakhir_kembali_ke_halaman_pertama(): void
    {
        $admin = $this->admin();
        $folder = $this->folder('bmn', 'Dokumen Lelang');
        $documents = [];
        for ($i = 1; $i <= 21; $i++) {
            $documents[] = $this->document($folder, 'Dokumen '.str_pad((string) $i, 2, '0', STR_PAD_LEFT), [
                'created_by' => $admin->id,
            ]);
        }

        Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->call('gotoPage', 2)
            ->assertSee('Dokumen 01')
            ->call('deleteDocument', $documents[20]->id)
            ->assertSee('Menampilkan 20 dari 20 dokumen')
            ->assertSee('Dokumen 20');
    }

    public function test_toggle_filter_mobile_punya_relasi_aksesibilitas(): void
    {
        $admin = $this->admin();

        Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->assertSee('aria-controls="folder-filters"', false)
            ->assertSee('aria-expanded="false"', false);
    }

    public function test_ikon_edit_dan_hapus_folder_punya_label_aksesibel(): void
    {
        $admin = $this->admin();
        $this->folder('bmn', 'Dokumen Lelang');

        Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->call('openManageMode')
            ->assertSee('<span class="sr-only">Edit folder</span>', false)
            ->assertSee('<span class="sr-only">Hapus folder</span>', false);
    }

    public function test_simpan_edit_yang_mengeluarkan_dokumen_dari_filter_mereset_halaman(): void
    {
        $admin = $this->admin();
        $pegawai = Employee::create([
            'nip' => '199001012020011061',
            'name' => 'Pegawai Edit',
            'employment_status' => 'PNS',
            'is_active' => true,
        ]);
        $folder = $this->folder('bmn', 'Dokumen Lelang');
        MonitoringItem::create([
            'name' => 'SKP Bulanan',
            'slug' => 'skp-bulanan-edit-halaman',
            'type' => MonitoringItem::TYPE_DOCUMENT,
            'period_type' => MonitoringItem::PERIOD_MONTHLY,
            'target_value' => 1,
            'source_module_key' => 'bmn',
            'source_folder_id' => $folder->id,
            'is_active' => true,
        ]);

        $documents = [];
        for ($i = 1; $i <= 21; $i++) {
            $documents[] = $this->document($folder, 'Dokumen '.str_pad((string) $i, 2, '0', STR_PAD_LEFT), [
                'employee_id' => $pegawai->id,
                'period_year' => 2026,
                'period_month' => 12,
                'external_url' => 'https://contoh.go.id/dokumen',
                'created_by' => $admin->id,
            ]);
        }

        Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->set('yearFilter', 2026)
            ->call('gotoPage', 2)
            ->assertSee('Dokumen 01')
            ->call('openEditDocument', $documents[0]->id)
            ->set('documentPeriodYear', 2025)
            ->call('saveDocument')
            ->assertHasNoErrors()
            ->assertSee('Menampilkan 20 dari 21 dokumen')
            ->assertSee('Dokumen 20');
    }

    public function test_izin_view_dievaluasi_ulang_pada_request_livewire_berikutnya(): void
    {
        $this->seed(RbacSeeder::class);
        $user = User::factory()->create(['username' => 'view_dicabut']);
        $user->givePermissionTo('bmn.view');

        $component = Livewire::actingAs($user)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn']);

        $user->revokePermissionTo('bmn.view');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $component->call('clearFilters')->assertForbidden();
    }

    public function test_sync_dan_toggle_mengabaikan_folder_modul_lain(): void
    {
        $admin = $this->admin();
        $milikBmn = $this->folder('bmn', 'Folder BMN');
        $milikKinerja = $this->folder('kinerja', 'Folder Kinerja');

        Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->call('syncExpandedFolders', [$milikBmn->id, $milikKinerja->id])
            ->assertSet('expandedFolderIds', [$milikBmn->id])
            ->call('toggleFolder', $milikKinerja->id)
            ->assertSet('expandedFolderIds', [$milikBmn->id]);
    }

    public function test_rename_menolak_dokumen_modul_lain_dan_judul_tidak_valid(): void
    {
        $admin = $this->admin();
        $folderBmn = $this->folder('bmn', 'Folder BMN');
        $folderLain = $this->folder('keuangan', 'Folder Keuangan');
        $dokumenAsing = $this->document($folderLain, 'Dokumen Modul Lain', ['created_by' => $admin->id]);
        $dokumenSendiri = $this->document($folderBmn, 'Judul Awal', ['created_by' => $admin->id]);

        $ditolak = false;
        try {
            Livewire::actingAs($admin)
                ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
                ->call('openRenameDocument', $dokumenAsing->id);
        } catch (ModelNotFoundException) {
            $ditolak = true;
        }
        $this->assertTrue($ditolak, 'Dokumen modul lain tidak boleh dibuka untuk rename.');

        Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->call('openRenameDocument', $dokumenSendiri->id)
            ->assertSet('showRenameModal', true)
            ->set('renameTitle', '   ')
            ->call('saveRename')
            ->assertHasErrors('renameTitle')
            ->set('renameTitle', str_repeat('a', 256))
            ->call('saveRename')
            ->assertHasErrors('renameTitle');

        $this->assertDatabaseHas('module_documents', ['id' => $dokumenSendiri->id, 'title' => 'Judul Awal']);
    }

    public function test_save_rename_dari_pengguna_tanpa_izin_ditolak(): void
    {
        $admin = $this->admin();
        $folder = $this->folder('bmn', 'Folder Izin');
        $dokumen = $this->document($folder, 'Judul Terjaga', ['created_by' => $admin->id]);
        $pimpinan = User::factory()->create(['username' => 'pimpinan_rename']);
        $pimpinan->assignRole('Pimpinan');

        Livewire::actingAs($pimpinan)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->call('saveRename')
            ->assertForbidden();

        $this->assertDatabaseHas('module_documents', ['id' => $dokumen->id, 'title' => 'Judul Terjaga']);
    }

    public function test_aksi_utama_dokumen_sesuai_jenis_berkas(): void
    {
        $admin = $this->admin();
        $folder = $this->folder('bmn', 'Folder Aksi Utama');
        $berkasPdf = $this->file($admin, 'berkas-pdf.pdf', 'pdf');
        $berkasXlsx = $this->file($admin, 'berkas-xlsx.xlsx', 'xlsx');
        $this->document($folder, 'Dokumen PDF', ['created_by' => $admin->id, 'file_id' => $berkasPdf->id]);
        $this->document($folder, 'Dokumen XLSX', ['created_by' => $admin->id, 'file_id' => $berkasXlsx->id]);
        $this->document($folder, 'Dokumen Tautan', [
            'created_by' => $admin->id,
            'external_url' => 'https://contoh.go.id/tautan',
        ]);

        $komponen = Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->assertSeeHtml('data-testid="document-action-preview"', false)
            ->assertSeeHtml('data-testid="document-action-primary-download"', false)
            ->assertSeeHtml('data-testid="document-action-primary-link"', false);

        // Hanya dua dokumen berberkas yang menampilkan item Unduh di dropdown.
        $html = $komponen->html();
        $this->assertSame(2, substr_count($html, 'data-testid="document-action-download"'));
    }

    public function test_chevron_berubah_aria_setelah_toggle(): void
    {
        $admin = $this->admin();
        $induk = $this->folder('bmn', 'Induk Aria');
        $this->folder('bmn', 'Anak Aria', $induk->id);

        Livewire::actingAs($admin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->assertSeeHtml('aria-expanded="false"', false)
            ->call('toggleFolder', $induk->id)
            ->assertSeeHtml('aria-expanded="true"', false)
            ->assertSee('Anak Aria')
            ->call('toggleFolder', $induk->id)
            ->assertDontSee('Anak Aria');
    }
}
