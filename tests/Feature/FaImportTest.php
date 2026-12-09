<?php

namespace Tests\Feature;

use App\Domain\Finance\Actions\ImportFaDetailAction;
use App\Domain\Finance\Exceptions\InvalidFaFileException;
use App\Domain\Finance\Models\BudgetFaImport;
use App\Domain\Finance\Models\BudgetFaRow;
use App\Domain\Finance\Support\RealizationAlert;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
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

        try {
            app(ImportFaDetailAction::class)->handle(FaExcelFixture::make(['header_pertama' => 'BUKAN LAPORAN FA']));
        } finally {
            $this->assertSame(0, BudgetFaImport::count());
            $this->assertSame([], Storage::disk('local')->files('fa-imports'));
        }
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
}
