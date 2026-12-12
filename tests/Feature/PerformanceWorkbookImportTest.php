<?php

namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Performance\Actions\ImportPerformanceWorkbookAction;
use App\Domain\Performance\Models\PerformanceOutput;
use App\Domain\Performance\Models\PerformanceOutputEntry;
use App\Domain\Performance\Models\PerformancePeriod;
use App\Domain\Performance\Models\PerformancePeriodOutput;
use App\Domain\Performance\Models\StrategicTarget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\PerformanceWorkbookFixture;
use Tests\TestCase;

class PerformanceWorkbookImportTest extends TestCase
{
    use RefreshDatabase;

    private string $path;

    private Employee $budi;

    private Employee $siti;

    protected function setUp(): void
    {
        parent::setUp();

        $this->budi = Employee::create([
            'nip' => '199001012020011001',
            'name' => 'Budi Santoso, SE',
            'employment_status' => 'Aktif',
            'is_active' => true,
        ]);

        $this->siti = Employee::create([
            'nip' => '199201012020012002',
            'name' => 'Siti Aminah, S.Si',
            'employment_status' => 'Aktif',
            'is_active' => true,
        ]);

        $this->path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'kinerja-fixture-'.uniqid().'.xlsx';

        PerformanceWorkbookFixture::write($this->path, $this->sheets(), [
            'TW III 2026' => ['J10:J11'],
        ]);
    }

    protected function tearDown(): void
    {
        @unlink($this->path);

        parent::tearDown();
    }

    public function test_dry_run_reports_plan_without_saving(): void
    {
        $summary = app(ImportPerformanceWorkbookAction::class)
            ->execute($this->path, 2026, [3, 4], $this->budi->id, dryRun: true);

        $this->assertSame(4, $summary['targets']);
        $this->assertSame(4, $summary['indicators']);
        $this->assertSame(5, $summary['outputs']);
        $this->assertSame(6, $summary['period_outputs']);

        $this->assertDatabaseCount('strategic_targets', 0);
        $this->assertDatabaseCount('performance_indicators', 0);
        $this->assertDatabaseCount('performance_outputs', 0);
        $this->assertDatabaseCount('performance_periods', 0);
    }

    public function test_imports_master_ro_pic_deadline_and_entries(): void
    {
        $summary = app(ImportPerformanceWorkbookAction::class)
            ->execute($this->path, 2026, [3, 4], $this->budi->id);

        $this->assertSame(4, $summary['targets']);
        $this->assertSame(4, $summary['indicators']);
        $this->assertSame(5, $summary['outputs']);
        $this->assertSame(6, $summary['period_outputs']);
        $this->assertSame(2, $summary['pics_matched']);
        $this->assertSame(['Orang Tidak Ada'], $summary['pics_unmatched']);

        $this->assertDatabaseCount('strategic_targets', 4);
        $this->assertDatabaseCount('performance_indicators', 4);
        $this->assertDatabaseCount('performance_outputs', 5);
        $this->assertDatabaseCount('performance_periods', 2);
        $this->assertDatabaseCount('performance_period_outputs', 6);

        $periodOutput = $this->periodOutput('2905 BMA 004', 3);
        $this->assertSame($this->budi->id, $periodOutput->pic_id);
        $this->assertSame('2026-12-31', $periodOutput->follow_up_deadline->toDateString());

        $this->assertEntry($periodOutput, PerformanceOutputEntry::TYPE_ACTIVITY, 'Aktivitas A');
        $this->assertEntry($periodOutput, PerformanceOutputEntry::TYPE_PREVIOUS_QUARTER_FOLLOW_UP, 'RTL TW II A');
        $this->assertEntry($periodOutput, PerformanceOutputEntry::TYPE_OBSTACLE, 'Kendala A');
        $this->assertEntry($periodOutput, PerformanceOutputEntry::TYPE_SOLUTION, 'Solusi A');
        $this->assertEntry($periodOutput, PerformanceOutputEntry::TYPE_FOLLOW_UP, 'RTL TW IV A');

        $first = $this->periodOutput('2906 BMA 005', 3);
        $second = $this->periodOutput('8130 BMA 005', 3);

        $this->assertEntry($first, PerformanceOutputEntry::TYPE_ACTIVITY, 'Aktivitas B');
        $this->assertEntry($first, PerformanceOutputEntry::TYPE_PREVIOUS_QUARTER_FOLLOW_UP, 'Kegiatan B1');
        $this->assertEntry($second, PerformanceOutputEntry::TYPE_ACTIVITY, 'Aktivitas B2');
        $this->assertEntry($second, PerformanceOutputEntry::TYPE_PREVIOUS_QUARTER_FOLLOW_UP, 'Kegiatan B2');
        $this->assertStringNotContainsString('Publikasi B', $first->entries()->where('type', PerformanceOutputEntry::TYPE_ACTIVITY)->value('content'));

        $synthetic = PerformanceOutput::where('code', '3.2.4.1-RO')->firstOrFail();
        $this->assertSame('Monitoring Capaian Kinerja Triwulanan', $synthetic->name);

        $syntheticOutput = $this->periodOutput('3.2.4.1-RO', 3);
        $this->assertEntry($syntheticOutput, PerformanceOutputEntry::TYPE_ACTIVITY, '1. Rapat monitoring');

        $unmatched = $this->periodOutput('2907 UBB 006', 3);
        $this->assertNull($unmatched->pic_id);

        $fourthQuarter = $this->periodOutput('2905 BMA 004', 4);
        $this->assertEntry($fourthQuarter, PerformanceOutputEntry::TYPE_PREVIOUS_QUARTER_FOLLOW_UP, '1. RTL TW III');
        $this->assertEntry($fourthQuarter, PerformanceOutputEntry::TYPE_ACTIVITY, 'Aktivitas TW IV');
    }

