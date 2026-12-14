<?php

namespace Tests\Feature;

use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Shared\Models\ModuleFolder;
use App\Livewire\Portal\Monitoring\MonitoringIndex;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class MonitoringItemManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    private User $viewer;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('monitoring.view', 'web');
        Permission::findOrCreate('monitoring.manage', 'web');

        $this->manager = User::factory()->create(['username' => 'pengelola_monitoring']);
        $this->manager->givePermissionTo(['monitoring.view', 'monitoring.manage']);

        $this->viewer = User::factory()->create(['username' => 'pemantau']);
        $this->viewer->givePermissionTo('monitoring.view');
    }

    public function test_pengelola_dapat_membuat_mengubah_menonaktifkan_dan_menghapus_item(): void
    {
        $folder = ModuleFolder::create(['module_key' => 'kinerja', 'name' => 'SKP Bulanan dan Tahunan, PPK per Tahun']);

        Livewire::actingAs($this->manager)->test(MonitoringIndex::class)
            ->call('openCreateItem')
            ->set('formName', 'SKP Bulanan')
            ->set('formType', MonitoringItem::TYPE_DOCUMENT)
            ->set('formPeriodType', MonitoringItem::PERIOD_MONTHLY)
            ->set('formTargetValue', '1')
            ->set('formSourceFolderId', $folder->id)
            ->set('formAccent', 'bps-blue')
            ->set('formIcon', 'o-document-check')
            ->call('saveItem')
            ->assertHasNoErrors();

        $item = MonitoringItem::where('slug', 'skp-bulanan')->firstOrFail();
        $this->assertSame('kinerja', $item->source_module_key);
        $this->assertSame('1.00', $item->target_value);

        Livewire::actingAs($this->manager)->test(MonitoringIndex::class)
            ->call('openEditItem', $item->id)
            ->set('formName', 'SKP Bulanan Wajib')
            ->call('saveItem')
            ->assertHasNoErrors();

        $this->assertSame('SKP Bulanan Wajib', $item->fresh()->name);

        Livewire::actingAs($this->manager)->test(MonitoringIndex::class)
            ->call('toggleItem', $item->id);

        $this->assertFalse($item->fresh()->is_active);

        Livewire::actingAs($this->manager)->test(MonitoringIndex::class)
            ->call('deleteItem', $item->id);

        $this->assertDatabaseMissing('monitoring_items', ['id' => $item->id]);
    }

    public function test_folder_wajib_untuk_item_dokumen_dan_pengguna_biasa_tidak_boleh_mengelola(): void
    {
        Livewire::actingAs($this->manager)->test(MonitoringIndex::class)
            ->call('openCreateItem')
            ->set('formName', 'Tanpa Folder')
            ->set('formType', MonitoringItem::TYPE_DOCUMENT)
            ->set('formPeriodType', MonitoringItem::PERIOD_MONTHLY)
            ->call('saveItem')
            ->assertHasErrors('formSourceFolderId');

        Livewire::actingAs($this->viewer)->test(MonitoringIndex::class)
            ->call('openCreateItem')
            ->assertForbidden();
    }
}
