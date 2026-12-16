<?php

namespace Tests\Feature;

use App\Domain\Finance\Actions\ImportFaDetailAction;
use App\Domain\Finance\Exceptions\InvalidFaFileException;
use App\Domain\Finance\Models\BudgetFaImport;
use App\Domain\Finance\Models\BudgetFaRow;
use App\Domain\Finance\Models\BudgetYear;
use App\Domain\Finance\Support\RealizationAlert;
use App\Livewire\Portal\Finance\FaImportManager;
use App\Livewire\Portal\Finance\FinanceDashboard;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\Support\FaExcelFixture;
use Tests\TestCase;

class FaImportTest extends TestCase
{
    use RefreshDatabase;

    private User $uploader;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->uploader = User::factory()->create(['username' => 'fa-uploader']);
        $this->actingAs($this->uploader);
    }

    public function test_snapshot_tables_and_relations_are_available(): void
    {
        $this->assertTrue(Schema::hasColumns('budget_fa_imports', [
            'year', 'period_label', 'period_date', 'version', 'status', 'source_file_id',
            'total_pagu', 'total_lock', 'total_realisasi_lalu', 'total_realisasi_ini',
            'total_realisasi', 'total_persentase', 'total_sisa', 'notes', 'published_at',
            'uploaded_by',
        ]));
        $this->assertTrue(Schema::hasColumns('budget_fa_rows', [
            'budget_fa_import_id', 'code', 'label', 'level', 'pagu_revisi', 'lock_pagu',
            'realisasi_periode_lalu', 'realisasi_periode_ini', 'realisasi_kumulatif',
            'persentase', 'sisa', 'is_included', 'sort_order',
        ]));

        $import = BudgetFaImport::create([
            'year' => 2026,
            'period_label' => 'Desember 2026',
            'version' => 1,
            'status' => BudgetFaImport::STATUS_DRAFT,
            'total_persentase' => 94.95,
            'uploaded_by' => User::factory()->create(['username' => 'fa-tester'])->id,
        ]);
        $import->rows()->createMany([
            ['code' => 'GG', 'label' => 'Program', 'level' => 'program', 'persentase' => 94.95, 'sort_order' => 1],
            ['code' => 'GG.2902', 'label' => 'Kegiatan', 'level' => 'kegiatan', 'persentase' => 99.5, 'sort_order' => 2],
        ]);

        $this->assertCount(2, $import->rows);
        $this->assertEquals(94.95, $import->totals()['total_persentase']);
        $this->assertNull(BudgetFaImport::activeForYear(2026));
        $this->assertInstanceOf(BudgetFaImport::class, BudgetFaRow::first()->import);
    }

    public function test_parser_menghasilkan_dua_puluh_baris_ringkasan(): void
    {
        $import = app(ImportFaDetailAction::class)->handle(FaExcelFixture::make());

        $codes = $import->rows->pluck('code')->all();

        $this->assertCount(20, $import->rows);
        $this->assertContains('GG', $codes);
        $this->assertContains('GG.2902', $codes);
        $this->assertContains('FAN.ZZ1', $codes);
        $this->assertContains('EBD.955', $codes);
        $this->assertContains('WA.2886', $codes);
        $this->assertFalse(collect($codes)->contains(fn ($code) => str_starts_with($code, '*')));
        $this->assertSame('program', $import->rows->firstWhere('code', 'GG')->level);
        $this->assertSame('kegiatan', $import->rows->firstWhere('code', 'EBD.955')->level);
    }

    public function test_total_diambil_dari_baris_sembilan_bukan_dari_jumlah_baris(): void
    {
        $import = app(ImportFaDetailAction::class)->handle(FaExcelFixture::make());

        $this->assertSame(8521801000.0, $import->totals()['total_pagu']);
        $this->assertSame(8091567127.0, $import->totals()['total_realisasi']);
        $this->assertSame(428438873.0, $import->totals()['total_sisa']);
        $this->assertSame(94.95, $import->totals()['total_persentase']);
        $this->assertSame(67.13, (float) $import->rows->firstWhere('code', 'GG.2897')->persentase);
    }

    public function test_berkas_dengan_header_salah_ditolak(): void
    {
        Storage::fake('local');

        $this->expectException(InvalidFaFileException::class);
        $this->expectExceptionMessage('Header laporan FA tidak dikenali.');

        try {
            app(ImportFaDetailAction::class)->handle(FaExcelFixture::make(['header_pertama' => 'BUKAN LAPORAN FA']));
        } finally {
            $this->assertSame(0, BudgetFaImport::count());
            $this->assertSame([], Storage::disk('local')->files('fa-imports'));
        }
    }

    public function test_judul_laporan_realisasi_sp2d_diterima(): void
    {
        $import = app(ImportFaDetailAction::class)->handle(
            FaExcelFixture::make(['header_pertama' => 'LAPORAN REALISASI SP2D TA 2026'])
        );

        $this->assertSame(2026, $import->year);
        $this->assertSame('Desember 2026', $import->period_label);
        $this->assertCount(20, $import->rows);
    }

    public function test_judul_laporan_fa_detail_diterima(): void
    {
        $import = app(ImportFaDetailAction::class)->handle(
            FaExcelFixture::make(['header_pertama' => 'LAPORAN FA DETAIL TA 2026'])
        );

        $this->assertSame(2026, $import->year);
        $this->assertCount(20, $import->rows);
    }

    public function test_judul_fa_setelah_baris_pengantar_diterima(): void
    {
        $import = app(ImportFaDetailAction::class)->handle(FaExcelFixture::make([
            'header_pertama' => 'LAPORAN REALISASI SP2D TA 2026',
            'baris_awal' => [['CATATAN INTERNAL']],
        ]));

        $this->assertSame(2026, $import->year);
        $this->assertCount(20, $import->rows);
    }

    public function test_judul_lama_ketersediaan_dana_diterima(): void
    {
        $import = app(ImportFaDetailAction::class)->handle(
            FaExcelFixture::make(['header_pertama' => 'LAPORAN KETERSEDIAAN DANA DETAIL TA 2026'])
        );

        $this->assertSame(2026, $import->year);
        $this->assertCount(20, $import->rows);
    }

    public function test_judul_mengandung_fa_bukan_kata_terpisah_ditolak(): void
    {
        $this->expectException(InvalidFaFileException::class);
        $this->expectExceptionMessage('Header laporan FA tidak dikenali.');

        app(ImportFaDetailAction::class)->handle(
            FaExcelFixture::make(['header_pertama' => 'LAPORAN FASILITAS TA 2026'])
        );
    }

    public function test_tahun_diambil_dari_periode_bila_judul_tanpa_tahun(): void
    {
        $import = app(ImportFaDetailAction::class)->handle(FaExcelFixture::make([
            'header_pertama' => 'LAPORAN REALISASI SP2D',
            'periode' => 'Periode Desember 2025',
        ]));

        $this->assertSame(2025, $import->year);
        $this->assertSame('Desember 2025', $import->period_label);
    }

    public function test_tahun_judul_yang_berbeda_dari_periode_ditolak(): void
    {
        $this->expectException(InvalidFaFileException::class);
        $this->expectExceptionMessage('Tahun anggaran pada judul dan periode FA tidak sesuai.');

        app(ImportFaDetailAction::class)->handle(FaExcelFixture::make([
            'header_pertama' => 'LAPORAN REALISASI SP2D TA 2025',
            'periode' => 'Periode Desember 2026',
        ]));
    }

    public function test_judul_valid_tanpa_penanda_struktur_ditolak(): void
    {
        $this->expectException(InvalidFaFileException::class);
        $this->expectExceptionMessage('Kolom wajib laporan FA tidak lengkap.');

        app(ImportFaDetailAction::class)->handle(FaExcelFixture::make([
            'header_pertama' => 'LAPORAN REALISASI SP2D TA 2026',
            'kolom_wajib' => 'Kolom Lain',
        ]));
    }

    public function test_berkas_dengan_total_hilang_ditolak(): void
    {
        $this->expectException(InvalidFaFileException::class);

        app(ImportFaDetailAction::class)->handle(FaExcelFixture::make(['total_realisasi' => null]));
    }

    public function test_alert_menggunakan_ambang_lima_puluh_tujuh_puluh_lima(): void
    {
        $this->assertSame('red', RealizationAlert::level(16.5));
        $this->assertSame('red', RealizationAlert::level(35.9));
        $this->assertSame('red', RealizationAlert::level(49.99));
        $this->assertSame('orange', RealizationAlert::level(50.0));
        $this->assertSame('orange', RealizationAlert::level(67.1));
        $this->assertSame('orange', RealizationAlert::level(74.99));
        $this->assertNull(RealizationAlert::level(75.0));
        $this->assertNull(RealizationAlert::level(98.4));
        $this->assertSame('Realisasi rendah', RealizationAlert::label('red'));
        $this->assertSame('Perlu perhatian', RealizationAlert::label('orange'));
        $this->assertSame('', RealizationAlert::label('none'));
    }

    public function test_kode_duplikat_ditandai_nonaktif(): void
    {
        $import = app(ImportFaDetailAction::class)->handle(FaExcelFixture::make([
            'tambah_baris' => [['GG.2902', 'Kegiatan duplikat', 'kegiatan']],
        ]));

        $this->assertCount(21, $import->rows);
        $this->assertFalse($import->rows->last()->is_included);
        $this->assertSame(1, $import->rows->where('code', 'GG.2902')->where('is_included', true)->count());
    }

    public function test_admin_dapat_unggah_dan_melihat_pratinjau(): void
    {
        $admin = $this->userWith('keuangan.manage');

        Livewire::actingAs($admin)
            ->test(FaImportManager::class, ['year' => 2026])
            ->set('faUpload', $this->upload())
            ->call('importFile')
            ->assertHasNoErrors()
            ->assertSet('rows', fn ($rows) => count($rows) === 20)
            ->assertSee('Pilih berkas .xlsx')
            ->assertSee('Terbitkan');

        $import = BudgetFaImport::firstOrFail();
        $this->assertSame(BudgetFaImport::STATUS_DRAFT, $import->status);
        $this->assertCount(20, $import->rows);
        Storage::disk('local')->assertExists($import->sourceFile->storage_path);
    }

    public function test_pratinjau_menampilkan_jumlah_baris_pakai(): void
    {
        $admin = $this->userWith('keuangan.manage');

        $component = Livewire::actingAs($admin)
            ->test(FaImportManager::class, ['year' => 2026])
            ->set('faUpload', $this->upload())
            ->call('importFile')
            ->assertSee('Jumlah baris Pakai')
            ->assertSee('14.424.032.000')
            ->assertSee('13.814.074.236')
            ->assertSee('606.367.764')
            ->assertSee('95,77%');

        $component->set('rows.0.is_included', false)
            ->assertSee('9.210.894.000')
            ->assertSee('8.772.376.216')
            ->assertSee('436.722.784');
    }

    public function test_pratinjau_menampilkan_keterangan_fallback_bila_tidak_ada_baris_pakai(): void
    {
        $admin = $this->userWith('keuangan.manage');

        $component = Livewire::actingAs($admin)
            ->test(FaImportManager::class, ['year' => 2026])
            ->set('faUpload', $this->upload())
            ->call('importFile');

        foreach (array_keys($component->get('rows')) as $index) {
            $component->set("rows.$index.is_included", false);
        }

        $component->assertSee('Tidak ada baris Pakai; card dashboard memakai total tersimpan snapshot.');
    }

    public function test_admin_dapat_mengedit_baris_dan_menyimpan_draf(): void
    {
        $admin = $this->userWith('keuangan.manage');

        $component = Livewire::actingAs($admin)
            ->test(FaImportManager::class, ['year' => 2026])
            ->set('faUpload', $this->upload())
            ->call('importFile');

        $rowId = $component->get('rows')[1]['id'];

        $component->set('rows.1.label', 'Uraian koreksi operator')
            ->call('saveDraft')
            ->assertHasNoErrors();

        $this->assertSame('Uraian koreksi operator', BudgetFaRow::findOrFail($rowId)->label);
        $this->assertSame(BudgetFaImport::STATUS_DRAFT, BudgetFaImport::firstOrFail()->status);
    }

    public function test_admin_dapat_menambah_baris_baru_pada_draf(): void
    {
        $admin = $this->userWith('keuangan.manage');

        $component = Livewire::actingAs($admin)
            ->test(FaImportManager::class, ['year' => 2026])
            ->set('faUpload', $this->upload())
            ->call('importFile')
            ->call('addRow');

        $last = count($component->get('rows')) - 1;
        $component->set("rows.$last.code", 'GG.9999')
            ->set("rows.$last.label", 'Kegiatan tambahan operator')
            ->set("rows.$last.pagu_revisi", 1000000)
            ->call('saveDraft')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('budget_fa_rows', ['code' => 'GG.9999', 'label' => 'Kegiatan tambahan operator']);
        $this->assertSame(21, BudgetFaImport::firstOrFail()->rows()->count());
    }

    public function test_simpan_draf_kedua_kali_tidak_menduplikasi_baris_baru(): void
    {
        $admin = $this->userWith('keuangan.manage');

        $component = Livewire::actingAs($admin)
            ->test(FaImportManager::class, ['year' => 2026])
            ->set('faUpload', $this->upload())
            ->call('importFile')
            ->call('addRow');

        $last = count($component->get('rows')) - 1;
        $component->set("rows.$last.code", 'GG.9998')
            ->set("rows.$last.label", 'Kegiatan simpan ulang')
            ->call('saveDraft')
            ->call('saveDraft')
            ->assertHasNoErrors();

        $this->assertSame(21, BudgetFaImport::firstOrFail()->rows()->count());
        $this->assertSame(1, BudgetFaRow::where('code', 'GG.9998')->count());
    }

    public function test_menghapus_baris_dan_menyimpan_draf_menghapusnya_dari_snapshot(): void
    {
        $admin = $this->userWith('keuangan.manage');

        $component = Livewire::actingAs($admin)
            ->test(FaImportManager::class, ['year' => 2026])
            ->set('faUpload', $this->upload())
            ->call('importFile');

        $removedId = $component->get('rows')[1]['id'];
        $component->call('removeRow', 1)
            ->call('saveDraft')
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('budget_fa_rows', ['id' => $removedId]);
        $this->assertSame(19, BudgetFaImport::firstOrFail()->rows()->count());
    }

    public function test_publikasi_menolak_draf_tanpa_baris_aktif(): void
    {
        $admin = $this->userWith('keuangan.manage');

        $component = Livewire::actingAs($admin)
            ->test(FaImportManager::class, ['year' => 2026])
            ->set('faUpload', $this->upload())
            ->call('importFile');

        foreach (array_keys($component->get('rows')) as $index) {
            $component->set("rows.$index.is_included", false);
        }

        $component->call('publish')->assertHasErrors('rows');
        $this->assertSame(BudgetFaImport::STATUS_DRAFT, BudgetFaImport::firstOrFail()->status);
    }

    public function test_total_periode_kosong_disimpan_sebagai_nol(): void
    {
        $import = app(ImportFaDetailAction::class)->handle($this->upload([
            'total_lock' => null,
            'total_realisasi_lalu' => null,
            'total_realisasi_ini' => null,
        ]));

        $this->assertSame(0.0, $import->totals()['total_lock']);
        $this->assertSame(0.0, $import->totals()['total_realisasi_lalu']);
        $this->assertSame(0.0, $import->totals()['total_realisasi_ini']);
    }

    public function test_upload_tahun_berbeda_ditolak_sebelum_membuat_snapshot(): void
    {
        $admin = $this->userWith('keuangan.manage');

        Livewire::actingAs($admin)
            ->test(FaImportManager::class, ['year' => 2026])
            ->set('faUpload', $this->upload(['tahun' => 2025]))
            ->call('importFile')
            ->assertHasErrors('faUpload');

        $this->assertSame(0, BudgetFaImport::count());
    }

    public function test_publikasi_mengarsipkan_snapshot_tahun_sama(): void
    {
        $admin = $this->userWith('keuangan.manage');

        $first = app(ImportFaDetailAction::class)->handle($this->upload());
        $first->update(['status' => BudgetFaImport::STATUS_PUBLISHED, 'published_at' => now()->subMinute()]);

        $second = app(ImportFaDetailAction::class)->handle($this->upload());

        Livewire::actingAs($admin)
            ->test(FaImportManager::class, ['year' => 2026])
            ->call('loadImport', $second->id)
            ->call('publish')
            ->assertHasNoErrors();

        $this->assertSame(BudgetFaImport::STATUS_ARCHIVED, $first->fresh()->status);
        $this->assertSame(BudgetFaImport::STATUS_PUBLISHED, $second->fresh()->status);
        $this->assertSame(1, BudgetFaImport::where('status', BudgetFaImport::STATUS_PUBLISHED)->where('year', 2026)->count());
        $this->assertSame($second->id, BudgetFaImport::activeForYear(2026)?->id);
    }

    public function test_riwayat_tidak_menampilkan_tombol_jadikan_aktif(): void
    {
        $admin = $this->userWith('keuangan.manage');
        $published = app(ImportFaDetailAction::class)->handle($this->upload());
        $published->update(['status' => BudgetFaImport::STATUS_PUBLISHED, 'published_at' => now()->subMinute()]);
        $archived = app(ImportFaDetailAction::class)->handle($this->upload());
        $archived->update(['status' => BudgetFaImport::STATUS_ARCHIVED]);

        Livewire::actingAs($admin)
            ->test(FaImportManager::class, ['year' => 2026])
            ->assertDontSee('Jadikan aktif')
            ->assertSee('Lihat')
            ->assertSee('Duplikat');
    }

    public function test_riwayat_menampilkan_waktu_dalam_wib(): void
    {
        $admin = $this->userWith('keuangan.manage');
        $import = app(ImportFaDetailAction::class)->handle($this->upload());
        $import->timestamps = false;
        $import->forceFill(['created_at' => '2026-12-16 10:24:38'])->save();

        Livewire::actingAs($admin)
            ->test(FaImportManager::class, ['year' => 2026])
            ->assertSee('16 Dec 2026 10:24')
            ->assertDontSee('16 Dec 2026 03:24');
    }

    public function test_aksi_activate_sudah_dihapus(): void
    {
        $this->assertFalse(method_exists(FaImportManager::class, 'activate'));
    }

    public function test_duplikat_menjadi_draf_dan_terbit_baru_menjadi_aktif(): void
    {
        $admin = $this->userWith('keuangan.manage');

        $published = app(ImportFaDetailAction::class)->handle($this->upload());
        $published->update(['status' => BudgetFaImport::STATUS_PUBLISHED, 'published_at' => now()->subMinute()]);

        $component = Livewire::actingAs($admin)->test(FaImportManager::class, ['year' => 2026]);

        $component->call('duplicate', $published->id)->assertHasNoErrors();
        $draftId = $component->get('currentImportId');

        $this->assertNotNull($draftId);
        $this->assertNotSame($published->id, $draftId);
        $this->assertSame(BudgetFaImport::STATUS_DRAFT, BudgetFaImport::findOrFail($draftId)->status);
        $this->assertSame(2, (int) BudgetFaImport::findOrFail($draftId)->version);

        $component->call('publish')->assertHasNoErrors();

        $this->assertSame(BudgetFaImport::STATUS_ARCHIVED, $published->fresh()->status);
        $this->assertSame(BudgetFaImport::STATUS_PUBLISHED, BudgetFaImport::findOrFail($draftId)->status);
        $this->assertSame($draftId, BudgetFaImport::activeForYear(2026)?->id);
        $this->assertSame(2, BudgetFaImport::count());
    }

    public function test_publikasi_menolak_total_pagu_nol(): void
    {
        $admin = $this->userWith('keuangan.manage');

        $component = Livewire::actingAs($admin)
            ->test(FaImportManager::class, ['year' => 2026])
            ->set('faUpload', $this->upload())
            ->call('importFile');

        $component->set('totals.total_pagu', 0)
            ->call('publish')
            ->assertHasErrors('totals.total_pagu');
    }

    public function test_akses_impot_dibatasi_permission(): void
    {
        $viewer = $this->userWith('keuangan.view');

        Livewire::actingAs($viewer)
            ->test(FaImportManager::class, ['year' => 2026])
            ->call('importFile')
            ->assertForbidden();
    }

    public function test_kpi_memakai_snapshot_aktif(): void
    {
        $viewer = $this->userWith('keuangan.view');
        BudgetYear::create(['year' => 2026, 'initial_ceiling' => 100000000]);
        $this->publishedImport();

        Livewire::actingAs($viewer)
            ->test(FinanceDashboard::class)
            ->assertViewHas('summary', fn ($summary) => $summary['current_ceiling'] === 14424032000.0
                && $summary['total_realizations'] === 13814074236.0
                && $summary['remaining_budget'] === 606367764.0
                && $summary['realization_percentage'] === 95.77
                && $summary['fa_period_label'] === 'Desember 2026'
                && $summary['fa_lock'] === 3590000.0
                && $summary['fa_realisasi_lalu'] === 13704170622.0
                && $summary['fa_realisasi_ini'] === 109903614.0
                && $summary['latest_revision_number'] === null);
    }

    public function test_kpi_mengabaikan_baris_tanpa_pakai(): void
    {
        $viewer = $this->userWith('keuangan.view');
        BudgetYear::create(['year' => 2026, 'initial_ceiling' => 100000000]);
        $import = $this->publishedImport();
        $import->rows()->where('code', 'GG.2897')->update(['is_included' => false]);

        Livewire::actingAs($viewer)
            ->test(FinanceDashboard::class)
            ->assertViewHas('summary', fn ($summary) => $summary['current_ceiling'] === 14422012000.0
                && $summary['total_realizations'] === 13812718236.0
                && $summary['remaining_budget'] === 605703764.0
                && $summary['realization_percentage'] === 95.78);
    }

    public function test_kpi_fallback_ke_total_tersimpan_bila_tidak_ada_baris_aktif(): void
    {
        $viewer = $this->userWith('keuangan.view');
        BudgetYear::create(['year' => 2026, 'initial_ceiling' => 100000000]);
        $import = $this->publishedImport();
        $import->rows()->update(['is_included' => false]);

        Livewire::actingAs($viewer)
            ->test(FinanceDashboard::class)
            ->assertViewHas('summary', fn ($summary) => $summary['current_ceiling'] === 8521801000.0
                && $summary['total_realizations'] === 8091567127.0
                && $summary['remaining_budget'] === 428438873.0
                && $summary['realization_percentage'] === 94.95);
    }

    public function test_grafik_alert_dan_catatan_tampil(): void
    {
        $viewer = $this->userWith('keuangan.view');
        BudgetYear::create(['year' => 2026, 'initial_ceiling' => 100000000]);
        $this->publishedImport();

        Livewire::actingAs($viewer)
            ->test(FinanceDashboard::class)
            ->assertViewHas('faChart', fn ($chart) => count($chart['labels']) === 19 && $chart['alert_count'] === 2)
            ->assertSee('Grafik Realisasi')
            ->assertSee('2 kegiatan memiliki realisasi di bawah 50%')
            ->assertSee('untuk melihat detailnya silahkan buka FA detail terbaru')
            ->assertSee('Impor FA');
    }

    public function test_tampilan_keuangan_hanya_menampilkan_impor_fa_dan_penanda_realisasi_rendah(): void
    {
        $viewer = $this->userWith('keuangan.view');
        BudgetYear::create(['year' => 2026, 'initial_ceiling' => 100000000]);
        $this->publishedImport();

        Livewire::actingAs($viewer)
            ->test(FinanceDashboard::class)
            ->assertSee('Impor FA')
            ->assertSee('Perlu perhatian')
            ->assertDontSee('Rincian Kegiatan / Akun')
            ->assertDontSee('Riwayat Revisi')
            ->assertDontSee('Riwayat Realisasi')
            ->assertSee('GG.2897');
    }

    public function test_atribut_grafik_berisi_json_yang_valid(): void
    {
        $viewer = $this->userWith('keuangan.view');
        BudgetYear::create(['year' => 2026, 'initial_ceiling' => 100000000]);
        $this->publishedImport();

        $html = Livewire::actingAs($viewer)
            ->test(FinanceDashboard::class)
            ->html();

        preg_match('/data-chart="([^"]*)"/', $html, $matches);
        $this->assertNotEmpty($matches[1] ?? '', 'Atribut data-chart tidak ditemukan pada canvas grafik.');

        $chart = json_decode(html_entity_decode($matches[1], ENT_QUOTES), true, 512, JSON_THROW_ON_ERROR);
        $this->assertCount(19, $chart['labels']);
        $this->assertSame('GG.2897', $chart['labels'][0]);
        $this->assertCount(19, $chart['pagu']);
    }

    public function test_tanpa_snapshot_kpi_tetap_memakai_service_lama(): void
    {
        $viewer = $this->userWith('keuangan.view');
        BudgetYear::create(['year' => 2026, 'initial_ceiling' => 100000000]);

        Livewire::actingAs($viewer)
            ->test(FinanceDashboard::class)
            ->assertViewHas('faChart', null)
            ->assertViewHas('summary', fn ($summary) => $summary['current_ceiling'] === 100000000.0);
    }

    private function publishedImport(): BudgetFaImport
    {
        $import = app(ImportFaDetailAction::class)->handle($this->upload());
        $import->update(['status' => BudgetFaImport::STATUS_PUBLISHED, 'published_at' => now()]);

        return $import;
    }

    private function upload(array $overrides = []): UploadedFile
    {
        $fixture = FaExcelFixture::make($overrides);

        return UploadedFile::fake()->createWithContent('Laporan Fa(asli).xlsx', file_get_contents($fixture->getRealPath()));
    }

    private function userWith(string $permission): User
    {
        $user = User::factory()->create(['username' => 'fa-'.str_replace('.', '-', $permission).'-'.fake()->unique()->numberBetween(1, 99999)]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate($permission, 'web');
        $user->givePermissionTo($permission);

        return $user;
    }
}
