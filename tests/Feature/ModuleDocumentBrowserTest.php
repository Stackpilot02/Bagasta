<?php

namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Shared\Models\File;
use App\Domain\Shared\Models\ModuleDocument;
use App\Domain\Shared\Models\ModuleFolder;
use App\Domain\Shared\Services\ModuleDocumentBrowser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ModuleDocumentBrowserTest extends TestCase
{
    use RefreshDatabase;

    private function folder(string $moduleKey, string $name, ?int $parentId = null): ModuleFolder
    {
        return ModuleFolder::create([
            'module_key' => $moduleKey,
            'parent_id' => $parentId,
            'name' => $name,
        ]);
    }

    private function file(User $user, string $name, ?string $extension): File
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

    public function test_daftar_lintas_folder_dengan_path_dan_urutan(): void
    {
        $user = User::factory()->create(['username' => 'pemilik_berkas']);

        $induk = $this->folder('bmn', 'Dokumen Lelang');
        $anak = $this->folder('bmn', '2026', $induk->id);
        $lain = $this->folder('bmn', 'Sertifikat');
        $folderModulLain = $this->folder('keuangan', 'Dokumen Lain');

        $this->document($induk, 'Dokumen Induk', ['created_by' => $user->id]);
        $this->document($anak, 'Dokumen Anak', ['created_by' => $user->id]);
        $this->document($lain, 'Dokumen Sertifikat', ['created_by' => $user->id]);
        $this->document($folderModulLain, 'Dokumen Modul Lain', ['created_by' => $user->id]);

        $hasil = app(ModuleDocumentBrowser::class)->browse('bmn');

        $this->assertSame(3, $hasil['total']);
        $this->assertSame(3, $hasil['module_total']);
        $this->assertSame(
            ['Dokumen Sertifikat', 'Dokumen Anak', 'Dokumen Induk'],
            $hasil['documents']->pluck('title')->all()
        );
        $this->assertSame('Dokumen Lelang', $hasil['folder_paths'][$induk->id]);
        $this->assertSame('Dokumen Lelang › 2026', $hasil['folder_paths'][$anak->id]);
        $this->assertArrayNotHasKey($folderModulLain->id, $hasil['folder_paths']);
        $this->assertStringNotContainsString('Dokumen Modul Lain', $hasil['documents']->pluck('title')->implode(','));

        $terlama = app(ModuleDocumentBrowser::class)->browse('bmn', [], 'oldest');
        $this->assertSame(
            ['Dokumen Induk', 'Dokumen Anak', 'Dokumen Sertifikat'],
            $terlama['documents']->pluck('title')->all()
        );

        $judul = app(ModuleDocumentBrowser::class)->browse('bmn', [], 'title');
        $this->assertSame(
            ['Dokumen Anak', 'Dokumen Induk', 'Dokumen Sertifikat'],
            $judul['documents']->pluck('title')->all()
        );
    }

    public function test_filter_folder_induk_mencakup_subfolder_dan_folder_lain_modul_diabaikan(): void
    {
        $induk = $this->folder('bmn', 'Dokumen Lelang');
        $anak = $this->folder('bmn', '2026', $induk->id);
        $lain = $this->folder('bmn', 'Sertifikat');
        $modulLain = $this->folder('keuangan', 'Dokumen Lain');

        $this->document($induk, 'Dokumen Induk');
        $this->document($anak, 'Dokumen Anak');
        $this->document($lain, 'Dokumen Lain');
        $this->document($modulLain, 'Dokumen Keuangan');

        $service = app(ModuleDocumentBrowser::class);

        $hasil = $service->browse('bmn', ['folder_id' => $induk->id]);
        $this->assertSame(2, $hasil['total']);
        $this->assertEqualsCanonicalizing(
            ['Dokumen Induk', 'Dokumen Anak'],
            $hasil['documents']->pluck('title')->all()
        );

        $dariModulLain = $service->browse('bmn', ['folder_id' => $modulLain->id]);
        $this->assertSame(3, $dariModulLain['total']);
    }

    public function test_pencarian_menemukan_judul_deskripsi_berkas_pegawai_folder_dan_wildcard_literal(): void
    {
        $user = User::factory()->create(['username' => 'admin_cari']);
        $pegawai = Employee::create([
            'nip' => '199001012020011001',
            'name' => 'Jhoni Pencarian',
            'employment_status' => 'PNS',
            'is_active' => true,
        ]);

        $folder = $this->folder('kinerja', 'SKP Bulanan');
        $anak = $this->folder('kinerja', 'Arsip SKP', $folder->id);
        $pdf = $this->file($user, 'nama-berkas.pdf', 'pdf');
        $xlsx = $this->file($user, 'lain.xlsx', 'xlsx');

        $this->document($folder, 'Laporan Tahunan', [
            'description' => 'berisi data khusus',
            'employee_id' => $pegawai->id,
            'file_id' => $pdf->id,
            'created_by' => $user->id,
        ]);
        $this->document($anak, 'Dokumen Lain', [
            'file_id' => $xlsx->id,
            'created_by' => $user->id,
        ]);
        $this->document($folder, 'Diskon 100% Spesial', ['created_by' => $user->id]);

        $service = app(ModuleDocumentBrowser::class);

        $this->assertSame(1, $service->browse('kinerja', ['search' => 'Tahunan'])['total']);
        $this->assertSame(1, $service->browse('kinerja', ['search' => 'khusus'])['total']);
        $this->assertSame(1, $service->browse('kinerja', ['search' => 'Jhoni'])['total']);
        $this->assertSame(1, $service->browse('kinerja', ['search' => 'Arsip SKP'])['total']);
        $this->assertSame(1, $service->browse('kinerja', ['search' => 'berkas.pdf'])['total']);
        $this->assertSame(1, $service->browse('kinerja', ['search' => '%'])['total']);
        $this->assertSame(0, $service->browse('kinerja', ['search' => '_'])['total']);
        $this->assertSame(0, $service->browse('kinerja', ['search' => 'tidak_ada'])['total']);
    }

    public function test_facet_tahun_pegawai_tipe_pengunggah_menghitung_dan_memfilter(): void
    {
        $userSatu = User::factory()->create(['username' => 'pengunggah_satu']);
        $userDua = User::factory()->create(['username' => 'pengunggah_dua']);
        $pegawaiSatu = Employee::create(['nip' => '199001012020011011', 'name' => 'Alpha Pegawai', 'employment_status' => 'PNS', 'is_active' => true]);
        $pegawaiDua = Employee::create(['nip' => '199001012020011012', 'name' => 'Beta Pegawai', 'employment_status' => 'PNS', 'is_active' => true]);

        $folder = $this->folder('kinerja', 'SKP');
        $pdf = $this->file($userSatu, 'satu.pdf', 'pdf');
        $xlsx = $this->file($userDua, 'dua.xlsx', 'xlsx');

        $this->document($folder, 'Dokumen 2026', [
            'period_year' => 2026,
            'period_month' => 11,
            'employee_id' => $pegawaiSatu->id,
            'file_id' => $pdf->id,
            'created_by' => $userSatu->id,
        ]);
        $this->document($folder, 'Dokumen 2025', [
            'period_year' => 2025,
            'employee_id' => $pegawaiDua->id,
            'file_id' => $xlsx->id,
            'created_by' => $userDua->id,
        ]);
        $this->document($folder, 'Tautan Luar', [
            'external_url' => 'https://contoh.go.id/tautan',
            'created_by' => $userSatu->id,
        ]);

        $service = app(ModuleDocumentBrowser::class);
        $hasil = $service->browse('kinerja');

        $this->assertTrue($hasil['has_tagged_documents']);
        $this->assertSame([2026 => 1, 2025 => 1], $hasil['years']);
        $this->assertSame(1, collect($hasil['employees'])->firstWhere('id', $pegawaiSatu->id)['count']);
        $this->assertSame(1, collect($hasil['employees'])->firstWhere('id', $pegawaiDua->id)['count']);
        $this->assertSame(['pdf' => 1, 'excel' => 1, 'link' => 1], array_map(fn ($tipe) => $tipe['count'], $hasil['types']));
        $this->assertSame('Tautan Eksternal', $hasil['types']['link']['label']);
        $this->assertSame(2, collect($hasil['uploaders'])->firstWhere('id', $userSatu->id)['count']);
        $this->assertSame(1, collect($hasil['uploaders'])->firstWhere('id', $userDua->id)['count']);

        $tahun2026 = $service->browse('kinerja', ['year' => 2026]);
        $this->assertSame(['Dokumen 2026'], $tahun2026['documents']->pluck('title')->all());

        $gabunganKosong = $service->browse('kinerja', ['year' => 2026, 'employee_id' => $pegawaiDua->id]);
        $this->assertSame(0, $gabunganKosong['total']);
        $opsiPegawaiDua = collect($gabunganKosong['employees'])->firstWhere('id', $pegawaiDua->id);
        $this->assertNotNull($opsiPegawaiDua, 'Pegawai terpilih tetap tampil walau count 0.');
        $this->assertSame(0, $opsiPegawaiDua['count']);

        $tautan = $service->browse('kinerja', ['type' => 'link']);
        $this->assertSame(['Tautan Luar'], $tautan['documents']->pluck('title')->all());

        $pengunggah = $service->browse('kinerja', ['uploader_id' => $userSatu->id]);
        $this->assertEqualsCanonicalizing(['Dokumen 2026', 'Tautan Luar'], $pengunggah['documents']->pluck('title')->all());

        $lengkap = $service->browse('kinerja', [
            'year' => 2026,
            'employee_id' => $pegawaiSatu->id,
            'type' => 'pdf',
            'uploader_id' => $userSatu->id,
        ]);
        $this->assertSame(['Dokumen 2026'], $lengkap['documents']->pluck('title')->all());
    }

    public function test_tree_folder_hanya_root_dan_anak_yang_dibuka(): void
    {
        $a = $this->folder('bmn', 'A Root');
        $b = $this->folder('bmn', 'B Child', $a->id);
        $c = $this->folder('bmn', 'C Root');
        $this->document($b, 'Dokumen Anak');

        $service = app(ModuleDocumentBrowser::class);

        $kosong = $service->browse('bmn', ['expanded_folder_ids' => []]);
        $this->assertSame([$a->id, $c->id], array_column($kosong['folder_tree'], 'id'));

        $opened = $service->browse('bmn', ['expanded_folder_ids' => [$a->id]]);
        $this->assertSame([$a->id, $b->id, $c->id], array_column($opened['folder_tree'], 'id'));

        $selected = $service->browse('bmn', ['folder_id' => $b->id, 'expanded_folder_ids' => []]);
        $this->assertSame([$a->id, $b->id, $c->id], array_column($selected['folder_tree'], 'id'));
        $this->assertSame([$a->id], $selected['expanded_folder_ids']);
        $this->assertSame(0, $selected['folder_tree'][0]['depth']);
        $this->assertTrue($selected['folder_tree'][0]['expanded']);
        $this->assertSame($b->name, $selected['folder_path_segments'][$b->id][1]['name']);
    }

    public function test_id_expanded_invalid_dan_parent_lintas_modul_dinormalisasi(): void
    {
        $root = $this->folder('bmn', 'Root Valid');
        $anak = $this->folder('bmn', 'Anak Valid', $root->id);
        $indukAsing = $this->folder('keuangan', 'Induk Modul Lain');
        $orphan = $this->folder('bmn', 'Anak Orphan', $indukAsing->id);

        $hasil = app(ModuleDocumentBrowser::class)->browse('bmn', [
            'expanded_folder_ids' => [$root->id, '1.9', '1e2', 'x', $indukAsing->id, $root->id],
        ]);

        $this->assertSame([$root->id], $hasil['expanded_folder_ids']);
        $ids = array_column($hasil['folder_tree'], 'id');
        $this->assertCount(3, $ids);
        $this->assertEqualsCanonicalizing([$root->id, $anak->id, $orphan->id], $ids);
        $nodeOrphan = collect($hasil['folder_tree'])->firstWhere('id', $orphan->id);
        $this->assertSame(0, $nodeOrphan['depth']);
        $this->assertSame('Anak Orphan', $hasil['folder_path_segments'][$orphan->id][0]['name']);
    }

    public function test_tree_folder_kosong_tetap_dapat_dibuka(): void
    {
        $parent = $this->folder('bmn', 'Kosong');
        $child = $this->folder('bmn', 'Anak', $parent->id);

        $hasil = app(ModuleDocumentBrowser::class)->browse('bmn', [
            'expanded_folder_ids' => [$parent->id],
        ]);
        $tree = collect($hasil['folder_tree']);
        $nodeParent = $tree->firstWhere('id', $parent->id);
        $nodeChild = $tree->firstWhere('id', $child->id);

        $this->assertNotNull($nodeParent);
        $this->assertNotNull($nodeChild);
        $this->assertSame(1, $nodeChild['depth']);
        $this->assertSame(0, $nodeParent['count']);
        $this->assertSame(0, $nodeParent['total']);
    }

    public function test_ekstensi_huruf_besar_dan_escape_seru_konsisten_saat_memfilter(): void
    {
        $user = User::factory()->create(['username' => 'admin_ekstensi']);
        $folder = $this->folder('bmn', 'Dokumen Lelang');
        $pdfBesar = $this->file($user, 'besar.PDF', 'PDF');

        $this->document($folder, 'Dokumen Ekstensi Besar', [
            'file_id' => $pdfBesar->id,
            'created_by' => $user->id,
        ]);
        $this->document($folder, 'Judul Dengan ! Seru', ['created_by' => $user->id]);

        $service = app(ModuleDocumentBrowser::class);

        $semua = $service->browse('bmn');
        $this->assertSame(1, $semua['types']['pdf']['count']);
        $this->assertSame(1, $semua['types']['link']['count']);

        $pdf = $service->browse('bmn', ['type' => 'pdf']);
        $this->assertSame(['Dokumen Ekstensi Besar'], $pdf['documents']->pluck('title')->all());

        $seru = $service->browse('bmn', ['search' => '!']);
        $this->assertSame(['Judul Dengan ! Seru'], $seru['documents']->pluck('title')->all());
    }

    public function test_pohon_folder_memisahkan_folder_kosong_dan_menghitung_subtree(): void
    {
        $induk = $this->folder('bmn', 'Induk');
        $anak = $this->folder('bmn', 'Anak', $induk->id);
        $kosong = $this->folder('bmn', 'Kosong');
        $kosongAnak = $this->folder('bmn', 'Kosong Anak', $kosong->id);

        $this->document($anak, 'Dokumen Anak');

        $service = app(ModuleDocumentBrowser::class);
        $hasil = $service->browse('bmn');

        $idFolder = collect($hasil['folders'])->pluck('count', 'id');
        $this->assertSame(1, $idFolder[$induk->id]);
        $this->assertSame(1, $idFolder[$anak->id]);
        $this->assertNotContains($kosong->id, collect($hasil['folders'])->pluck('id')->all());
        $this->assertEqualsCanonicalizing([$kosong->id, $kosongAnak->id], collect($hasil['empty_folders'])->pluck('id')->all());
        $this->assertSame('Kosong › Kosong Anak', collect($hasil['empty_folders'])->firstWhere('id', $kosongAnak->id)['path']);

        $tanpaHasil = $service->browse('bmn', ['year' => 2030]);
        $this->assertSame(0, $tanpaHasil['total']);
        $this->assertSame(2, count($tanpaHasil['folders']));
        $this->assertSame(0, collect($tanpaHasil['folders'])->firstWhere('id', $induk->id)['count']);
    }
}
