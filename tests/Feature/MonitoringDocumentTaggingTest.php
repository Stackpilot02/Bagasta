<?php

namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Monitoring\Models\MonitoringItem;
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

class MonitoringDocumentTaggingTest extends TestCase
{
    use RefreshDatabase;

    public function test_unggahan_pada_folder_termontor_wajib_pegawai_dan_periode(): void
    {
        Storage::fake('local');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('kinerja.manage_entries', 'web');
        Permission::findOrCreate('kinerja.view_own', 'web');

        $user = User::factory()->create(['username' => 'ketua_upload']);
        $user->givePermissionTo(['kinerja.manage_entries', 'kinerja.view_own']);

        $employee = Employee::create(['nip' => '199001012020011001', 'name' => 'Jhoni', 'employment_status' => 'PNS', 'is_active' => true]);
        $folder = ModuleFolder::create(['module_key' => 'kinerja', 'name' => 'SKP Bulanan dan Tahunan, PPK per Tahun']);

        MonitoringItem::create([
            'name' => 'SKP Bulanan', 'slug' => 'skp-bulanan',
            'type' => MonitoringItem::TYPE_DOCUMENT,
            'period_type' => MonitoringItem::PERIOD_MONTHLY,
            'target_value' => 1, 'source_module_key' => 'kinerja',
            'source_folder_id' => $folder->id, 'is_active' => true,
        ]);

        $component = Livewire::actingAs($user)->test(ModuleFolderManager::class, ['moduleKey' => 'kinerja'])
            ->call('openUploadDocument', $folder->id)
            ->set('documentTitle', 'SKP November Jhoni')
            ->set('fileUpload', UploadedFile::fake()->create('skp.pdf', 100, 'application/pdf'));

        $component->call('saveDocument')->assertHasErrors(['documentEmployeeId', 'documentPeriodYear']);

        $component->set('documentEmployeeId', $employee->id)
            ->set('documentPeriodYear', 2026)
            ->set('documentPeriodMonth', 11)
            ->call('saveDocument')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('module_documents', [
            'title' => 'SKP November Jhoni',
            'employee_id' => $employee->id,
            'period_year' => 2026,
            'period_month' => 11,
        ]);
    }

    public function test_folder_tidak_termontor_tidak_memerlukan_tag(): void
    {
        Storage::fake('local');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('kinerja.manage_entries', 'web');
        Permission::findOrCreate('kinerja.view_own', 'web');

        $user = User::factory()->create(['username' => 'ketua_upload_2']);
        $user->givePermissionTo(['kinerja.manage_entries', 'kinerja.view_own']);
        $folder = ModuleFolder::create(['module_key' => 'kinerja', 'name' => 'Dokumen Lain']);

        Livewire::actingAs($user)->test(ModuleFolderManager::class, ['moduleKey' => 'kinerja'])
            ->call('openUploadDocument', $folder->id)
            ->set('documentTitle', 'Dokumen Biasa')
            ->set('fileUpload', UploadedFile::fake()->create('biasa.pdf', 100, 'application/pdf'))
            ->call('saveDocument')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('module_documents', ['title' => 'Dokumen Biasa', 'employee_id' => null]);
    }

    public function test_dokumen_lama_dapat_ditandai_lewat_edit(): void
    {
        Storage::fake('local');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('kinerja.manage_entries', 'web');
        Permission::findOrCreate('kinerja.view_own', 'web');

        $user = User::factory()->create(['username' => 'ketua_upload_3']);
        $user->givePermissionTo(['kinerja.manage_entries', 'kinerja.view_own']);
        $employee = Employee::create(['nip' => '199001012020011007', 'name' => 'Sari', 'employment_status' => 'PNS', 'is_active' => true]);
        $folder = ModuleFolder::create(['module_key' => 'kinerja', 'name' => 'SKP Bulanan dan Tahunan, PPK per Tahun']);

        MonitoringItem::create([
            'name' => 'SKP Bulanan', 'slug' => 'skp-bulanan',
            'type' => MonitoringItem::TYPE_DOCUMENT, 'period_type' => MonitoringItem::PERIOD_MONTHLY,
            'target_value' => 1, 'source_module_key' => 'kinerja', 'source_folder_id' => $folder->id, 'is_active' => true,
        ]);

        $document = ModuleDocument::create([
            'module_folder_id' => $folder->id,
            'title' => 'SKP Lama',
            'external_url' => 'https://example.go.id/skp-lama',
        ]);

        Livewire::actingAs($user)->test(ModuleFolderManager::class, ['moduleKey' => 'kinerja'])
            ->call('openEditDocument', $document->id)
            ->set('documentEmployeeId', $employee->id)
            ->set('documentPeriodYear', 2026)
            ->set('documentPeriodMonth', 11)
            ->call('saveDocument')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('module_documents', [
            'id' => $document->id,
            'employee_id' => $employee->id,
            'period_year' => 2026,
            'period_month' => 11,
        ]);
    }
}
