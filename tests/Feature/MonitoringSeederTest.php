<?php

namespace Tests\Feature;

use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Shared\Models\ModuleFolder;
use Database\Seeders\ModuleFolderSeeder;
use Database\Seeders\MonitoringItemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonitoringSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_membuat_item_bawaan_secara_idempoten(): void
    {
        $this->seed(ModuleFolderSeeder::class);
        $this->seed(MonitoringItemSeeder::class);
        $this->seed(MonitoringItemSeeder::class);

        $this->assertSame(4, MonitoringItem::count());
        $this->assertDatabaseHas('monitoring_items', [
            'slug' => 'jp-tahunan',
            'type' => MonitoringItem::TYPE_NUMERIC,
            'target_value' => 20,
            'unit_label' => 'JP',
        ]);
        $this->assertDatabaseHas('monitoring_items', ['slug' => 'skp-bulanan', 'period_type' => MonitoringItem::PERIOD_MONTHLY]);
        $this->assertDatabaseHas('monitoring_items', ['slug' => 'skp-bulanan', 'source_module_key' => 'kinerja']);
    }

    public function test_folder_skp_yang_diganti_nama_tetap_dikenali(): void
    {
        $this->seed(ModuleFolderSeeder::class);
        ModuleFolder::where('module_key', 'kinerja')
            ->where('name', 'SKP Bulanan dan Tahunan, PPK per Tahun')
            ->update(['name' => 'SKP dan PPK Pegawai']);

        $this->seed(MonitoringItemSeeder::class);

        $this->assertDatabaseHas('monitoring_items', ['slug' => 'skp-bulanan']);
    }

    public function test_folder_yang_tidak_ada_dilewati_tanpa_error(): void
    {
        $this->seed(ModuleFolderSeeder::class);
        ModuleFolder::where('module_key', 'pengumuman')->delete();

        $this->seed(MonitoringItemSeeder::class);

        $this->assertDatabaseMissing('monitoring_items', ['slug' => 'spt-tahunan']);
        $this->assertDatabaseHas('monitoring_items', ['slug' => 'skp-bulanan']);
    }
}
