<?php

namespace Tests\Unit\Domain\Finance;

use App\Domain\Finance\Models\BudgetFaImport;
use App\Domain\Finance\Models\BudgetFaRow;
use App\Domain\Finance\Services\FaSummaryService;
use Illuminate\Database\Eloquent\Collection;
use Tests\TestCase;

class FaSummaryServiceTest extends TestCase
{
    private function row(array $attributes): BudgetFaRow
    {
        return new BudgetFaRow($attributes);
    }

    private function import(array $attributes, array $rows = []): BudgetFaImport
    {
        $import = new BudgetFaImport($attributes);
        $import->setRelation('rows', new Collection($rows));

        return $import;
    }

    public function test_apply_to_summary_menghitung_total_dari_baris_included(): void
    {
        $import = $this->import(
            ['period_label' => 'Triwulan I 2026'],
            [
                $this->row([
                    'level' => 'kegiatan',
                    'is_included' => true,
                    'pagu_revisi' => 1000,
                    'realisasi_kumulatif' => 400,
                    'sisa' => 600,
                    'lock_pagu' => 50,
                    'realisasi_periode_lalu' => 150,
                    'realisasi_periode_ini' => 250,
                ]),
                $this->row([
                    'level' => 'kegiatan',
                    'is_included' => true,
                    'pagu_revisi' => 500,
                    'realisasi_kumulatif' => 100,
                    'sisa' => 400,
                    'lock_pagu' => 0,
                    'realisasi_periode_lalu' => 40,
                    'realisasi_periode_ini' => 60,
                ]),
                $this->row([
                    'level' => 'kegiatan',
                    'is_included' => false,
                    'pagu_revisi' => 9999,
                    'realisasi_kumulatif' => 9999,
                    'sisa' => 0,
                    'lock_pagu' => 9999,
                    'realisasi_periode_lalu' => 9999,
                    'realisasi_periode_ini' => 9999,
                ]),
            ],
        );

        $summary = app(FaSummaryService::class)->applyToSummary([
            'budget_year' => '2026',
            'current_ceiling' => 123,
            'latest_revision_number' => 3,
            'fa_period_label' => null,
        ], $import);

        $this->assertSame('2026', $summary['budget_year']);
        $this->assertSame(1500.0, $summary['current_ceiling']);
        $this->assertSame(500.0, $summary['total_realizations']);
        $this->assertSame(1000.0, $summary['remaining_budget']);
        $this->assertSame(33.33, $summary['realization_percentage']);
        $this->assertNull($summary['latest_revision_number']);
        $this->assertSame('Triwulan I 2026', $summary['fa_period_label']);
        $this->assertSame(50.0, $summary['fa_lock']);
        $this->assertSame(190.0, $summary['fa_realisasi_lalu']);
        $this->assertSame(310.0, $summary['fa_realisasi_ini']);
    }

    public function test_apply_to_summary_memakai_total_tersimpan_bila_tidak_ada_baris_included(): void
    {
        $import = $this->import(
            [
                'period_label' => 'Triwulan II 2026',
                'total_pagu' => 2000,
                'total_realisasi' => 700,
                'total_sisa' => 1300,
                'total_persentase' => 35,
                'total_lock' => 100,
                'total_realisasi_lalu' => 300,
                'total_realisasi_ini' => 400,
            ],
            [
                $this->row([
                    'level' => 'kegiatan',
                    'is_included' => false,
                    'pagu_revisi' => 9999,
                    'realisasi_kumulatif' => 9999,
                ]),
            ],
        );

        $summary = app(FaSummaryService::class)->applyToSummary([
            'latest_revision_number' => 2,
            'fa_period_label' => 'lama',
        ], $import);

        $this->assertSame(2000.0, $summary['current_ceiling']);
        $this->assertSame(700.0, $summary['total_realizations']);
        $this->assertSame(1300.0, $summary['remaining_budget']);
        $this->assertSame(35.0, $summary['realization_percentage']);
        $this->assertNull($summary['latest_revision_number']);
        $this->assertSame('Triwulan II 2026', $summary['fa_period_label']);
        $this->assertSame(100.0, $summary['fa_lock']);
        $this->assertSame(300.0, $summary['fa_realisasi_lalu']);
        $this->assertSame(400.0, $summary['fa_realisasi_ini']);
    }

    public function test_apply_to_summary_mengamankan_persentase_saat_pagu_nol(): void
    {
        $import = $this->import([], [
            $this->row([
                'level' => 'kegiatan',
                'is_included' => true,
                'pagu_revisi' => 0,
                'realisasi_kumulatif' => 0,
                'sisa' => 0,
                'lock_pagu' => 0,
                'realisasi_periode_lalu' => 0,
                'realisasi_periode_ini' => 0,
            ]),
        ]);

        $summary = app(FaSummaryService::class)->applyToSummary([], $import);

        $this->assertSame(0.0, $summary['realization_percentage']);
    }

    public function test_chart_data_hanya_memakai_kegiatan_dan_menghitung_alert(): void
    {
        $import = $this->import([], [
            $this->row([
                'level' => 'kegiatan',
                'is_included' => true,
                'code' => 'K-01',
                'label' => 'Kegiatan Satu',
                'pagu_revisi' => 1000,
                'realisasi_kumulatif' => 400,
                'persentase' => 40,
                'sisa' => 600,
            ]),
            $this->row([
                'level' => 'program',
                'is_included' => true,
                'code' => 'P-01',
                'label' => 'Program Satu',
                'pagu_revisi' => 2000,
                'realisasi_kumulatif' => 800,
                'persentase' => 40,
                'sisa' => 1200,
            ]),
            $this->row([
                'level' => 'kegiatan',
                'is_included' => true,
                'code' => 'K-02',
                'label' => 'Kegiatan Dua',
                'pagu_revisi' => 500,
                'realisasi_kumulatif' => 300,
                'persentase' => 60,
                'sisa' => 200,
            ]),
            $this->row([
                'level' => 'kegiatan',
                'is_included' => false,
                'code' => 'K-99',
                'label' => 'Kegiatan Dikecualikan',
                'pagu_revisi' => 999,
                'realisasi_kumulatif' => 0,
                'persentase' => 0,
                'sisa' => 999,
            ]),
            $this->row([
                'level' => 'output',
                'is_included' => true,
                'code' => 'O-01',
                'label' => 'Output',
                'pagu_revisi' => 100,
                'realisasi_kumulatif' => 50,
                'persentase' => 50,
                'sisa' => 50,
            ]),
        ]);

        $chart = app(FaSummaryService::class)->chartData($import);

        $this->assertSame(['K-01', 'K-02'], $chart['labels']);
        $this->assertSame(['Kegiatan Satu', 'Kegiatan Dua'], $chart['uraian']);
        $this->assertSame([1000.0, 500.0], $chart['pagu']);
        $this->assertSame([400.0, 300.0], $chart['realisasi']);
        $this->assertSame([40.0, 60.0], $chart['persentase']);
        $this->assertSame([600.0, 200.0], $chart['sisa']);
        $this->assertSame(1, $chart['alert_count']);
        $this->assertSame([
            [
                'code' => 'P-01',
                'label' => 'Program Satu',
                'pagu' => 2000.0,
                'realisasi' => 800.0,
            ],
        ], $chart['programs']);
    }
}
