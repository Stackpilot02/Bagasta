<?php

namespace Tests\Feature;

use App\Domain\Finance\Models\BudgetFaImport;
use App\Domain\Finance\Models\BudgetFaRow;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FaImportTest extends TestCase
{
    use RefreshDatabase;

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
}
