<?php

namespace Tests\Feature;

use App\Domain\Shared\Models\File;
use App\Domain\Shared\Models\ModuleDocument;
use App\Domain\Shared\Models\ModuleFolder;
use App\Livewire\Portal\Archive\FileLibrary;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class FileLibraryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    public function test_pegawai_biasa_tidak_melihat_berkas_kepegawaian(): void
    {
        $this->file('arsip', 'internal', 'Dokumen Umum.pdf');
        $this->file('kepegawaian', 'restricted', 'SK Rahasia.pdf');

        Livewire::actingAs($this->user('Pegawai'))
            ->test(FileLibrary::class)
            ->assertSee('Dokumen Umum.pdf')
            ->assertDontSee('SK Rahasia.pdf');
    }

    public function test_super_admin_melihat_semua_berkas(): void
    {
        $this->file('arsip', 'internal', 'Dokumen Umum.pdf');
        $this->file('kepegawaian', 'restricted', 'SK Rahasia.pdf');

        Livewire::actingAs($this->user('Super Admin'))
            ->test(FileLibrary::class)
            ->assertSee('Dokumen Umum.pdf')
            ->assertSee('SK Rahasia.pdf');
    }

    public function test_berkas_realisasi_dan_kinerja_tidak_tampil_di_semua_berkas(): void
    {
        $this->file('keuangan', 'internal', 'Realisasi Anggaran.xlsx');
        $this->file('kinerja', 'internal', 'Bukti Kinerja.pdf');
        $this->file('arsip', 'internal', 'Dokumen Umum.pdf');

        Livewire::actingAs($this->user('Pegawai'))
            ->test(FileLibrary::class)
            ->assertSee('Dokumen Umum.pdf')
            ->assertDontSee('Realisasi Anggaran.xlsx')
            ->assertDontSee('Bukti Kinerja.pdf');
    }

    public function test_dokumen_folder_keuangan_dan_kinerja_tetap_tampil_di_semua_berkas(): void
    {
        $keuangan = $this->file('keuangan', 'internal', 'Folder Keuangan.xlsx');
        $kinerja = $this->file('kinerja', 'internal', 'Folder Kinerja.pdf');

        foreach (['keuangan' => $keuangan, 'kinerja' => $kinerja] as $module => $file) {
            $folder = ModuleFolder::create([
                'module_key' => $module,
                'name' => 'Dokumen '.$module,
                'created_by' => null,
            ]);
            ModuleDocument::create([
                'module_folder_id' => $folder->id,
                'title' => $file->original_name,
                'file_id' => $file->id,
            ]);
        }

        Livewire::actingAs($this->user('Pegawai'))
            ->test(FileLibrary::class)
            ->assertSee('Folder Keuangan.xlsx')
            ->assertSee('Folder Kinerja.pdf');
    }

    public function test_filter_asal_menu_dan_tanggal_bekerja(): void
    {
        $this->file('arsip', 'internal', 'Lama.pdf', now()->subDays(10));
        $this->file('persuratan', 'internal', 'Baru.pdf', now());

        Livewire::actingAs($this->user('Pegawai'))
            ->test(FileLibrary::class)
            ->set('sourceModule', 'persuratan')
            ->assertSee('Baru.pdf')
            ->assertDontSee('Lama.pdf')
            ->set('sourceModule', '')
            ->set('dateFrom', now()->subDays(2)->toDateString())
            ->assertSee('Baru.pdf')
            ->assertDontSee('Lama.pdf');
    }

    public function test_semua_berkas_hanya_menyediakan_aksi_lihat_tanpa_edit(): void
    {
        $this->file('arsip', 'internal', 'Dokumen Umum.pdf');

        Livewire::actingAs($this->user('Super Admin'))
            ->test(FileLibrary::class)
            ->assertSee('Dokumen Umum.pdf')
            ->assertSee('Pratinjau')
            ->assertDontSee('Edit');
    }

    public function test_perpage_nol_tidak_error(): void
    {
        $this->file('arsip', 'internal', 'Dokumen.pdf');

        Livewire::actingAs($this->user('Pegawai'))
            ->test(FileLibrary::class)
            ->set('perPage', 0)
            ->assertOk()
            ->assertSee('Dokumen.pdf');
    }

    public function test_tanggal_tidak_valid_diabaikan(): void
    {
        $this->file('arsip', 'internal', 'Dokumen.pdf');

        Livewire::actingAs($this->user('Pegawai'))
            ->test(FileLibrary::class)
            ->set('dateFrom', 'bukan-tanggal')
            ->assertOk()
            ->assertSee('Dokumen.pdf');
    }

    public function test_berkas_kepegawaian_tetap_tersembunyi_meski_visibility_internal(): void
    {
        $this->file('kepegawaian', 'internal', 'SK Internal.pdf');

        Livewire::actingAs($this->user('Pegawai'))
            ->test(FileLibrary::class)
            ->assertDontSee('SK Internal.pdf');
    }

    public function test_rentang_tanggal_terbalik_tidak_error(): void
    {
        $this->file('arsip', 'internal', 'Dokumen.pdf');

        Livewire::actingAs($this->user('Pegawai'))
            ->test(FileLibrary::class)
            ->set('dateFrom', '2026-12-31')
            ->set('dateTo', '2026-01-01')
            ->assertOk()
            ->assertDontSee('Dokumen.pdf');
    }

    public function test_asal_menu_tak_dikenal_tidak_error(): void
    {
        $this->file('arsip', 'internal', 'Dokumen.pdf');

        Livewire::actingAs($this->user('Pegawai'))
            ->test(FileLibrary::class)
            ->set('sourceModule', 'tidak-ada')
            ->assertOk()
            ->assertDontSee('Dokumen.pdf');
    }

    private function user(string $role): User
    {
        $user = User::factory()->create(['username' => 'peran-'.Str::lower(Str::random(8))]);
        $user->assignRole($role);

        return $user;
    }

    private function file(string $module, string $visibility, string $name, $updatedAt = null): File
    {
        $file = File::create([
            'uuid' => (string) Str::uuid(),
            'original_name' => $name,
            'storage_disk' => 'local',
            'storage_path' => 'uji/'.$name,
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size_bytes' => 10,
            'uploaded_by' => User::factory()->create(['username' => 'unggah-'.Str::lower(Str::random(8))])->id,
            'source_module' => $module,
            'source_label' => ucfirst($module).' › Uji',
            'visibility' => $visibility,
        ]);

        if ($updatedAt) {
            $file->timestamps = false;
            $file->forceFill(['updated_at' => $updatedAt])->save();
        }

        return $file;
    }
}