    public function test_pic_name_with_different_punctuation_is_matched(): void
    {
        app(ImportPerformanceWorkbookAction::class)
            ->execute($this->path, 2026, [3], $this->budi->id);

        $periodOutput = $this->periodOutput('2905 BMA 004', 3);

        $this->assertSame($this->budi->id, $periodOutput->pic_id);
    }

    public function test_reimport_is_idempotent_and_force_replaces_entries(): void
    {
        $action = app(ImportPerformanceWorkbookAction::class);
        $action->execute($this->path, 2026, [3, 4], $this->budi->id);

        $entryCount = DB::table('performance_output_entries')->count();

        $periodOutput = $this->periodOutput('2905 BMA 004', 3);
        $activity = $periodOutput->entries()
            ->where('type', PerformanceOutputEntry::TYPE_ACTIVITY)
            ->firstOrFail();
        $activity->update(['content' => 'Isian yang sudah diedit manual']);

        $summary = $action->execute($this->path, 2026, [3, 4], $this->budi->id);

        $this->assertNotEmpty($summary['warnings']);
        $this->assertSame($entryCount, DB::table('performance_output_entries')->count());
        $this->assertSame('Isian yang sudah diedit manual', $activity->fresh()->content);

        $action->execute($this->path, 2026, [3, 4], $this->budi->id, force: true);

        $this->assertSame($entryCount, DB::table('performance_output_entries')->count());
        $this->assertSame(
            "Aktivitas A\n1. Melakukan A",
            $periodOutput->entries()->where('type', PerformanceOutputEntry::TYPE_ACTIVITY)->value('content'),
        );
    }

    public function test_command_imports_and_reports_summary(): void
    {
        $this->artisan('kinerja:import-ro', [
            'file' => $this->path,
            '--year' => 2026,
            '--quarters' => '3,4',
            '--team-leader' => (string) $this->budi->id,
        ])->assertSuccessful();

        $this->assertDatabaseCount('performance_outputs', 5);
        $this->assertDatabaseCount('performance_periods', 2);
    }

    public function test_command_fails_when_sheet_is_missing(): void
    {
        $this->artisan('kinerja:import-ro', [
            'file' => $this->path,
            '--year' => 2026,
            '--quarters' => '1',
            '--team-leader' => (string) $this->budi->id,
        ])->assertFailed();

        $this->assertDatabaseCount('performance_outputs', 0);
    }

    public function test_header_variants_and_bare_code_lines_are_parsed(): void
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'kinerja-header-'.uniqid().'.xlsx';

        PerformanceWorkbookFixture::write($path, [
            'TW III 2026' => [
                10 => [
                    'A' => '1.1.1.1',
                    'B' => 'Sasaran A',
                    'C' => 'IKU A',
                    'D' => 'Rincian Output : 2905 BMA 004. Publikasi A',
                    // Header tanpa titik dua dan kode tanpa penanda RO.
                    'E' => "RO2902 BMA 006. Sensus Ekonomi\n1. Kegiatan X\n\n2900 BMA 005. Dokumen Metodologi\n1. Kegiatan Y",
                    'I' => 'Budi Santoso, SE',
                    'J' => 46387,
                ],
            ],
        ]);

