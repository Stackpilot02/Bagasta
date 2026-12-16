<?php

namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Shared\Models\ModuleDocument;
use App\Domain\Shared\Models\ModuleFolder;
use App\Livewire\Portal\Monitoring\MonitoringCards;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class MonitoringDashboardTest extends TestCase
{
    use RefreshDatabase;

    private MonitoringItem $item;

    private Employee $done;

    private Employee $notDone;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('monitoring.view', 'web');
        Permission::findOrCreate('monitoring.manage', 'web');

        $folder = ModuleFolder::create(['module_key' => 'kinerja', 'name' => 'SKP']);
        $this->item = MonitoringItem::create([
            'name' => 'SKP Bulanan', 'slug' => 'skp-bulanan',
            'type' => MonitoringItem::TYPE_DOCUMENT, 'period_type' => MonitoringItem::PERIOD_MONTHLY,
            'target_value' => 1, 'source_module_key' => 'kinerja', 'source_folder_id' => $folder->id,
            'is_active' => true, 'sort_order' => 10,
        ]);

        $this->done = Employee::create(['nip' => '199001012020011001', 'name' => 'Jhoni', 'employment_status' => 'PNS', 'is_active' => true]);
        $this->notDone = Employee::create(['nip' => '199001012020011002', 'name' => 'Rina', 'employment_status' => 'PNS', 'is_active' => true]);

        ModuleDocument::create([
            'module_folder_id' => $folder->id, 'title' => 'SKP Jhoni',
            'employee_id' => $this->done->id,
            'period_year' => (int) now()->timezone('Asia/Jakarta')->format('Y'),
            'period_month' => (int) now()->timezone('Asia/Jakarta')->format('n'),
        ]);
    }

    public function test_pemegang_izin_melihat_agregat_dan_nama_yang_belum(): void
    {
        $user = User::factory()->create(['username' => 'pimpinan_monitoring']);
        $user->givePermissionTo('monitoring.view');

        Livewire::actingAs($user)->test(MonitoringCards::class)
            ->assertSee('SKP Bulanan')
            ->assertSee('1/2')
            ->assertSee('Rina')
            ->assertDontSee('Jhoni')
            ->assertSee('Lihat semua')
            ->assertSee('xl:grid-cols-4')
            ->assertSee('line-clamp-2');
    }

    public function test_tautan_lihat_semua_mengarah_ke_detail_item(): void
    {
        $user = User::factory()->create(['username' => 'pemantau_lihat_semua']);
        $user->givePermissionTo('monitoring.view');

        Livewire::actingAs($user)
            ->test(MonitoringCards::class)
            ->assertSeeHtml('href="'.e(route('monitoring.index', ['item' => $this->item->slug])).'"');
    }

    public function test_pegawai_hanya_melihat_status_pribadi(): void
    {
        $user = User::factory()->create(['username' => 'pegawai_monitoring', 'employee_id' => $this->notDone->id]);

        Livewire::actingAs($user)->test(MonitoringCards::class)
            ->assertSee('SKP Bulanan')
            ->assertSee('Belum')
            ->assertDontSee('Jhoni')
            ->assertDontSee('Lihat semua');
    }

    public function test_akun_tanpa_pegawai_dan_tanpa_izin_tidak_melihat_kartu(): void
    {
        $user = User::factory()->create(['username' => 'admin_tanpa_pegawai']);

        Livewire::actingAs($user)->test(MonitoringCards::class)
            ->assertDontSee('SKP Bulanan')
            ->assertDontSee('Lihat semua');
    }

    public function test_item_nonaktif_dan_tanpa_item_tidak_menampilkan_section(): void
    {
        $this->item->update(['is_active' => false]);
        $user = User::factory()->create(['username' => 'pemantau_nonaktif']);
        $user->givePermissionTo('monitoring.view');

        Livewire::actingAs($user)->test(MonitoringCards::class)->assertDontSee('SKP Bulanan');
    }
}
