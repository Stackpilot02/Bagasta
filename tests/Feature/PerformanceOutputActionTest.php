<?php

namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\Team;
use App\Domain\Performance\Actions\DeletePerformanceOutputEntryAction;
use App\Domain\Performance\Actions\SavePerformanceOutputEntryAction;
use App\Domain\Performance\Actions\SavePerformancePeriodOutputAction;
use App\Domain\Performance\Models\PerformanceIndicator;
use App\Domain\Performance\Models\PerformanceOutput;
use App\Domain\Performance\Models\PerformanceOutputEntry;
use App\Domain\Performance\Models\PerformancePeriod;
use App\Domain\Performance\Models\PerformancePeriodOutput;
use App\Domain\Performance\Models\StrategicTarget;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

class PerformanceOutputActionTest extends TestCase
{
    use RefreshDatabase;

    protected Employee $leader;

    protected PerformanceOutput $output;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $team = Team::create(['code' => 'TIM1', 'name' => 'Tim Satu', 'is_active' => true]);
        $this->leader = Employee::create([
            'nip' => '199001012020011001',
            'name' => 'Budi Santoso',
            'team_id' => $team->id,
            'employment_status' => 'Aktif',
            'is_active' => true,
        ]);
        $this->user = User::unguarded(fn () => User::create([
            'name' => 'Budi Santoso',
            'username' => 'budi-kinerja',
            'email' => 'budi-kinerja@example.test',
            'password' => bcrypt('password'),
            'employee_id' => $this->leader->id,
            'is_active' => true,
        ]));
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
        $this->output = PerformanceOutput::create([
            'performance_indicator_id' => $indicator->id,
            'code' => 'RO-01',
            'name' => 'Rincian Output',
            'is_active' => true,
        ]);
    }

    public function test_can_save_period_ro_and_item_with_multiple_evidence_files(): void
    {
        $periodOutput = app(SavePerformancePeriodOutputAction::class)->execute([
            'year' => 2026,
            'quarter' => 4,
            'team_leader_id' => $this->leader->id,
            'team_id' => $this->leader->team_id,
            'performance_output_id' => $this->output->id,
            'pic_id' => $this->leader->id,
            'follow_up_deadline' => '2026-12-31',
        ]);

        $entry = app(SavePerformanceOutputEntryAction::class)->execute(
            $periodOutput,
            PerformanceOutputEntry::TYPE_ACTIVITY,
            'Melaksanakan kegiatan lapangan.',
            [UploadedFile::fake()->image('foto-1.png'), UploadedFile::fake()->image('foto-2.jpg')],
            $this->user->id,
        );

        $this->assertDatabaseHas('performance_output_entries', [
            'id' => $entry->id,
            'type' => PerformanceOutputEntry::TYPE_ACTIVITY,
            'content' => 'Melaksanakan kegiatan lapangan.',
        ]);
        $this->assertCount(2, $entry->evidences);
        $this->assertTrue($entry->evidences->every(fn ($evidence) => Storage::disk('local')->exists($evidence->file->storage_path)));
    }

    public function test_rejects_ro_from_another_year_or_inactive_pic(): void
    {
        $inactivePic = Employee::create([
            'nip' => '199101012020011002',
            'name' => 'Pegawai Nonaktif',
            'employment_status' => 'Tidak Aktif',
            'is_active' => false,
        ]);

        $this->expectException(InvalidArgumentException::class);

        app(SavePerformancePeriodOutputAction::class)->execute([
            'year' => 2025,
            'quarter' => 4,
            'team_leader_id' => $this->leader->id,
            'performance_output_id' => $this->output->id,
            'pic_id' => $inactivePic->id,
        ]);
    }

    public function test_rejects_invalid_entry_type_and_empty_content(): void
    {
        $periodOutput = PerformancePeriodOutput::create([
            'performance_period_id' => PerformancePeriod::create([
                'year' => 2026,
                'quarter' => 4,
                'team_leader_id' => $this->leader->id,
            ])->id,
            'performance_output_id' => $this->output->id,
            'pic_id' => $this->leader->id,
        ]);

        $this->expectException(InvalidArgumentException::class);
        app(SavePerformanceOutputEntryAction::class)->execute($periodOutput, 'unknown', 'Isi', []);
    }

    public function test_deleting_item_removes_its_evidence_file(): void
    {
        $period = PerformancePeriod::create([
            'year' => 2026,
            'quarter' => 4,
            'team_leader_id' => $this->leader->id,
        ]);
        $periodOutput = PerformancePeriodOutput::create([
            'performance_period_id' => $period->id,
            'performance_output_id' => $this->output->id,
            'pic_id' => $this->leader->id,
        ]);
        $entry = app(SavePerformanceOutputEntryAction::class)->execute(
            $periodOutput,
            PerformanceOutputEntry::TYPE_SOLUTION,
            'Koordinasi ulang.',
            [UploadedFile::fake()->image('solusi.png')],
            $this->user->id,
        );
        $path = $entry->evidences->first()->file->storage_path;

        app(DeletePerformanceOutputEntryAction::class)->execute($entry->fresh());

        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseMissing('performance_output_entries', ['id' => $entry->id]);
    }
}
