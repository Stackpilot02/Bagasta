<?php

namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\Team;
use App\Domain\Performance\Models\PerformanceIndicator;
use App\Domain\Performance\Models\PerformanceOutput;
use App\Domain\Performance\Models\PerformanceOutputEntry;
use App\Domain\Performance\Models\PerformancePeriod;
use App\Domain\Performance\Models\PerformancePeriodOutput;
use App\Domain\Performance\Models\StrategicTarget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PerformanceOutputStructureTest extends TestCase
{
    use RefreshDatabase;

    public function test_ro_is_related_to_iku_and_can_be_assigned_once_to_a_period_with_one_pic_and_deadline(): void
    {
        $target = StrategicTarget::create([
            'year' => 2026,
            'code' => 'SS-01',
            'name' => 'Sasaran kualitas data',
            'is_active' => true,
        ]);
        $indicator = PerformanceIndicator::create([
            'strategic_target_id' => $target->id,
            'year' => 2026,
            'code' => 'IKU-01',
            'name' => 'Publikasi tepat waktu',
            'is_active' => true,
        ]);
        $output = PerformanceOutput::create([
            'performance_indicator_id' => $indicator->id,
            'code' => 'RO-01',
            'name' => 'Publikasi statistik',
            'is_active' => true,
        ]);

        $team = Team::create(['code' => 'TIM1', 'name' => 'Tim Satu', 'is_active' => true]);
        $employee = Employee::create([
            'nip' => '199001012020011001',
            'name' => 'Budi Santoso',
            'team_id' => $team->id,
            'employment_status' => 'Aktif',
            'is_active' => true,
        ]);
        $period = PerformancePeriod::create([
            'year' => 2026,
            'quarter' => 4,
            'team_leader_id' => $employee->id,
            'team_id' => $team->id,
        ]);

        $periodOutput = PerformancePeriodOutput::create([
            'performance_period_id' => $period->id,
            'performance_output_id' => $output->id,
            'pic_id' => $employee->id,
            'follow_up_deadline' => '2026-12-31',
        ]);
        $entry = PerformanceOutputEntry::create([
            'performance_period_output_id' => $periodOutput->id,
            'type' => 'activity',
            'content' => 'Menyusun publikasi statistik.',
        ]);

        $this->assertSame($indicator->id, $output->indicator->id);
        $this->assertSame($output->id, $periodOutput->output->id);
        $this->assertSame($employee->id, $periodOutput->pic->id);
        $this->assertSame('2026-12-31', $periodOutput->follow_up_deadline->format('Y-m-d'));
        $this->assertSame('activity', $entry->type);
        $this->assertTrue($periodOutput->entries->contains($entry));
    }

    public function test_ro_supports_the_five_approved_entry_types(): void
    {
        $this->assertSame(
            ['activity', 'obstacle', 'solution', 'follow_up', 'previous_quarter_follow_up'],
            PerformanceOutputEntry::types()
        );
    }
}
