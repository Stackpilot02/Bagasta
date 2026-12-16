<?php

namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Monitoring\Actions\ApproveMonitoringSubmissionAction;
use App\Domain\Monitoring\Actions\CreateMonitoringSubmissionAction;
use App\Domain\Monitoring\Actions\RejectMonitoringSubmissionAction;
use App\Domain\Monitoring\Models\MonitoringEntry;
use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Monitoring\Models\MonitoringSubmission;
use App\Domain\Monitoring\Services\MonitoringProgressService;
use App\Domain\Shared\Models\ModuleDocument;
use App\Domain\Shared\Models\ModuleFolder;
use App\Livewire\Portal\Monitoring\MonitoringCards;
use App\Livewire\Portal\Monitoring\MonitoringIndex;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class MonitoringJpTest extends TestCase
{
    use RefreshDatabase;

    private MonitoringItem $item;

    private Employee $employee;

    private User $user;

    private ModuleFolder $competencyFolder;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('monitoring.view', 'web');
        Permission::findOrCreate('monitoring.manage', 'web');

        $this->competencyFolder = ModuleFolder::create(['module_key' => 'kepegawaian', 'name' => 'Kompetensi Pegawai']);

        $this->item = MonitoringItem::create([
            'name' => 'JP Tahunan', 'slug' => 'jp-tahunan',
            'type' => MonitoringItem::TYPE_NUMERIC, 'period_type' => MonitoringItem::PERIOD_YEARLY,
            'target_value' => 20, 'unit_label' => 'JP',
            'source_module_key' => 'kepegawaian', 'source_folder_id' => $this->competencyFolder->id,
            'is_active' => true,
        ]);

        $this->employee = Employee::create(['nip' => '199001012020011001', 'name' => 'Jhoni', 'employment_status' => 'PNS', 'is_active' => true]);
        $this->user = User::factory()->create(['username' => 'pegawai_jp', 'employee_id' => $this->employee->id]);

        // Aksi domain mengandalkan auth()->id() untuk kolom uploaded_by berkas bukti.
        $this->actingAs($this->user);
    }

    public function test_pegawai_mengajukan_jp_dan_pending_tidak_menambah_total(): void
    {
        $submission = app(CreateMonitoringSubmissionAction::class)->execute(
            $this->item,
            $this->employee->id,
            'Workshop Statistik',
            '2026-03-10',
            8,
            UploadedFile::fake()->create('sertifikat.pdf', 100, 'application/pdf'),
        );

        $this->assertSame(MonitoringSubmission::STATUS_PENDING, $submission->status);
        $this->assertSame('monitoring', $submission->file->source_module);

        $status = app(MonitoringProgressService::class)->statusFor($this->item, $this->employee->id, 2026, null);
        $this->assertSame(0.0, $status['value']);
        $this->assertSame(8.0, $status['pending_value']);
    }

    public function test_verifikasi_membuat_entri_dan_mirror_dokumen_serta_tidak_bisa_dua_kali(): void
    {
        $submission = app(CreateMonitoringSubmissionAction::class)->execute(
            $this->item, $this->employee->id, 'Workshop Statistik', null, 8,
            UploadedFile::fake()->create('sertifikat.pdf', 100, 'application/pdf'),
        );

        $reviewer = User::factory()->create(['username' => 'verifikator_jp']);
        $entry = app(ApproveMonitoringSubmissionAction::class)->execute($submission, 10, $reviewer->id, 'Nilai disesuaikan');

        $this->assertSame('10.00', $entry->value);
        $this->assertSame(MonitoringSubmission::STATUS_APPROVED, $submission->fresh()->status);
        $this->assertDatabaseHas('module_documents', [
            'title' => 'Workshop Statistik',
            'employee_id' => $this->employee->id,
            'period_year' => 2026,
            'period_month' => null,
            'module_folder_id' => $this->competencyFolder->id,
        ]);
        $this->assertSame(1, ModuleDocument::count());

        $this->expectException(ValidationException::class);
        app(ApproveMonitoringSubmissionAction::class)->execute($submission->fresh(), 10, $reviewer->id);
    }

    public function test_penolakan_wajib_catatan_dan_tidak_membuat_entri(): void
    {
        $submission = app(CreateMonitoringSubmissionAction::class)->execute($this->item, $this->employee->id, 'Seminar', null, 4);

        $this->expectException(ValidationException::class);
        app(RejectMonitoringSubmissionAction::class)->execute($submission, '');
    }

    public function test_pegawai_mengajukan_lewat_kartu_dashboard_dan_tidak_bisa_menilai_negatif(): void
    {
        Livewire::actingAs($this->user)->test(MonitoringCards::class)
            ->call('openJpModal', $this->item->id)
            ->set('jpTitle', 'Workshop Statistik')
            ->set('jpValue', '-1')
            ->call('submitJp')
            ->assertHasErrors('jpValue')
            ->set('jpValue', '8')
            ->set('jpFile', UploadedFile::fake()->create('sertifikat.pdf', 100, 'application/pdf'))
            ->call('submitJp')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('monitoring_submissions', [
            'monitoring_item_id' => $this->item->id,
            'employee_id' => $this->employee->id,
            'value' => 8,
            'status' => MonitoringSubmission::STATUS_PENDING,
        ]);
    }

    public function test_pegawai_dapat_membatalkan_usulan_pending_miliknya(): void
    {
        $submission = app(CreateMonitoringSubmissionAction::class)->execute($this->item, $this->employee->id, 'Workshop', null, 8);

        Livewire::actingAs($this->user)->test(MonitoringCards::class)
            ->call('cancelSubmission', $submission->id);

        $this->assertDatabaseMissing('monitoring_submissions', ['id' => $submission->id]);
    }

    public function test_entri_hasil_verifikasi_tidak_dapat_dihapus_dari_halaman_detail(): void
    {
        $submission = app(CreateMonitoringSubmissionAction::class)->execute($this->item, $this->employee->id, 'Workshop', null, 8);
        $entry = app(ApproveMonitoringSubmissionAction::class)->execute($submission, 8, $this->user->id);

        $manager = User::factory()->create(['username' => 'pengelola_hapus_jp']);
        $manager->givePermissionTo(['monitoring.view', 'monitoring.manage']);

        try {
            Livewire::actingAs($manager)->test(MonitoringIndex::class, ['itemId' => $this->item->id, 'year' => 2026])
                ->call('deleteEntry', $entry->id);

            $this->fail('Entri hasil verifikasi seharusnya tidak dapat dihapus dari halaman detail.');
        } catch (ModelNotFoundException) {
            // Diharapkan: hanya entri manual yang boleh dihapus.
        }

        $this->assertDatabaseHas('monitoring_entries', ['id' => $entry->id]);
    }

    public function test_pengelola_memverifikasi_dari_halaman_detail(): void
    {
        $submission = app(CreateMonitoringSubmissionAction::class)->execute($this->item, $this->employee->id, 'Workshop', null, 8);
        $manager = User::factory()->create(['username' => 'pengelola_jp']);
        $manager->givePermissionTo(['monitoring.view', 'monitoring.manage']);

        Livewire::actingAs($manager)->test(MonitoringIndex::class, ['itemId' => $this->item->id, 'year' => 2026])
            ->call('showDetail')
            ->assertSee('Workshop')
            ->set('verificationValues.'.$submission->id, '12')
            ->call('approveSubmission', $submission->id)
            ->assertHasNoErrors();

        $this->assertSame('12.00', MonitoringEntry::firstOrFail()->value);
        $this->assertSame(MonitoringSubmission::STATUS_APPROVED, $submission->fresh()->status);
    }
}
