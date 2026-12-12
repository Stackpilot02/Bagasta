<?php

namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Performance\Actions\ExportPerformanceWordAction;
use App\Domain\Performance\Actions\ExportPerformanceZipAction;
use App\Domain\Performance\Models\PerformanceEntry;
use App\Domain\Performance\Models\PerformanceEvidence;
use App\Domain\Performance\Models\PerformanceIndicator;
use App\Domain\Performance\Models\PerformancePeriod;
use App\Domain\Performance\Models\StrategicTarget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PerformanceLegacyCompatibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_entry_with_external_evidence_can_still_be_exported(): void
    {
        $employee = Employee::create([
            'nip' => '199001012020011001',
            'name' => 'Budi Santoso',
            'employment_status' => 'Aktif',
            'is_active' => true,
        ]);
        $target = StrategicTarget::create([
            'year' => 2026,
            'code' => 'SS-01',
            'name' => 'Sasaran',
            'is_active' => true,
        ]);
        $indicator = PerformanceIndicator::create([
            'strategic_target_id' => $target->id,
            'year' => 2026,
            'code' => 'IKU-01',
            'name' => 'Indikator',
            'is_active' => true,
        ]);
        $period = PerformancePeriod::create([
            'year' => 2026,
            'quarter' => 3,
            'team_leader_id' => $employee->id,
        ]);
        $entry = PerformanceEntry::create([
            'performance_period_id' => $period->id,
            'strategic_target_id' => $target->id,
            'performance_indicator_id' => $indicator->id,
            'activity_text' => 'Kegiatan lama yang tetap dapat dibaca.',
        ]);
        PerformanceEvidence::create([
            'performance_entry_id' => $entry->id,
            'external_url' => 'https://example.test/bukti-lama',
            'title' => 'Bukti lama berupa tautan',
            'sort_order' => 1,
        ]);

        $filters = ['year' => 2026, 'quarter' => 3, 'team_leader_id' => $employee->id];

        $wordPath = app(ExportPerformanceWordAction::class)->execute($filters);
        $zipPath = app(ExportPerformanceZipAction::class)->execute($filters);

        $this->assertFileExists($wordPath);
        $this->assertFileExists($zipPath);
        $this->assertGreaterThan(0, filesize($wordPath));
        $this->assertGreaterThan(0, filesize($zipPath));

        @unlink($wordPath);
        @unlink($zipPath);
    }

    public function test_legacy_entry_remains_in_the_original_table(): void
    {
        $employee = Employee::create([
            'nip' => '199001012020011001',
            'name' => 'Budi Santoso',
            'employment_status' => 'Aktif',
            'is_active' => true,
        ]);
        $target = StrategicTarget::create(['year' => 2026, 'code' => 'SS-01', 'name' => 'Sasaran', 'is_active' => true]);
        $indicator = PerformanceIndicator::create([
            'strategic_target_id' => $target->id,
            'year' => 2026,
            'code' => 'IKU-01',
            'name' => 'Indikator',
            'is_active' => true,
        ]);
        $period = PerformancePeriod::create(['year' => 2026, 'quarter' => 3, 'team_leader_id' => $employee->id]);
        PerformanceEntry::create([
            'performance_period_id' => $period->id,
            'strategic_target_id' => $target->id,
            'performance_indicator_id' => $indicator->id,
            'activity_text' => 'Data lama tidak boleh hilang.',
        ]);

        $this->assertDatabaseHas('performance_entries', ['activity_text' => 'Data lama tidak boleh hilang.']);
    }
}
