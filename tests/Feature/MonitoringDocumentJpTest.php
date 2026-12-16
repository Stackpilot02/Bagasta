<?php

namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Monitoring\Actions\ApproveMonitoringSubmissionAction;
use App\Domain\Monitoring\Actions\CreateMonitoringSubmissionAction;
use App\Domain\Monitoring\Models\MonitoringEntry;
use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Monitoring\Services\MonitoringProgressService;
use App\Domain\Shared\Models\ModuleDocument;
use App\Domain\Shared\Models\ModuleFolder;
use App\Livewire\Portal\Shared\ModuleFolderManager;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class MonitoringDocumentJpTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Employee $employee;

    private ModuleFolder $folder;

    private ModuleFolder $subfolder;

    private ModuleFolder $otherFolder;

    private MonitoringItem $item;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('pegawai.manage', 'web');
        Permission::findOrCreate('pegawai.view', 'web');

        $this->user = User::factory()->create(['username' => 'petugas_kompetensi']);
        $this->user->givePermissionTo(['pegawai.manage', 'pegawai.view']);

        $this->folder = ModuleFolder::create(['module_key' => 'kepegawaian', 'name' => 'Kompetensi Pegawai']);
        $this->subfolder = ModuleFolder::create(['module_key' => 'kepegawaian', 'name' => 'Tahun 2026', 'parent_id' => $this->folder->id]);
        $this->otherFolder = ModuleFolder::create(['module_key' => 'kepegawaian', 'name' => 'Dokumen Lain']);

        $this->employee = Employee::create(['nip' => '199001012020011001', 'name' => 'Jhoni', 'employment_status' => 'PNS', 'is_active' => true]);

        $this->item = MonitoringItem::create([
            'name' => 'JP Tahunan', 'slug' => 'jp-tahunan',
            'type' => MonitoringItem::TYPE_NUMERIC, 'period_type' => MonitoringItem::PERIOD_YEARLY,
            'target_value' => 20, 'unit_label' => 'JP',
            'source_module_key' => 'kepegawaian', 'source_folder_id' => $this->folder->id,
            'is_active' => true,
        ]);
    }

    private function uploadCertificate(array $jpValues = []): Testable
    {
        return Livewire::actingAs($this->user)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'kepegawaian'])
            ->call('openUploadDocument', $this->subfolder->id)
            ->set('documentTitle', 'Workshop Statistik')
            ->set('fileUpload', UploadedFile::fake()->create('sertifikat.pdf', 100, 'application/pdf'))
            ->set('documentEmployeeId', $this->employee->id)
            ->set('documentPeriodYear', 2026)
            ->set('documentJpValues', $jpValues);
    }

    public function test_unggah_sertifikat_folder_jp_tanpa_jumlah_jp_ditolak(): void
    {
        $this->uploadCertificate()->call('saveDocument')->assertHasErrors("documentJpValues.{$this->item->id}");

        $this->assertSame(0, ModuleDocument::count());
        $this->assertSame(0, MonitoringEntry::count());
    }

    public function test_unggah_sertifikat_dengan_jp_langsung_terhitung(): void
    {
        $this->uploadCertificate([$this->item->id => '8'])->call('saveDocument')->assertHasNoErrors();

        $document = ModuleDocument::firstOrFail();
        $this->assertSame($this->subfolder->id, $document->module_folder_id);
        $this->assertSame($this->employee->id, $document->employee_id);

        $entry = MonitoringEntry::firstOrFail();
        $this->assertSame($document->id, $entry->module_document_id);
        $this->assertSame($this->item->id, $entry->monitoring_item_id);
        $this->assertSame('document', $entry->source);
        $this->assertSame('8.00', $entry->value);

        $status = app(MonitoringProgressService::class)->statusFor($this->item, $this->employee->id, 2026, null);
        $this->assertSame(8.0, $status['value']);
    }

    public function test_edit_jp_memperbarui_entri_yang_sama(): void
    {
        $this->uploadCertificate([$this->item->id => '8'])->call('saveDocument')->assertHasNoErrors();
        $document = ModuleDocument::firstOrFail();

        Livewire::actingAs($this->user)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'kepegawaian'])
            ->call('openEditDocument', $document->id)
            ->assertSet("documentJpValues.{$this->item->id}", fn ($value) => (float) $value === 8.0)
            ->set("documentJpValues.{$this->item->id}", '10')
            ->call('saveDocument')
            ->assertHasNoErrors();

        $this->assertSame(1, MonitoringEntry::count());
        $this->assertSame('10.00', MonitoringEntry::firstOrFail()->value);
    }

    public function test_hapus_dokumen_menghapus_entri_jp_tertaut(): void
    {
        $this->uploadCertificate([$this->item->id => '8'])->call('saveDocument')->assertHasNoErrors();
        $document = ModuleDocument::firstOrFail();

        Livewire::actingAs($this->user)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'kepegawaian'])
            ->call('deleteDocument', $document->id);

        $this->assertSame(0, MonitoringEntry::count());
    }

    public function test_pindah_dokumen_ke_folder_non_jp_menghapus_entri(): void
    {
        $this->uploadCertificate([$this->item->id => '8'])->call('saveDocument')->assertHasNoErrors();
        $document = ModuleDocument::firstOrFail();

        Livewire::actingAs($this->user)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'kepegawaian'])
            ->call('openEditDocument', $document->id)
            ->set('targetFolderId', $this->otherFolder->id)
            ->call('saveDocument')
            ->assertHasNoErrors();

        $this->assertSame($this->otherFolder->id, $document->fresh()->module_folder_id);
        $this->assertSame(0, MonitoringEntry::count());
    }

    public function test_dokumen_lama_tanpa_jp_dapat_diedit_untuk_menambah_entri(): void
    {
        $document = ModuleDocument::create([
            'module_folder_id' => $this->subfolder->id,
            'title' => 'Sertifikat Lama',
            'employee_id' => $this->employee->id,
            'period_year' => 2026,
            'external_url' => 'https://contoh.test/sertifikat-lama',
            'created_by' => $this->user->id,
        ]);

        Livewire::actingAs($this->user)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'kepegawaian'])
            ->call('openEditDocument', $document->id)
            ->set("documentJpValues.{$this->item->id}", '6')
            ->call('saveDocument')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('monitoring_entries', [
            'module_document_id' => $document->id,
            'monitoring_item_id' => $this->item->id,
            'value' => 6,
            'source' => 'document',
        ]);
    }

    public function test_simpan_dokumen_dan_entri_jp_dibatalkan_bila_sinkronisasi_gagal(): void
    {
        $this->uploadCertificate([$this->item->id => '8'])->call('saveDocument')->assertHasNoErrors();
        $document = ModuleDocument::firstOrFail();

        MonitoringEntry::updating(function () {
            throw new \RuntimeException('Gagal sinkronisasi');
        });

        try {
            Livewire::actingAs($this->user)
                ->test(ModuleFolderManager::class, ['moduleKey' => 'kepegawaian'])
                ->call('openEditDocument', $document->id)
                ->set('documentTitle', 'Judul Baru')
                ->set("documentJpValues.{$this->item->id}", '10')
                ->call('saveDocument');
            $this->fail('Seharusnya melempar exception');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Gagal sinkronisasi', $exception->getMessage());
        } finally {
            MonitoringEntry::flushEventListeners();
        }

        $this->assertSame('Workshop Statistik', $document->fresh()->title);
        $this->assertSame('8.00', MonitoringEntry::firstOrFail()->value);
    }

    public function test_dokumen_hasil_approval_usulan_tidak_menghitung_ganda_saat_diedit(): void
    {
        $this->actingAs($this->user);
        $submission = app(CreateMonitoringSubmissionAction::class)->execute(
            $this->item,
            $this->employee->id,
            'Workshop Statistik',
            null,
            8,
            UploadedFile::fake()->create('sertifikat.pdf', 100, 'application/pdf'),
        );
        app(ApproveMonitoringSubmissionAction::class)->execute($submission, 8, $this->user->id);

        $document = ModuleDocument::firstOrFail();
        $entry = MonitoringEntry::firstOrFail();
        $this->assertSame($document->id, $entry->module_document_id);
        $this->assertSame('submission', $entry->source);

        Livewire::actingAs($this->user)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'kepegawaian'])
            ->call('openEditDocument', $document->id)
            ->assertSet("documentJpValues.{$this->item->id}", fn ($value) => (float) $value === 8.0)
            ->set("documentJpValues.{$this->item->id}", '10')
            ->call('saveDocument')
            ->assertHasNoErrors();

        $this->assertSame(1, MonitoringEntry::count());
        $status = app(MonitoringProgressService::class)->statusFor($this->item, $this->employee->id, (int) now()->format('Y'), null);
        $this->assertSame(10.0, $status['value']);
    }

    public function test_rename_cepat_menyinkronkan_judul_entri_jp(): void
    {
        $this->uploadCertificate([$this->item->id => '8'])->call('saveDocument')->assertHasNoErrors();
        $document = ModuleDocument::firstOrFail();

        Livewire::actingAs($this->user)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'kepegawaian'])
            ->call('openRenameDocument', $document->id)
            ->set('renameTitle', 'Judul Sertifikat Baru')
            ->call('saveRename')
            ->assertHasNoErrors();

        $this->assertSame('Judul Sertifikat Baru', MonitoringEntry::firstOrFail()->title);
    }

    public function test_hapus_folder_menghapus_entri_jp_tertaut(): void
    {
        $this->uploadCertificate([$this->item->id => '8'])->call('saveDocument')->assertHasNoErrors();

        Livewire::actingAs($this->user)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'kepegawaian'])
            ->call('deleteFolder', $this->subfolder->id);

        $this->assertSame(0, ModuleDocument::count());
        $this->assertSame(0, MonitoringEntry::count());
    }

    public function test_dua_item_numerik_pada_satu_folder_disimpan_per_item(): void
    {
        $itemB = MonitoringItem::create([
            'name' => 'JP Lain', 'slug' => 'jp-lain',
            'type' => MonitoringItem::TYPE_NUMERIC, 'period_type' => MonitoringItem::PERIOD_YEARLY,
            'target_value' => 10, 'unit_label' => 'JP',
            'source_module_key' => 'kepegawaian', 'source_folder_id' => $this->folder->id,
            'is_active' => true,
        ]);

        $this->uploadCertificate([$this->item->id => '8', $itemB->id => '4'])
            ->call('saveDocument')
            ->assertHasNoErrors();

        $this->assertSame(2, MonitoringEntry::count());
        $this->assertDatabaseHas('monitoring_entries', ['monitoring_item_id' => $this->item->id, 'value' => 8]);
        $this->assertDatabaseHas('monitoring_entries', ['monitoring_item_id' => $itemB->id, 'value' => 4]);
    }

    public function test_pindah_ke_folder_item_numerik_lain_mengganti_entri(): void
    {
        $itemB = MonitoringItem::create([
            'name' => 'JP Lain', 'slug' => 'jp-lain',
            'type' => MonitoringItem::TYPE_NUMERIC, 'period_type' => MonitoringItem::PERIOD_YEARLY,
            'target_value' => 10, 'unit_label' => 'JP',
            'source_module_key' => 'kepegawaian', 'source_folder_id' => $this->otherFolder->id,
            'is_active' => true,
        ]);

        $this->uploadCertificate([$this->item->id => '8'])->call('saveDocument')->assertHasNoErrors();
        $document = ModuleDocument::firstOrFail();

        Livewire::actingAs($this->user)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'kepegawaian'])
            ->call('openEditDocument', $document->id)
            ->set('targetFolderId', $this->otherFolder->id)
            ->set('documentJpValues', [$itemB->id => '5'])
            ->call('saveDocument')
            ->assertHasNoErrors();

        $this->assertSame(1, MonitoringEntry::count());
        $this->assertDatabaseHas('monitoring_entries', [
            'module_document_id' => $document->id,
            'monitoring_item_id' => $itemB->id,
            'value' => 5,
        ]);
    }

    public function test_jumlah_jp_di_luar_batas_ditolak(): void
    {
        $this->uploadCertificate([$this->item->id => '0'])->call('saveDocument')->assertHasErrors("documentJpValues.{$this->item->id}");
        $this->uploadCertificate([$this->item->id => '1000.01'])->call('saveDocument')->assertHasErrors("documentJpValues.{$this->item->id}");
        $this->assertSame(0, ModuleDocument::count());
        $this->assertSame(0, MonitoringEntry::count());

        $this->uploadCertificate([$this->item->id => '0.01'])->call('saveDocument')->assertHasNoErrors();
        $this->assertSame(1, ModuleDocument::count());
    }
}
