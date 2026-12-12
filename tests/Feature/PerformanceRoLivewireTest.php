<?php

namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\Team;
use App\Domain\Performance\Actions\SavePerformanceOutputEntryAction;
use App\Domain\Performance\Models\PerformanceIndicator;
use App\Domain\Performance\Models\PerformanceOutput;
use App\Domain\Performance\Models\PerformanceOutputEntry;
use App\Domain\Performance\Models\PerformancePeriod;
use App\Domain\Performance\Models\PerformancePeriodOutput;
use App\Domain\Performance\Models\StrategicTarget;
use App\Livewire\Portal\Performance\PerformanceIndex;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PerformanceRoLivewireTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Employee $leader;

    protected PerformanceOutput $output;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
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
            'username' => 'budi-kinerja-ro',
            'email' => 'budi-ro@example.test',
            'password' => bcrypt('password'),
            'employee_id' => $this->leader->id,
            'is_active' => true,
        ]));
        $this->user->assignRole('Ketua Tim');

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

    public function test_can_create_ro_period_and_item_from_livewire(): void
    {
        $this->actingAs($this->user);

        Livewire::test(PerformanceIndex::class)
            ->set('year', 2026)
            ->set('quarter', 4)
            ->set('strategicTargetId', $this->output->indicator->strategic_target_id)
            ->set('performanceIndicatorId', $this->output->performance_indicator_id)
            ->call('openRoForm')
            ->assertSet('showRoForm', true)
            ->set('formOutputId', $this->output->id)
            ->set('formPicId', $this->leader->id)
            ->set('formRoDeadline', '2026-12-31')
            ->call('saveRo')
            ->assertHasNoErrors()
            ->assertSet('showRoForm', false);

        $periodOutput = PerformancePeriodOutput::firstOrFail();

        Livewire::test(PerformanceIndex::class)
            ->call('openItemForm', $periodOutput->id, PerformanceOutputEntry::TYPE_ACTIVITY)
            ->set('formItemContent', 'Kegiatan triwulan empat')
            ->set('newItemEvidenceFiles', [UploadedFile::fake()->image('kegiatan.png')])
            ->call('saveItem')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('performance_output_entries', [
            'performance_period_output_id' => $periodOutput->id,
            'type' => PerformanceOutputEntry::TYPE_ACTIVITY,
            'content' => 'Kegiatan triwulan empat',
        ]);
    }

    public function test_previous_quarter_follow_up_is_manual_entry_type(): void
    {
        $this->actingAs($this->user);

        $period = PerformancePeriod::create([
            'year' => 2026,
            'quarter' => 4,
            'team_leader_id' => $this->leader->id,
            'team_id' => $this->leader->team_id,
        ]);
        PerformancePeriodOutput::create([
            'performance_period_id' => $period->id,
            'performance_output_id' => $this->output->id,
            'pic_id' => $this->leader->id,
        ]);

        Livewire::test(PerformanceIndex::class)
            ->set('year', 2026)
            ->set('quarter', 4)
            ->set('strategicTargetId', $this->output->indicator->strategic_target_id)
            ->set('performanceIndicatorId', $this->output->performance_indicator_id)
            ->assertSee('Rencana Tindak Lanjut Triwulan Sebelumnya');
    }

    public function test_dependent_dropdown_only_shows_indicator_and_ro_of_selected_parent(): void
    {
        $this->actingAs($this->user);

        $otherTarget = StrategicTarget::create([
            'year' => 2026,
            'code' => 'SS-02',
            'name' => 'Sasaran Lain',
            'is_active' => true,
        ]);
        $otherIndicator = PerformanceIndicator::create([
            'strategic_target_id' => $otherTarget->id,
            'year' => 2026,
            'code' => 'IKU-02',
            'name' => 'Indikator Lain',
            'is_active' => true,
        ]);

        $component = Livewire::test(PerformanceIndex::class)
            ->set('year', 2026)
            ->set('formTargetId', $this->output->indicator->strategic_target_id)
            ->set('formIndicatorId', $this->output->performance_indicator_id)
            ->set('formOutputId', $this->output->id);

        $this->assertSame([$this->output->id], $component->instance()->availableOutputs->pluck('id')->all());

        $component->set('formIndicatorId', $otherIndicator->id)->assertSet('formOutputId', null);
        $this->assertSame([], $component->instance()->availableOutputs->pluck('id')->all());

        $component->set('formTargetId', $otherTarget->id)->assertSet('formIndicatorId', null);
    }

    public function test_can_edit_view_and_delete_item_from_livewire(): void
    {
        $this->actingAs($this->user);

        $period = PerformancePeriod::create([
            'year' => 2026,
            'quarter' => 4,
            'team_leader_id' => $this->leader->id,
            'team_id' => $this->leader->team_id,
        ]);
        $periodOutput = PerformancePeriodOutput::create([
            'performance_period_id' => $period->id,
            'performance_output_id' => $this->output->id,
            'pic_id' => $this->leader->id,
        ]);
        $entry = app(SavePerformanceOutputEntryAction::class)->execute(
            $periodOutput,
            PerformanceOutputEntry::TYPE_OBSTACLE,
            'Kendala awal',
            [],
            $this->user->id,
        );

        Livewire::test(PerformanceIndex::class)
            ->call('openEditItemForm', $entry->id)
            ->assertSet('formItemContent', 'Kendala awal')
            ->set('formItemContent', 'Kendala setelah revisi')
            ->call('saveItem')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('performance_output_entries', [
            'id' => $entry->id,
            'content' => 'Kendala setelah revisi',
        ]);

        Livewire::test(PerformanceIndex::class)
            ->call('openItemDetail', $entry->id)
            ->assertSet('viewingItemId', $entry->id)
            ->call('deleteItem', $entry->id);

        $this->assertDatabaseMissing('performance_output_entries', ['id' => $entry->id]);
    }

    public function test_ro_must_belong_to_the_selected_indicator(): void
    {
        $this->actingAs($this->user);

        $otherTarget = StrategicTarget::create(['year' => 2026, 'code' => 'SS-02', 'name' => 'Sasaran Lain', 'is_active' => true]);
        $otherIndicator = PerformanceIndicator::create([
            'strategic_target_id' => $otherTarget->id,
            'year' => 2026,
            'code' => 'IKU-02',
            'name' => 'Indikator Lain',
            'is_active' => true,
        ]);

        Livewire::test(PerformanceIndex::class)
            ->set('year', 2026)
            ->set('quarter', 4)
            ->set('strategicTargetId', $this->output->indicator->strategic_target_id)
            ->set('performanceIndicatorId', $this->output->performance_indicator_id)
            ->call('openRoForm')
            ->set('formIndicatorId', $otherIndicator->id)
            ->set('formOutputId', $this->output->id)
            ->set('formPicId', $this->leader->id)
            ->call('saveRo')
            ->assertStatus(422);

        $this->assertDatabaseCount('performance_period_outputs', 0);
    }

    public function test_other_team_cannot_manage_ro_of_another_team_leader(): void
    {
        $otherLeader = Employee::create([
            'nip' => '199201012020011003',
            'name' => 'Ketua Tim Lain',
            'employment_status' => 'Aktif',
            'is_active' => true,
        ]);
        $otherUser = User::unguarded(fn () => User::create([
            'name' => 'Ketua Tim Lain',
            'username' => 'ketua-lain',
            'email' => 'ketua-lain@example.test',
            'password' => bcrypt('password'),
            'employee_id' => $otherLeader->id,
            'is_active' => true,
        ]));
        $otherUser->assignRole('Ketua Tim');

        $period = PerformancePeriod::create([
            'year' => 2026,
            'quarter' => 4,
            'team_leader_id' => $this->leader->id,
            'team_id' => $this->leader->team_id,
        ]);
        $periodOutput = PerformancePeriodOutput::create([
            'performance_period_id' => $period->id,
            'performance_output_id' => $this->output->id,
            'pic_id' => $this->leader->id,
        ]);

        $this->actingAs($otherUser);

        Livewire::test(PerformanceIndex::class)
            ->call('openItemForm', $periodOutput->id, PerformanceOutputEntry::TYPE_ACTIVITY)
            ->assertForbidden();
    }

    public function test_pic_can_fill_ro_assigned_to_them_even_from_other_team_leader(): void
    {
        $picEmployee = Employee::create([
            'nip' => '199301012020012004',
            'name' => 'Pegawai PIC',
            'employment_status' => 'Aktif',
            'is_active' => true,
        ]);
        $picUser = User::unguarded(fn () => User::create([
            'name' => 'Pegawai PIC',
            'username' => 'pegawai-pic',
            'email' => 'pegawai-pic@example.test',
            'password' => bcrypt('password'),
            'employee_id' => $picEmployee->id,
            'is_active' => true,
        ]));
        $picUser->assignRole('Pegawai');

        $period = PerformancePeriod::create([
            'year' => 2026,
            'quarter' => 4,
            'team_leader_id' => $this->leader->id,
            'team_id' => $this->leader->team_id,
        ]);
        $periodOutput = PerformancePeriodOutput::create([
            'performance_period_id' => $period->id,
            'performance_output_id' => $this->output->id,
            'pic_id' => $picEmployee->id,
        ]);

        $this->actingAs($picUser);

        // RO milik PIC tetap tampil meski periode milik Ketua Tim lain.
        Livewire::test(PerformanceIndex::class)
            ->set('year', 2026)
            ->set('quarter', 4)
            ->set('strategicTargetId', $this->output->indicator->strategic_target_id)
            ->set('performanceIndicatorId', $this->output->performance_indicator_id)
            ->assertSee('RO-01')
            ->call('openItemForm', $periodOutput->id, PerformanceOutputEntry::TYPE_ACTIVITY)
            ->set('formItemContent', 'Kegiatan oleh PIC')
            ->call('saveItem')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('performance_output_entries', [
            'performance_period_output_id' => $periodOutput->id,
            'type' => PerformanceOutputEntry::TYPE_ACTIVITY,
            'content' => 'Kegiatan oleh PIC',
        ]);
    }

    public function test_employee_who_is_not_pic_cannot_fill_ro(): void
    {
        $otherEmployee = Employee::create([
            'nip' => '199301012020012005',
            'name' => 'Pegawai Lain',
            'employment_status' => 'Aktif',
            'is_active' => true,
        ]);
        $otherUser = User::unguarded(fn () => User::create([
            'name' => 'Pegawai Lain',
            'username' => 'pegawai-lain',
            'email' => 'pegawai-lain@example.test',
            'password' => bcrypt('password'),
            'employee_id' => $otherEmployee->id,
            'is_active' => true,
        ]));
        $otherUser->assignRole('Pegawai');

        $period = PerformancePeriod::create([
            'year' => 2026,
            'quarter' => 4,
            'team_leader_id' => $this->leader->id,
            'team_id' => $this->leader->team_id,
        ]);
        $periodOutput = PerformancePeriodOutput::create([
            'performance_period_id' => $period->id,
            'performance_output_id' => $this->output->id,
            'pic_id' => $this->leader->id,
        ]);

        $this->actingAs($otherUser);

        Livewire::test(PerformanceIndex::class)
            ->call('openItemForm', $periodOutput->id, PerformanceOutputEntry::TYPE_ACTIVITY)
            ->assertForbidden();
    }

    public function test_rekap_isian_hanya_memuat_ro_yang_sudah_diisi_dan_bisa_membuka_ro(): void
    {
        $this->actingAs($this->user);

        $period = PerformancePeriod::create([
            'year' => 2026,
            'quarter' => 4,
            'team_leader_id' => $this->leader->id,
            'team_id' => $this->leader->team_id,
        ]);
        $filled = PerformancePeriodOutput::create([
            'performance_period_id' => $period->id,
            'performance_output_id' => $this->output->id,
            'pic_id' => $this->leader->id,
        ]);
        $emptyOutput = PerformanceOutput::create([
            'performance_indicator_id' => $this->output->performance_indicator_id,
            'code' => 'RO-02',
            'name' => 'Rincian Output Kosong',
            'is_active' => true,
        ]);
        PerformancePeriodOutput::create([
            'performance_period_id' => $period->id,
            'performance_output_id' => $emptyOutput->id,
            'pic_id' => $this->leader->id,
        ]);

        foreach (['satu', 'dua', 'tiga'] as $content) {
            app(SavePerformanceOutputEntryAction::class)->execute(
                $filled,
                PerformanceOutputEntry::TYPE_ACTIVITY,
                'Kegiatan '.$content,
                [],
                $this->user->id,
            );
        }
        app(SavePerformanceOutputEntryAction::class)->execute(
            $filled,
            PerformanceOutputEntry::TYPE_OBSTACLE,
            'Kendala satu',
            [],
            $this->user->id,
        );

        $component = Livewire::test(PerformanceIndex::class)
            ->set('year', 2026)
            ->set('quarter', 4);

        $recap = $component->instance()->filledOutputRecap;

        $this->assertCount(1, $recap);
        $this->assertSame($filled->id, $recap[0]['period_output_id']);
        $this->assertSame(3, $recap[0]['counts'][PerformanceOutputEntry::TYPE_ACTIVITY]);
        $this->assertSame(1, $recap[0]['counts'][PerformanceOutputEntry::TYPE_OBSTACLE]);
        $this->assertSame(0, $recap[0]['counts'][PerformanceOutputEntry::TYPE_SOLUTION]);
        $this->assertSame(0, $recap[0]['counts'][PerformanceOutputEntry::TYPE_FOLLOW_UP]);

        $component->set('strategicTargetId', $this->output->indicator->strategic_target_id)
            ->set('performanceIndicatorId', $this->output->performance_indicator_id)
            ->assertSee('Rekap Isian Terisi')
            ->assertSee('Buka RO')
            ->assertSee('Kegiatan 3')
            ->assertSee('Kendala 1')
            ->assertSee('RTL TW Lalu 0')
            ->call('openRecapRo', $filled->id)
            ->assertSet('strategicTargetId', $this->output->indicator->strategic_target_id)
            ->assertSet('performanceIndicatorId', $this->output->performance_indicator_id)
            ->assertDispatched('scroll-to-performance-output', id: 'performance-output-'.$filled->id);
    }

    public function test_ro_page_has_one_workflow_without_legacy_actions_or_zip(): void
    {
        $this->actingAs($this->user);

        $period = PerformancePeriod::create([
            'year' => 2026,
            'quarter' => 4,
            'team_leader_id' => $this->leader->id,
            'team_id' => $this->leader->team_id,
        ]);
        $periodOutput = PerformancePeriodOutput::create([
            'performance_period_id' => $period->id,
            'performance_output_id' => $this->output->id,
            'pic_id' => $this->leader->id,
        ]);

        $component = Livewire::test(PerformanceIndex::class)
            ->set('year', 2026)
            ->set('quarter', 4)
            ->set('strategicTargetId', $this->output->indicator->strategic_target_id)
            ->set('teamLeaderId', $this->leader->id);

        // Sebelum IKU dipilih tidak ada aksi apa pun.
        $component
            ->assertDontSee('Tambah RO')
            ->assertDontSee('Tambah Kinerja')
            ->assertDontSee('Cari Aktivitas')
            ->assertDontSee('Export ZIP')
            ->assertSee('01 - Sasaran');

        // Setelah IKU dipilih, tombol aksi melekat pada box RO.
        $component
            ->set('performanceIndicatorId', $this->output->performance_indicator_id)
            ->assertSee('Word')
            ->assertSee('Tambah Baris')
            ->assertSee('Tambah RO');
    }
}