        try {
            app(ImportPerformanceWorkbookAction::class)
                ->execute($path, 2026, [3], $this->budi->id);

            $output = PerformanceOutput::where('code', '2902 BMA 006')->firstOrFail();
            $this->assertSame('Sensus Ekonomi', $output->name);

            $activity = $this->periodOutput('2902 BMA 006', 3)
                ->entries()
                ->where('type', PerformanceOutputEntry::TYPE_ACTIVITY)
                ->value('content');

            $this->assertStringContainsString('1. Kegiatan X', $activity);
            $this->assertStringNotContainsString('2900 BMA 005', $activity);

            // Kode tanpa penanda RO yang diikuti nama tetap dianggap header.
            $metodologi = PerformanceOutput::where('code', '2900 BMA 005')->firstOrFail();
            $this->assertSame('Dokumen Metodologi', $metodologi->name);

            $metodologiActivity = $this->periodOutput('2900 BMA 005', 3)
                ->entries()
                ->where('type', PerformanceOutputEntry::TYPE_ACTIVITY)
                ->value('content');

            $this->assertSame('1. Kegiatan Y', $metodologiActivity);
        } finally {
            @unlink($path);
        }
    }

    public function test_variant_ro_code_with_same_name_is_merged(): void
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'kinerja-variant-'.uniqid().'.xlsx';

        PerformanceWorkbookFixture::write($path, [
            'TW III 2026' => [
                10 => [
                    'A' => '1.2.1.1',
                    'B' => 'Sasaran A',
                    'C' => 'IKU A',
                    'D' => "RO : 2909 BMA 005. Peternakan\n1. RTL TW II",
                    'E' => "RO : 2909 BMA 005. Peternakan\nAktivitas\nRO : 8130. BMA 005. Peternakan\nAktivitas varian",
                    'F' => "RO : 2909 BMA 005. Peternakan\nKendala",
                    'I' => 'Budi Santoso, SE',
                    'J' => 46387,
                ],
            ],
        ]);

        try {
            app(ImportPerformanceWorkbookAction::class)
                ->execute($path, 2026, [3], $this->budi->id);

            $this->assertDatabaseMissing('performance_outputs', ['code' => '8130 BMA 005']);
            $this->assertSame(1, PerformanceOutput::where('name', 'Peternakan')->count());

            $periodOutput = $this->periodOutput('2909 BMA 005', 3);
            $this->assertEntry($periodOutput, PerformanceOutputEntry::TYPE_ACTIVITY, 'Aktivitas varian');
            $this->assertEntry($periodOutput, PerformanceOutputEntry::TYPE_PREVIOUS_QUARTER_FOLLOW_UP, '1. RTL TW II');
        } finally {
            @unlink($path);
        }
    }

    public function test_code_label_line_is_not_saved_as_entry(): void
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'kinerja-label-'.uniqid().'.xlsx';

        PerformanceWorkbookFixture::write($path, [
            'TW III 2026' => [
                10 => [
                    'A' => '1.3.1.1',
                    'B' => 'Sasaran A',
                    'C' => 'IKU A',
                    'D' => 'Rincian Output : 2902 BMA 006. Sensus Ekonomi',
                    'E' => "2902.FAN.ZZ1 Pemenuhan Prioritas Direktif Presiden\n1. Kegiatan Sensus",
                    'F' => '2902.FAN.ZZ1 Pemenuhan Prioritas Direktif Presiden',
                    'I' => 'Budi Santoso, SE',
                    'J' => 46387,
                ],
            ],
        ]);

        try {
            app(ImportPerformanceWorkbookAction::class)
                ->execute($path, 2026, [3], $this->budi->id);

            $periodOutput = $this->periodOutput('2902 BMA 006', 3);
            $activity = $periodOutput->entries()
                ->where('type', PerformanceOutputEntry::TYPE_ACTIVITY)
                ->value('content');

            $this->assertSame('1. Kegiatan Sensus', $activity);
            $this->assertNull(
                $periodOutput->entries()->where('type', PerformanceOutputEntry::TYPE_OBSTACLE)->value('content'),
            );
            $this->assertDatabaseMissing('performance_outputs', ['code' => '2902 FAN ZZ1']);
        } finally {
            @unlink($path);
        }
    }

    public function test_row_header_is_used_when_cell_has_no_header(): void
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'kinerja-rowheader-'.uniqid().'.xlsx';

        PerformanceWorkbookFixture::write($path, [
            'TW III 2026' => [
                10 => [
                    'A' => '2.7.1.1',
                    'B' => 'Sasaran A',
                    'C' => 'IKU A',
                    'D' => "Indeks Pelayanan Publik\nRO : 2901 CAN 004. Layanan TIK",
                    'E' => 'RO : 2897 BMA 004. Diseminasi',
                    'F' => "Indeks Pelayanan Publik\nRO : 2901 CAN 004. Layanan TIK",
                    'I' => 'Budi Santoso, SE',
                    'J' => 46387,
                ],
            ],
        ]);

        try {
            app(ImportPerformanceWorkbookAction::class)
                ->execute($path, 2026, [3], $this->budi->id);

            $layanan = $this->periodOutput('2901 CAN 004', 3);
            $this->assertEntry($layanan, PerformanceOutputEntry::TYPE_OBSTACLE, 'Indeks Pelayanan Publik');

            $diseminasi = $this->periodOutput('2897 BMA 004', 3);
            $this->assertNull(
                $diseminasi->entries()->where('type', PerformanceOutputEntry::TYPE_OBSTACLE)->value('content'),
            );
        } finally {
            @unlink($path);
        }
    }

    public function test_same_name_ro_is_merged_across_quarters(): void
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'kinerja-crossquarter-'.uniqid().'.xlsx';

        PerformanceWorkbookFixture::write($path, [
            'TW III 2026' => [
                10 => [
                    'A' => '1.3.1.1',
                    'B' => 'Sasaran A',
                    'C' => 'IKU A',
                    'D' => "2900 BMA 005. Dokumen Metodologi\n1. RTL TW II",
                    'E' => '1. Kegiatan TW III',
                    'I' => 'Budi Santoso, SE',
                    'J' => 46387,
                ],
            ],
            'TW IV 2026' => [
                10 => [
                    'A' => '1.3.1.1',
                    'B' => 'Sasaran A',
                    'C' => 'IKU A',
                    'D' => "2903 BMA 005. Dokumen Metodologi\n1. RTL TW III",
                    'E' => 'Kegiatan TW IV',
                    'I' => 'Budi Santoso, SE',
                    'J' => 46387,
                ],
            ],
        ]);

        try {
            app(ImportPerformanceWorkbookAction::class)
                ->execute($path, 2026, [3, 4], $this->budi->id);

            $this->assertSame(1, PerformanceOutput::where('name', 'Dokumen Metodologi')->count());
            $this->assertDatabaseMissing('performance_outputs', ['code' => '2903 BMA 005']);

            $this->assertEntry($this->periodOutput('2900 BMA 005', 3), PerformanceOutputEntry::TYPE_ACTIVITY, '1. Kegiatan TW III');
            $this->assertEntry($this->periodOutput('2900 BMA 005', 4), PerformanceOutputEntry::TYPE_ACTIVITY, 'Kegiatan TW IV');
        } finally {
            @unlink($path);
        }
    }

    public function test_reimport_keeps_existing_period_team_leader(): void
    {
        PerformancePeriod::create([
            'year' => 2026,
            'quarter' => 3,
            'team_leader_id' => $this->siti->id,
        ]);

        app(ImportPerformanceWorkbookAction::class)
            ->execute($this->path, 2026, [3, 4], $this->budi->id);

        $this->assertSame(2, PerformancePeriod::where('year', 2026)->count());
        $this->assertSame(
            $this->siti->id,
            PerformancePeriod::where('year', 2026)->where('quarter', 3)->value('team_leader_id'),
        );
    }

    public function test_imported_strategic_target_code_is_the_excel_numeric_code(): void
    {
        app(ImportPerformanceWorkbookAction::class)
            ->execute($this->path, 2026, [3, 4], $this->budi->id);

        $this->assertSame('1.1.1', StrategicTarget::where('year', 2026)->firstOrFail()->code);
    }

    public function test_reimport_migrates_legacy_ss_prefix_without_duplicate(): void
    {
        StrategicTarget::create([
            'year' => 2026,
            'code' => 'SS-1.1.1',
            'name' => 'Sasaran A',
            'is_active' => true,
        ]);

        app(ImportPerformanceWorkbookAction::class)
            ->execute($this->path, 2026, [3, 4], $this->budi->id);

        $this->assertDatabaseHas('strategic_targets', ['year' => 2026, 'code' => '1.1.1']);
        $this->assertDatabaseMissing('strategic_targets', ['year' => 2026, 'code' => 'SS-1.1.1']);
    }

    private function periodOutput(string $code, int $quarter): PerformancePeriodOutput
    {
        return PerformancePeriodOutput::query()
            ->with('period')
            ->whereHas('output', fn ($query) => $query->where('code', $code))
            ->whereHas('period', fn ($query) => $query->where('year', 2026)->where('quarter', $quarter))
            ->firstOrFail();
    }

    private function assertEntry(PerformancePeriodOutput $periodOutput, string $type, string $content): void
    {
        $actual = $periodOutput->entries()->where('type', $type)->value('content');

        $this->assertNotNull($actual, "Isian {$type} tidak ditemukan.");
        $this->assertStringContainsString($content, $actual);
    }

    /**
     * @return array<string, array<int, array<string, int|string>>>
     */
    private function sheets(): array
    {
        $headers = [
            'A' => 'No',
            'B' => 'Sasaran Strategis',
            'C' => 'IKU',
            'D' => 'RTL di Triwulan Sebelumnya',
            'E' => 'Aktivitas',
            'F' => 'Kendala yang dihadapi',
            'G' => 'Solusi yang dilakukan',
            'H' => 'Rencana Tindak Lanjut',
            'I' => 'PIC Tindak Lanjut',
            'J' => 'Batas Waktu Tindak Lanjut',
        ];

        return [
            'TW III 2026' => [
                8 => $headers,
                10 => [
                    'A' => '1.1.1.1',
                    'B' => 'Sasaran A',
                    'C' => 'IKU A',
                    'D' => "Rincian Output: 2905 BMA 004. Publikasi A\n\nRTL TW II A",
                    'E' => "Aktivitas A\n1. Melakukan A",
                    'F' => 'Kendala A',
                    'G' => 'Solusi A',
                    'H' => 'RTL TW IV A',
                    'I' => 'Budi Santoso, S.E.',
                    'J' => 46387,
                ],
                11 => [
                    'A' => '1.1.3.1',
                    'B' => 'Sasaran B',
                    'C' => 'IKU B',
                    'D' => "Rincian Ouput : 2906 BMA 005. \nPublikasi B\n\nKegiatan B1\n\nRO : 8130. BMA 005. Publikasi B2\n\nKegiatan B2",
                    'E' => "Rincian Ouput : 2906 BMA 005. \nPublikasi B\n\nAktivitas B\n\nRO : 8130. BMA 005. Publikasi B2\n\nAktivitas B2",
                    'F' => 'Kendala B',
                    'G' => 'Solusi B',
                    'H' => 'RTL B',
                    'I' => 'Siti Aminah, S.Si',
                ],
                12 => [
                    'A' => '3.2.4.1',
                    'B' => 'Sasaran C',
                    'C' => 'IKU C',
                    'D' => 'Monitoring Capaian Kinerja Triwulanan',
                    'E' => '1. Rapat monitoring',
                    'I' => 'Budi Santoso, SE',
                    'J' => 46387,
                ],
                13 => [
                    'A' => '2.1.4.1',
                    'B' => 'Sasaran D',
                    'C' => 'IKU D',
                    'D' => "RO : 2907. UBB 006. Pembinaan Desa Cinta Statistik\n\nRTL D",
                    'E' => 'Aktivitas D',
                    'I' => 'Orang Tidak Ada',
                    'J' => 46387,
                ],
            ],
            'TW IV 2026' => [
                8 => $headers,
                10 => [
                    'A' => '1.1.1.1',
                    'B' => 'Sasaran A',
                    'C' => 'IKU A',
                    'D' => "Rincian Output: 2905 BMA 004. Publikasi A\n\n1. RTL TW III",
                    'E' => 'Aktivitas TW IV',
                    'F' => 'Kendala TW IV',
                    'G' => 'Solusi TW IV',
                    'H' => 'RTL TW I 2027',
                    'I' => 'Budi Santoso, S.E.',
                    'J' => 46387,
                ],
            ],
        ];
    }
}
