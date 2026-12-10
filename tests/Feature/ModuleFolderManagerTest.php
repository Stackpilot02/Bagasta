<?php

namespace Tests\Feature;

use App\Domain\Shared\Models\File;
use App\Domain\Shared\Models\ModuleDocument;
use App\Domain\Shared\Models\ModuleFolder;
use App\Livewire\Portal\Employee\EmployeeDirectory;
use App\Livewire\Portal\Shared\ModuleFolderManager;
use App\Models\User;
use Database\Seeders\ModuleFolderSeeder;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class ModuleFolderManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_populates_folders_for_existing_modules_and_skips_ignored_categories(): void
    {
        $this->seed([RbacSeeder::class, ModuleFolderSeeder::class]);
        $this->seed(ModuleFolderSeeder::class); // pastikan idempoten

        $this->assertDatabaseHas('module_folders', [
            'module_key' => 'bmn',
            'name' => 'Dokumen Lelang',
        ]);
        $this->assertDatabaseHas('module_folders', [
            'module_key' => 'bmn',
            'name' => 'Sertifikat Tanah Kantor dan Rumah Dinas',
        ]);
        $this->assertDatabaseHas('module_folders', [
            'module_key' => 'keuangan',
            'name' => 'Dokumen SPI',
        ]);
        $this->assertDatabaseHas('module_folders', [
            'module_key' => 'kepegawaian',
            'name' => 'Angka Kredit Pegawai',
        ]);

        $this->assertSame(7, ModuleFolder::where('module_key', 'bmn')->count());
        $this->assertSame(14, ModuleFolder::where('module_key', 'keuangan')->count());
        $this->assertSame(7, ModuleFolder::where('module_key', 'kepegawaian')->count());
        $this->assertSame(9, ModuleFolder::where('module_key', 'kinerja')->count());
        $this->assertSame(5, ModuleFolder::where('module_key', 'pengumuman')->count());
        $this->assertSame(3, ModuleFolder::where('module_key', 'arsip')->count());
        $this->assertSame(2, ModuleFolder::where('module_key', 'perlengkapan')->count());
        $this->assertSame(1, ModuleFolder::where('module_key', 'perencanaan_hukum')->count());
        $this->assertSame(1, ModuleFolder::where('module_key', 'persuratan')->count());

        $this->assertDatabaseMissing('module_folders', ['module_key' => 'ppid']);
        $this->assertDatabaseMissing('module_folders', ['module_key' => 'pbj']);
        $this->assertDatabaseMissing('module_folders', ['module_key' => 'sakti']);
        $this->assertDatabaseMissing('module_folders', ['module_key' => 'rumah_dinas']);
        $this->assertDatabaseMissing('module_folders', ['module_key' => 'sk']);
    }

    public function test_role_admin_can_create_edit_and_delete_folders_and_subfolders(): void
    {
        $this->seed(RbacSeeder::class);

        $bmnAdmin = User::factory()->create(['username' => 'admin_bmn']);
        $bmnAdmin->assignRole('Admin BMN');

        Livewire::actingAs($bmnAdmin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->call('openCreateFolder')
            ->set('folderName', 'Dokumen Lelang')
            ->set('folderDescription', 'Berkas risalah dan SK lelang')
            ->call('saveFolder')
            ->assertHasNoErrors();

        $folder = ModuleFolder::where('module_key', 'bmn')->where('name', 'Dokumen Lelang')->firstOrFail();

        Livewire::actingAs($bmnAdmin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->call('openEditFolder', $folder->id)
            ->set('folderName', 'Dokumen Lelang BMN')
            ->call('saveFolder')
            ->assertHasNoErrors()
            ->call('enterFolder', $folder->id)
            ->call('openCreateFolder')
            ->set('folderName', 'Tahun 2026')
            ->call('saveFolder')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('module_folders', [
            'id' => $folder->id,
            'name' => 'Dokumen Lelang BMN',
        ]);

        $subfolder = ModuleFolder::where('parent_id', $folder->id)->where('name', 'Tahun 2026')->firstOrFail();

        Livewire::actingAs($bmnAdmin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->call('deleteFolder', $folder->id);

        $this->assertDatabaseMissing('module_folders', ['id' => $folder->id]);
        $this->assertDatabaseMissing('module_folders', ['id' => $subfolder->id]);
    }

    public function test_permissions_isolate_manage_and_view_access_per_module(): void
    {
        $this->seed([RbacSeeder::class, ModuleFolderSeeder::class]);

        $pimpinan = User::factory()->create(['username' => 'pimpinan_test']);
        $pimpinan->assignRole('Pimpinan'); // punya bmn.view, tidak punya bmn.manage

        $financeAdmin = User::factory()->create(['username' => 'admin_keu']);
        $financeAdmin->assignRole('Admin Keuangan'); // tidak punya bmn.view maupun bmn.manage

        $bmnFolder = ModuleFolder::where('module_key', 'bmn')->firstOrFail();

        // Pimpinan boleh melihat folder BMN tetapi ditolak saat menambah/menghapus folder
        Livewire::actingAs($pimpinan)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->assertSee($bmnFolder->name)
            ->call('openCreateFolder')
            ->assertForbidden();

        // Admin Keuangan ditolak mengakses folder BMN, namun bebas mengelola folder Keuangan
        Livewire::actingAs($financeAdmin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->assertForbidden();

        Livewire::actingAs($financeAdmin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'keuangan'])
            ->call('openCreateFolder')
            ->set('folderName', 'Folder Tambahan Bendahara')
            ->call('saveFolder')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('module_folders', [
            'module_key' => 'keuangan',
            'name' => 'Folder Tambahan Bendahara',
        ]);
    }

    public function test_upload_document_and_external_link_with_module_scoped_download_and_cleanup(): void
    {
        Storage::fake('local');
        $this->seed([RbacSeeder::class, ModuleFolderSeeder::class]);

        $bmnAdmin = User::factory()->create(['username' => 'admin_bmn_upload']);
        $bmnAdmin->assignRole('Admin BMN');

        $pimpinan = User::factory()->create(['username' => 'pimpinan_dl']);
        $pimpinan->assignRole('Pimpinan');

        $pegawaiBiasa = User::factory()->create(['username' => 'pegawai_dl']);
        $pegawaiBiasa->assignRole('Pegawai'); // tidak punya bmn.view

        $lelangFolder = ModuleFolder::where('module_key', 'bmn')
            ->where('name', 'Dokumen Lelang')
            ->firstOrFail();

        // Upload berkas dari tampilan utama dengan memilih folder tujuan (judul otomatis dari nama file jika dikosongkan)
        $pdf = UploadedFile::fake()->create('Risalah_Lelang_2026.pdf', 256, 'application/pdf');

        Livewire::actingAs($bmnAdmin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->call('openUploadDocument')
            ->set('targetFolderId', $lelangFolder->id)
            ->set('documentTitle', '')
            ->set('fileUpload', $pdf)
            ->call('saveDocument')
            ->assertHasNoErrors();

        $uploadedDoc = ModuleDocument::where('module_folder_id', $lelangFolder->id)->firstOrFail();
        $this->assertSame('Risalah_Lelang_2026', $uploadedDoc->title);
        $this->assertNotNull($uploadedDoc->file);
        Storage::disk('local')->assertExists($uploadedDoc->file->storage_path);

        // Tambah tautan eksternal saat berada di dalam folder
        Livewire::actingAs($bmnAdmin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->call('enterFolder', $lelangFolder->id)
            ->call('openUploadDocument')
            ->set('documentTitle', 'Foto Objek Lelang')
            ->set('externalUrl', 'https://drive.google.com/drive/folders/contoh')
            ->call('saveDocument')
            ->assertHasNoErrors();

        $linkDoc = ModuleDocument::where('module_folder_id', $lelangFolder->id)
            ->where('title', 'Foto Objek Lelang')
            ->firstOrFail();

        // Pimpinan (bmn.view) dapat mengunduh berkas dan membuka tautan
        $this->actingAs($pimpinan)
            ->get(route('module-documents.download', $uploadedDoc))
            ->assertOk();

        $this->actingAs($pimpinan)
            ->get(route('module-documents.download', $linkDoc))
            ->assertRedirect('https://drive.google.com/drive/folders/contoh');

        // Pegawai tanpa bmn.view ditolak mengunduh dokumen BMN
        $this->actingAs($pegawaiBiasa)
            ->get(route('module-documents.download', $uploadedDoc))
            ->assertForbidden();

        // Menghapus folder turut membersihkan berkas fisik di storage
        $storedPath = $uploadedDoc->file->storage_path;
        Livewire::actingAs($bmnAdmin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->call('deleteFolder', $lelangFolder->id);

        Storage::disk('local')->assertMissing($storedPath);
    }

    public function test_edit_metadata_dokumen_folder_tanpa_mengganti_berkas(): void
    {
        Storage::fake('local');
        $this->seed([RbacSeeder::class, ModuleFolderSeeder::class]);

        $bmnAdmin = User::factory()->create(['username' => 'admin_bmn_edit']);
        $bmnAdmin->assignRole('Admin BMN');

        $folder = ModuleFolder::where('module_key', 'bmn')->firstOrFail();

        Storage::disk('local')->put('module-documents/bmn/dokumen.pdf', 'isi-lama');
        $file = File::create([
            'uuid' => (string) Str::uuid(),
            'original_name' => 'dokumen.pdf',
            'storage_disk' => 'local',
            'storage_path' => 'module-documents/bmn/dokumen.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size_bytes' => 8,
            'uploaded_by' => $bmnAdmin->id,
            'source_module' => 'bmn',
        ]);

        $document = ModuleDocument::create([
            'module_folder_id' => $folder->id,
            'title' => 'Dokumen Awal',
            'file_id' => $file->id,
            'created_by' => $bmnAdmin->id,
        ]);

        Livewire::actingAs($bmnAdmin)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'bmn'])
            ->call('openEditDocument', $document->id)
            ->set('documentTitle', 'Dokumen Setelah Edit')
            ->set('documentDescription', 'Nomor 123 tanggal 1 Februari 2026')
            ->call('saveDocument')
            ->assertHasNoErrors();

        $document->refresh();

        $this->assertSame('Dokumen Setelah Edit', $document->title);
        $this->assertSame($file->id, $document->file_id, 'Berkas dokumen lama tidak boleh berubah.');
        $this->assertSame('isi-lama', Storage::disk('local')->get($file->storage_path));
    }

    public function test_module_pages_render_folder_tab_and_keep_employee_charts_intact(): void
    {
        $this->seed([RbacSeeder::class, ModuleFolderSeeder::class]);
        $superAdmin = User::where('username', 'superadmin')->firstOrFail();

        $routesWithExpectedFolder = [
            'asset.index' => 'Dokumen Lelang',
            'employee.directory' => 'Angka Kredit Pegawai',
            'finance.dashboard' => 'Dokumen SPI',
            'performance.index' => 'CKP Setiap Bulan',
            'supply.index' => 'Jadwal Tugas Satpam',
            'planning-legal.index' => 'Dokumen SBM',
            'correspondence.index' => 'Inventarisir SK melalui Aplikasi Surat',
            'announcement.index' => 'Bukti Lapor SPT',
        ];

        foreach ($routesWithExpectedFolder as $routeName => $expectedFolder) {
            $this->actingAs($superAdmin)->get(route($routeName))
                ->assertOk()
                ->assertSee('Folder Dokumen')
                ->assertSee($expectedFolder)
                ->assertSee('Upload Dokumen');
        }

        // Menu Arsip hanya menampilkan daftar Semua Berkas, tanpa tab folder/arsip dokumen.
        $this->actingAs($superAdmin)->get(route('archive.index'))
            ->assertOk()
            ->assertSee('Cari Nama Berkas')
            ->assertDontSee('Folder Dokumen')
            ->assertDontSee('Arsip Dokumen');

        // Pastikan grafik Kepegawaian tetap utuh dan Livewire re-render tidak bermasalah
        $this->actingAs($superAdmin)->get(route('employee.directory'))
            ->assertOk()
            ->assertSee('genderChart')
            ->assertSee('eduChart')
            ->assertSee('statusChart')
            ->assertSee('Analisis SDM')
            ->assertSee('Golongan')
            ->assertSee('Pensiun')
            ->assertSee('Kelompok Usia')
            ->assertSee('Masa Kerja')
            ->assertSee('gradeChart')
            ->assertSee('retirementChart')
            ->assertSee('ageChart')
            ->assertSee('serviceChart')
            ->assertSee('data-employee-analytics')
            ->assertSee('morphed')
            ->assertSee('wire:ignore');

        Livewire::actingAs($superAdmin)
            ->test(EmployeeDirectory::class)
            ->set('search', 'Super')
            ->assertHasNoErrors()
            ->assertSee('genderChart');
    }
}
