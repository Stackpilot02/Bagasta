<?php

namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\Team;
use App\Domain\Performance\Actions\ExportPerformanceWordAction;
use App\Domain\Performance\Actions\ExportPerformanceZipAction;
use App\Domain\Performance\Actions\SavePerformanceEntryAction;
use App\Domain\Performance\Models\PerformanceIndicator;
use App\Domain\Performance\Models\PerformanceEntry;
use App\Domain\Performance\Models\StrategicTarget;
use App\Livewire\Portal\Performance\PerformanceIndex;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class PerformanceModuleTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Employee $employee;

    protected Team $team;

    protected StrategicTarget $target1;

    protected StrategicTarget $target2;

    protected PerformanceIndicator $indicator1;

    protected PerformanceIndicator $indicator2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
        Storage::fake('local');

        $this->team = Team::create([
            'code' => 'TIM1',
            'name' => 'Tim Produksi',
            'is_active' => true,
        ]);

        $this->employee = Employee::create([
            'nip' => '199001012020011001',
            'name' => 'Budi Santoso',
            'team_id' => $this->team->id,
            'email' => 'budi@bps.go.id',
            'employment_status' => 'Aktif',
            'is_active' => true,
        ]);

        $this->user = User::unguarded(fn () => User::create([
            'name' => 'Budi Santoso',
            'username' => 'budi',
            'email' => 'budi@bps.go.id',
            'password' => bcrypt('password'),
            'employee_id' => $this->employee->id,
            'is_active' => true,
        ]));
        $this->user->assignRole('Ketua Tim');

        $this->target1 = StrategicTarget::create([
            'year' => 2026,
            'code' => 'SS-01',
            'name' => 'Meningkatkan Kualitas Data Statistik',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->target2 = StrategicTarget::create([
            'year' => 2026,
            'code' => 'SS-02',
            'name' => 'Meningkatkan Pelayanan Publik',
            'is_active' => true,
            'sort_order' => 2,
        ]);

        $this->indicator1 = PerformanceIndicator::create([
            'strategic_target_id' => $this->target1->id,
            'year' => 2026,
            'code' => 'IKU-01',
            'name' => 'Persentase publikasi tepat waktu',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->indicator2 = PerformanceIndicator::create([
            'strategic_target_id' => $this->target2->id,
            'year' => 2026,
            'code' => 'IKU-02',
            'name' => 'Indeks Kepuasan Masyarakat',
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    public function test_can_save_performance_entry_with_valid_relations_multi_pic_and_evidence(): void
    {
        $this->actingAs($this->user);

        $pic1 = Employee::create([
            'nip' => '199202022020011002',
            'name' => 'Siti Rahma',
            'team_id' => $this->team->id,
            'employment_status' => 'Aktif',
            'is_active' => true,
        ]);

        $pic2 = Employee::create([
            'nip' => '199303032020011003',
            'name' => 'Ahmad Fauzi',
            'team_id' => $this->team->id,
            'employment_status' => 'Aktif',
            'is_active' => true,
        ]);

        $file1 = UploadedFile::fake()->create('laporan.pdf', 500, 'application/pdf');
        $file2 = UploadedFile::fake()->image('dokumentasi.png');

        $action = app(SavePerformanceEntryAction::class);

        $entry = $action->execute(
            [
                'year' => 2026,
                'quarter' => 1,
                'team_leader_id' => $this->employee->id,
                'strategic_target_id' => $this->target1->id,
                'performance_indicator_id' => $this->indicator1->id,
                'activity_text' => 'Penyusunan Publikasi Daerah Dalam Angka',
                'obstacle_text' => 'Keterlambatan data dari dinas',
                'solution_text' => 'Koordinasi intensif via WA',
                'follow_up_plan' => 'Kunjungan langsung ke OPD',
                'follow_up_deadline' => '2026-03-31',
            ],
            [$pic1->id, $pic2->id],
            [$file1, $file2],
            $this->user->id
        );

        $this->assertDatabaseHas('performance_entries', [
            'id' => $entry->id,
            'strategic_target_id' => $this->target1->id,
            'performance_indicator_id' => $this->indicator1->id,
            'activity_text' => 'Penyusunan Publikasi Daerah Dalam Angka',
        ]);

        $this->assertCount(2, $entry->pics);
        $this->assertTrue($entry->pics->contains($pic1));
        $this->assertTrue($entry->pics->contains($pic2));

        $this->assertCount(2, $entry->evidences);
        foreach ($entry->evidences as $evidence) {
            Storage::disk('local')->assertExists($evidence->file->storage_path);
        }
    }

    public function test_fails_when_indicator_does_not_belong_to_strategic_target(): void
    {
        $this->actingAs($this->user);

        $this->expectException(InvalidArgumentException::class);

        $action = app(SavePerformanceEntryAction::class);

        // target1 with indicator2 (which belongs to target2)
        $action->execute([
            'year' => 2026,
            'quarter' => 1,
            'team_leader_id' => $this->employee->id,
            'strategic_target_id' => $this->target1->id,
            'performance_indicator_id' => $this->indicator2->id,
            'activity_text' => 'Uji relasi salah',
        ]);
    }

    public function test_livewire_performance_index_dependent_dropdown_and_creation(): void
    {
        $this->actingAs($this->user);

        Livewire::test(PerformanceIndex::class)
            ->set('year', 2026)
            ->set('quarter', 1)
            ->call('openCreateForm')
            ->assertSet('showForm', true)
            ->set('formTargetId', $this->target1->id)
            ->set('formIndicatorId', $this->indicator1->id)
            ->set('formActivity', 'Rapat Koordinasi Sensus Pertanian')
            ->set('formPics', [$this->employee->id])
            ->call('saveEntry')
            ->assertHasNoErrors()
            ->assertSet('showForm', false);

        $this->assertDatabaseHas('performance_entries', [
            'strategic_target_id' => $this->target1->id,
            'performance_indicator_id' => $this->indicator1->id,
            'activity_text' => 'Rapat Koordinasi Sensus Pertanian',
        ]);
    }

    public function test_livewire_save_entry_records_uploader_for_evidence(): void
    {
        $this->actingAs($this->user);

        Livewire::test(PerformanceIndex::class)
            ->set('year', 2026)
            ->set('quarter', 1)
            ->call('openCreateForm')
            ->set('formTargetId', $this->target1->id)
            ->set('formIndicatorId', $this->indicator1->id)
            ->set('formActivity', 'Kegiatan dengan bukti dukung')
            ->set('formPics', [])
            ->set('newEvidenceFiles', [UploadedFile::fake()->create('bukti.pdf', 200, 'application/pdf')])
            ->call('saveEntry')
            ->assertHasNoErrors();

        $entry = PerformanceEntry::where('activity_text', 'Kegiatan dengan bukti dukung')->firstOrFail();
        $file = $entry->evidences()->firstOrFail()->file;

        $this->assertSame($this->user->id, (int) $file->uploaded_by);
    }

    public function test_word_export_action(): void
    {
        $this->actingAs($this->user);

        $action = app(SavePerformanceEntryAction::class);
        $action->execute([
            'year' => 2026,
            'quarter' => 1,
            'team_leader_id' => $this->employee->id,
            'strategic_target_id' => $this->target1->id,
            'performance_indicator_id' => $this->indicator1->id,
            'activity_text' => 'Kegiatan Word Export Test',
        ]);

        $wordExporter = app(ExportPerformanceWordAction::class);
        $filePath = $wordExporter->execute([
            'year' => 2026,
            'quarter' => 1,
            'team_leader_id' => $this->employee->id,
        ]);

        $this->assertFileExists($filePath);
        $this->assertGreaterThan(0, filesize($filePath));
        @unlink($filePath);
    }

    public function test_zip_export_action(): void
    {
        $this->actingAs($this->user);

        $file = UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf');

        $action = app(SavePerformanceEntryAction::class);
        $action->execute([
            'year' => 2026,
            'quarter' => 1,
            'team_leader_id' => $this->employee->id,
            'strategic_target_id' => $this->target1->id,
            'performance_indicator_id' => $this->indicator1->id,
            'activity_text' => 'Kegiatan ZIP Export Test',
        ], [], [$file], $this->user->id);

        $zipExporter = app(ExportPerformanceZipAction::class);
        $zipPath = $zipExporter->execute([
            'year' => 2026,
            'quarter' => 1,
            'team_leader_id' => $this->employee->id,
        ]);

        $this->assertFileExists($zipPath);
        $this->assertGreaterThan(0, filesize($zipPath));
        @unlink($zipPath);
    }
}
