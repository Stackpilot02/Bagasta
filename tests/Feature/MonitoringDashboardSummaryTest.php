<?php

namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\Team;
use App\Domain\Monitoring\Models\MonitoringEntry;
use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Monitoring\Models\MonitoringSubmission;
use App\Domain\Shared\Models\ModuleDocument;
use App\Domain\Shared\Models\ModuleFolder;
use App\Livewire\Portal\Monitoring\MonitoringIndex;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class MonitoringDashboardSummaryTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('monitoring.view', 'web');
        Permission::findOrCreate('monitoring.manage', 'web');

        $this->manager = User::factory()->create(['username' => 'pemantau_dashboard']);
        $this->manager->givePermissionTo(['monitoring.view', 'monitoring.manage']);
    }

    private function employee(string $name, string $nip, ?int $teamId = null): Employee
    {
        return Employee::create([
            'nip' => $nip, 'name' => $name, 'employment_status' => 'PNS', 'is_active' => true, 'team_id' => $teamId,
        ]);
    }

    public function test_ringkasan_jp_menampilkan_kpi_dan_top_bottom_pegawai(): void
    {
        $item = MonitoringItem::create([
            'name' => 'JP Tahunan', 'slug' => 'jp-tahunan',
            'type' => MonitoringItem::TYPE_NUMERIC, 'period_type' => MonitoringItem::PERIOD_YEARLY,
            'target_value' => 20, 'unit_label' => 'JP', 'is_active' => true,
        ]);

        $a = $this->employee('Andi', '199001012020011001');
        $b = $this->employee('Budi', '199001012020011002');
        $c = $this->employee('Citra', '199001012020011003');

        foreach ([[$a, 52], [$b, 8], [$c, 0]] as [$employee, $value]) {
            if ($value > 0) {
                MonitoringEntry::create([
                    'monitoring_item_id' => $item->id, 'employee_id' => $employee->id,
                    'period_year' => 2026, 'period_month' => null,
                    'title' => 'Kegiatan '.$employee->name, 'value' => $value, 'source' => 'manual',
                ]);
            }
        }
        MonitoringSubmission::create([
            'monitoring_item_id' => $item->id, 'employee_id' => $b->id,
            'period_year' => 2026, 'period_month' => null,
            'title' => 'Usulan Pending', 'value' => 4, 'status' => MonitoringSubmission::STATUS_PENDING,
        ]);

        Livewire::actingAs($this->manager)
            ->test(MonitoringIndex::class, ['itemId' => $item->id, 'year' => 2026])
            ->assertSet('viewMode', 'summary')
            ->assertSee('Ringkasan')
            ->assertSee('Detail Pegawai')
            ->assertSee('Pegawai dengan Capaian Terbanyak')
            ->assertSee('Pegawai dengan Capaian Terendah')
            ->assertSee('Total JP Terkumpul')
            ->assertSee('60 JP')
            ->assertSee('Rata-rata 20 JP per pegawai')
            ->assertSee('Menunggu Verifikasi')
            ->assertSee('1 usulan')
            ->assertSee('4 JP belum dihitung')
            ->assertSeeInOrder(['Andi', '52 JP', 'Budi', '8 JP'])
            ->assertSeeInOrder(['Pegawai dengan Capaian Terendah', 'Citra', '0 JP', 'Budi', '8 JP'])
            ->assertDontSee('Tambah entri');

        Livewire::actingAs($this->manager)
            ->test(MonitoringIndex::class, ['itemId' => $item->id, 'year' => 2026])
            ->call('showDetail')
            ->assertSee('Tambah entri')
            ->assertSee('Cari pegawai');
    }

    public function test_ringkasan_item_dokumen_memakai_satuan_dokumen(): void
    {
        Storage::fake('local');
        $folder = ModuleFolder::create(['module_key' => 'kinerja', 'name' => 'SKP']);
        $item = MonitoringItem::create([
            'name' => 'SKP Bulanan', 'slug' => 'skp-bulanan',
            'type' => MonitoringItem::TYPE_DOCUMENT, 'period_type' => MonitoringItem::PERIOD_MONTHLY,
            'target_value' => 1, 'source_module_key' => 'kinerja', 'source_folder_id' => $folder->id,
            'is_active' => true,
        ]);
        $employee = $this->employee('Dewi', '199001012020011009');
        $other = $this->employee('Eka', '199001012020011010');
        ModuleDocument::create([
            'module_folder_id' => $folder->id, 'title' => 'SKP Januari',
            'employee_id' => $employee->id, 'period_year' => 2026, 'period_month' => 1,
        ]);

        Livewire::actingAs($this->manager)
            ->test(MonitoringIndex::class, ['itemId' => $item->id, 'year' => 2026, 'month' => 1])
            ->assertSee('Pegawai dengan Capaian Terbanyak')
            ->assertSee('Rata-rata 0,5 dokumen per pegawai')
            ->assertSeeInOrder(['Pegawai dengan Capaian Terbanyak', 'Dewi', '1 dokumen'])
            ->assertSeeInOrder(['Pegawai dengan Capaian Terendah', $other->name, '0 dokumen']);
    }

    public function test_filter_tim_dan_cari_tidak_memengaruhi_ringkasan(): void
    {
        $item = MonitoringItem::create([
            'name' => 'JP Tahunan', 'slug' => 'jp-tahunan',
            'type' => MonitoringItem::TYPE_NUMERIC, 'period_type' => MonitoringItem::PERIOD_YEARLY,
            'target_value' => 20, 'unit_label' => 'JP', 'is_active' => true,
        ]);
        $team = Team::create(['code' => 'T1', 'name' => 'Tim Satu', 'is_active' => true]);
        $otherTeam = Team::create(['code' => 'T2', 'name' => 'Tim Dua', 'is_active' => true]);
        $a = $this->employee('Andi', '199001012020011001', $team->id);
        $b = $this->employee('Budi', '199001012020011002', $otherTeam->id);

        foreach ([[$a, 52], [$b, 8]] as [$employee, $value]) {
            MonitoringEntry::create([
                'monitoring_item_id' => $item->id, 'employee_id' => $employee->id,
                'period_year' => 2026, 'period_month' => null,
                'title' => 'Kegiatan '.$employee->name, 'value' => $value, 'source' => 'manual',
            ]);
        }

        Livewire::actingAs($this->manager)
            ->test(MonitoringIndex::class, ['itemId' => $item->id, 'year' => 2026])
            ->set('teamId', $team->id)
            ->set('search', 'Andi')
            ->assertSet('viewMode', 'summary')
            ->assertSee('1/2')
            ->assertSee('Budi')
            ->call('showDetail')
            ->assertSee('Andi')
            ->assertDontSee('Budi')
            ->assertSee('1/1');
    }

    public function test_halaman_lihat_semua_default_ke_ringkasan_item_terpilih(): void
    {
        $item = MonitoringItem::create([
            'name' => 'JP Tahunan', 'slug' => 'jp-tahunan',
            'type' => MonitoringItem::TYPE_NUMERIC, 'period_type' => MonitoringItem::PERIOD_YEARLY,
            'target_value' => 20, 'unit_label' => 'JP', 'is_active' => true,
        ]);

        $this->actingAs($this->manager)
            ->get(route('monitoring.index', ['item' => $item->slug]))
            ->assertOk()
            ->assertSee('Ringkasan')
            ->assertSee('Pegawai dengan Capaian Terbanyak')
            ->assertSeeHtml('<h2 class="text-sm font-semibold text-ink-900">JP Tahunan</h2>');
    }
}
