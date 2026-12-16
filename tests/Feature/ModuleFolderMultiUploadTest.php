<?php

namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Monitoring\Models\MonitoringEntry;
use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Monitoring\Services\MonitoringProgressService;
use App\Domain\Shared\Models\File;
use App\Domain\Shared\Models\ModuleDocument;
use App\Domain\Shared\Models\ModuleFolder;
use App\Livewire\Portal\Shared\ModuleFolderManager;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ModuleFolderMultiUploadTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private ModuleFolder $folder;

    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('pegawai.manage', 'web');
        Permission::findOrCreate('pegawai.view', 'web');

        $this->user = User::factory()->create(['username' => 'petugas_multi_upload']);
        $this->user->givePermissionTo(['pegawai.manage', 'pegawai.view']);

        $this->folder = ModuleFolder::create(['module_key' => 'kepegawaian', 'name' => 'Dokumen Umum']);
        $this->employee = Employee::create([
            'nip' => '199001012020011001', 'name' => 'Jhoni', 'employment_status' => 'PNS', 'is_active' => true,
        ]);
    }

    private function pdf(string $name): UploadedFile
    {
        return UploadedFile::fake()->create($name, 100, 'application/pdf');
    }

    public function test_upload_tiga_berkas_membuat_tiga_dokumen_dengan_judul_dari_nama_berkas(): void
    {
        Livewire::actingAs($this->user)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'kepegawaian'])
            ->call('openUploadDocument', $this->folder->id)
            ->set('fileUploads', [
                $this->pdf('Laporan Satu.pdf'),
                $this->pdf('Laporan Dua.pdf'),
                $this->pdf('Laporan Tiga.pdf'),
            ])
            ->set('documentTitle', 'Judul Diabaikan')
            ->set('documentDescription', 'Keterangan bersama')
            ->call('saveDocument')
            ->assertHasNoErrors();

        $this->assertSame(3, ModuleDocument::count());
        $this->assertEqualsCanonicalizing(
            ['Laporan Satu', 'Laporan Dua', 'Laporan Tiga'],
            ModuleDocument::pluck('title')->all(),
        );
        $this->assertSame(3, ModuleDocument::where('module_folder_id', $this->folder->id)->where('description', 'Keterangan bersama')->whereNotNull('file_id')->count());
        $this->assertCount(3, Storage::disk('local')->allFiles('module-documents/kepegawaian'));
    }

    public function test_multi_upload_folder_jp_membuat_entri_per_dokumen(): void
    {
        $item = MonitoringItem::create([
            'name' => 'JP Tahunan', 'slug' => 'jp-tahunan',
            'type' => MonitoringItem::TYPE_NUMERIC, 'period_type' => MonitoringItem::PERIOD_YEARLY,
            'target_value' => 20, 'unit_label' => 'JP',
            'source_module_key' => 'kepegawaian', 'source_folder_id' => $this->folder->id,
            'is_active' => true,
        ]);

        Livewire::actingAs($this->user)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'kepegawaian'])
            ->call('openUploadDocument', $this->folder->id)
            ->set('fileUploads', [$this->pdf('Sertifikat A.pdf'), $this->pdf('Sertifikat B.pdf')])
            ->set('documentEmployeeId', $this->employee->id)
            ->set('documentPeriodYear', 2026)
            ->set('documentJpValues', [$item->id => '5'])
            ->call('saveDocument')
            ->assertHasNoErrors();

        $this->assertSame(2, ModuleDocument::count());
        $this->assertSame(2, MonitoringEntry::count());
        $this->assertSame(2, MonitoringEntry::where('monitoring_item_id', $item->id)->where('value', 5)->where('source', 'document')->count());
        $this->assertSame(10.0, app(MonitoringProgressService::class)->statusFor($item, $this->employee->id, 2026, null)['value']);
    }

    public function test_satu_berkas_dengan_judul_manual_tetap_memakai_judul_manual(): void
    {
        Livewire::actingAs($this->user)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'kepegawaian'])
            ->call('openUploadDocument', $this->folder->id)
            ->set('fileUploads', [$this->pdf('Berkas.pdf')])
            ->set('documentTitle', 'Judul Manual')
            ->call('saveDocument')
            ->assertHasNoErrors();

        $this->assertSame(1, ModuleDocument::count());
        $this->assertSame('Judul Manual', ModuleDocument::firstOrFail()->title);
    }

    public function test_lebih_dari_dua_puluh_berkas_ditolak(): void
    {
        $files = [];
        for ($i = 1; $i <= 21; $i++) {
            $files[] = $this->pdf('Berkas '.$i.'.pdf');
        }

        Livewire::actingAs($this->user)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'kepegawaian'])
            ->call('openUploadDocument', $this->folder->id)
            ->set('fileUploads', $files)
            ->call('saveDocument')
            ->assertHasErrors('fileUploads');

        $this->assertSame(0, ModuleDocument::count());
    }

    public function test_multi_berkas_dengan_tautan_eksternal_ditolak(): void
    {
        Livewire::actingAs($this->user)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'kepegawaian'])
            ->call('openUploadDocument', $this->folder->id)
            ->set('fileUploads', [$this->pdf('A.pdf'), $this->pdf('B.pdf')])
            ->set('externalUrl', 'https://contoh.test/tautan')
            ->call('saveDocument')
            ->assertHasErrors('externalUrl');

        $this->assertSame(0, ModuleDocument::count());
    }

    public function test_tanpa_berkas_dan_tanpa_tautan_menghasilkan_error(): void
    {
        Livewire::actingAs($this->user)
            ->test(ModuleFolderManager::class, ['moduleKey' => 'kepegawaian'])
            ->call('openUploadDocument', $this->folder->id)
            ->set('documentTitle', 'Tanpa Berkas')
            ->call('saveDocument')
            ->assertHasErrors('fileUploads');

        $this->assertSame(0, ModuleDocument::count());
    }

    public function test_kegagalan_di_tengah_multi_upload_tidak_menyisakan_dokumen_atau_berkas(): void
    {
        $attempts = 0;
        File::creating(function () use (&$attempts) {
            $attempts++;
            if ($attempts === 2) {
                throw new \RuntimeException('Gagal menyimpan berkas');
            }
        });

        try {
            Livewire::actingAs($this->user)
                ->test(ModuleFolderManager::class, ['moduleKey' => 'kepegawaian'])
                ->call('openUploadDocument', $this->folder->id)
                ->set('fileUploads', [$this->pdf('Pertama.pdf'), $this->pdf('Kedua.pdf')])
                ->call('saveDocument');
            $this->fail('Seharusnya melempar exception');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Gagal menyimpan berkas', $exception->getMessage());
        } finally {
            File::flushEventListeners();
        }

        $this->assertSame(0, ModuleDocument::count());
        $this->assertSame(0, File::count());
        $this->assertSame(0, MonitoringEntry::count());
        $this->assertCount(0, Storage::disk('local')->allFiles('module-documents/kepegawaian'));
    }
}
