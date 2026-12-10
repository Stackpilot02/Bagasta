<?php

namespace Tests\Feature;

use App\Domain\Archive\Models\Archive;
use App\Domain\Archive\Models\ArchiveCategory;
use App\Domain\Shared\Models\File;
use App\Livewire\Portal\Archive\ArchiveIndex;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class ArchiveManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $manager;

    protected ArchiveCategory $category;

    protected Archive $archive;

    protected string $oldPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
        Storage::fake('local');

        $this->manager = User::factory()->create(['username' => 'admin_arsip']);
        $this->manager->assignRole('Admin Persuratan/Arsip');

        $this->category = ArchiveCategory::create(['code' => 'UMUM', 'name' => 'Umum']);

        $this->oldPath = 'archives/lama.pdf';
        Storage::disk('local')->put($this->oldPath, 'dummy');

        $file = File::create([
            'uuid' => (string) Str::uuid(),
            'original_name' => 'lama.pdf',
            'storage_disk' => 'local',
            'storage_path' => $this->oldPath,
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size_bytes' => 5,
            'uploaded_by' => $this->manager->id,
        ]);

        $this->archive = Archive::create([
            'archive_category_id' => $this->category->id,
            'title' => 'Arsip Lama',
            'document_number' => '001/2026',
            'file_id' => $file->id,
            'created_by' => $this->manager->id,
        ]);
    }

    public function test_menu_arsip_langsung_menampilkan_semua_berkas_tanpa_tab_folder(): void
    {
        File::create([
            'uuid' => (string) Str::uuid(),
            'original_name' => 'laporan-arsip.pdf',
            'storage_disk' => 'local',
            'storage_path' => 'archives/laporan-arsip.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size_bytes' => 5,
            'uploaded_by' => $this->manager->id,
            'source_module' => 'arsip',
        ]);

        Livewire::actingAs($this->manager)->test(ArchiveIndex::class)
            ->assertSee('Cari Nama Berkas')
            ->assertSee('laporan-arsip.pdf')
            ->assertDontSee('Arsip Dokumen')
            ->assertDontSee('Folder Dokumen')
            // Regresi: konten Semua Berkas tidak boleh bergantung pada state tab, karena ?tab=main membuat halaman kosong.
            ->assertDontSee(':class="moduleTab === \'extra\'', false);
    }

    public function test_menu_arsip_tetap_menampilkan_semua_berkas_saat_url_memakai_tab_lama(): void
    {
        File::create([
            'uuid' => (string) Str::uuid(),
            'original_name' => 'arsip-url-lama.pdf',
            'storage_disk' => 'local',
            'storage_path' => 'archives/arsip-url-lama.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size_bytes' => 5,
            'uploaded_by' => $this->manager->id,
            'source_module' => 'arsip',
        ]);

        $this->actingAs($this->manager)->get(route('archive.index', ['tab' => 'main']))
            ->assertOk()
            ->assertSee('Cari Nama Berkas')
            ->assertSee('arsip-url-lama.pdf')
            ->assertDontSee('Arsip Dokumen');
    }

    public function test_menu_arsip_dapat_edit_metadata_tanpa_mengganti_berkas(): void
    {
        $fileId = $this->archive->file_id;
        $path = $this->archive->file->storage_path;
        $content = Storage::disk('local')->get($path);

        Livewire::actingAs($this->manager)->test(ArchiveIndex::class)
            ->call('openEdit', $this->archive->id)
            ->set('title', 'Arsip Lama Revisi')
            ->set('documentNumber', '002/2026')
            ->set('documentDate', '2026-02-01')
            ->call('save')
            ->assertHasNoErrors();

        $this->archive->refresh();

        $this->assertSame('Arsip Lama Revisi', $this->archive->title);
        $this->assertSame('002/2026', $this->archive->document_number);
        $this->assertSame('2026-02-01', $this->archive->document_date->format('Y-m-d'));
        $this->assertSame($fileId, $this->archive->file_id, 'Berkas arsip lama tidak boleh berubah.');
        $this->assertSame($content, Storage::disk('local')->get($this->archive->file->storage_path));
    }

    public function test_manager_can_edit_archive_and_replace_file(): void
    {
        Livewire::actingAs($this->manager)->test(ArchiveIndex::class)
            ->call('openEdit', $this->archive->id)
            ->set('title', 'Judul Arsip Baru')
            ->set('fileUpload', UploadedFile::fake()->create('baru.pdf', 100, 'application/pdf'))
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('archives', [
            'id' => $this->archive->id,
            'title' => 'Judul Arsip Baru',
        ]);
        Storage::disk('local')->assertMissing($this->oldPath);
        Storage::disk('local')->assertExists($this->archive->fresh()->file->storage_path);

        $fileBaru = $this->archive->fresh()->file;
        $this->assertSame('arsip', $fileBaru->source_module);
        $this->assertSame('Arsip › Umum', $fileBaru->source_label);
        $this->assertSame('internal', $fileBaru->visibility);
    }

    public function test_delete_archive_removes_file_from_disk(): void
    {
        $path = $this->archive->file->storage_path;

        Livewire::actingAs($this->manager)->test(ArchiveIndex::class)
            ->call('delete', $this->archive->id);

        $this->assertDatabaseMissing('archives', ['id' => $this->archive->id]);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_archive_rejects_executable_file(): void
    {
        Livewire::actingAs($this->manager)->test(ArchiveIndex::class)
            ->call('openCreate')
            ->set('formCategoryId', $this->category->id)
            ->set('title', 'Arsip Berbahaya')
            ->set('fileUpload', UploadedFile::fake()->create('virus.exe', 100, 'application/x-msdownload'))
            ->call('save')
            ->assertHasErrors('fileUpload');

        $this->assertDatabaseCount('archives', 1);
    }

    public function test_tautan_dokumen_tersimpan_pada_berkas(): void
    {
        Livewire::actingAs($this->manager)->test(ArchiveIndex::class)
            ->call('openCreate')
            ->set('formCategoryId', $this->category->id)
            ->set('title', 'Arsip Bertautan')
            ->set('externalUrl', 'https://example.test/dokumen')
            ->set('fileUpload', UploadedFile::fake()->create('tautan.pdf', 100, 'application/pdf'))
            ->call('save')
            ->assertHasNoErrors();

        $arsip = Archive::query()->where('title', 'Arsip Bertautan')->firstOrFail();
        $this->assertSame('https://example.test/dokumen', $arsip->file->external_url);
    }

    public function test_tautan_dokumen_harus_url_valid(): void
    {
        Livewire::actingAs($this->manager)->test(ArchiveIndex::class)
            ->call('openCreate')
            ->set('formCategoryId', $this->category->id)
            ->set('title', 'Arsip Salah Tautan')
            ->set('externalUrl', 'bukan-url')
            ->set('fileUpload', UploadedFile::fake()->create('tautan.pdf', 100, 'application/pdf'))
            ->call('save')
            ->assertHasErrors('externalUrl');

        $this->assertDatabaseMissing('archives', ['title' => 'Arsip Salah Tautan']);
    }
}
