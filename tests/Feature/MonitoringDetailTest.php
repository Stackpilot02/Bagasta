<?php

namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\Team;
use App\Domain\Monitoring\Models\MonitoringEntry;
use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Shared\Models\ModuleDocument;
use App\Domain\Shared\Models\ModuleFolder;
use App\Livewire\Portal\Monitoring\MonitoringIndex;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class MonitoringDetailTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    private Employee $employee;

    private MonitoringItem $item;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('monitoring.view', 'web');
        Permission::findOrCreate('monitoring.manage', 'web');

        $this->manager = User::factory()->create(['username' => 'verifikator']);
        $this->manager->givePermissionTo(['monitoring.view', 'monitoring.manage']);

        $team = Team::create(['code' => 'T1', 'name' => 'Tim Satu', 'is_active' => true]);
        $this->employee = Employee::create([
            'nip' => '199001012020011001', 'name' => 'Jhoni', 'employment_status' => 'PNS',
            'is_active' => true, 'team_id' => $team->id,
        ]);

        $this->item = MonitoringItem::create([
            'name' => 'SKP Bulanan', 'slug' => 'skp-bulanan',
            'type' => MonitoringItem::TYPE_DOCUMENT, 'period_type' => MonitoringItem::PERIOD_MONTHLY,
            'target_value' => 1, 'source_module_key' => 'kinerja', 'is_active' => true,
        ]);
    }

    public function test_daftar_menampilkan_pegawai_dan_koreksi_manual_menentukan_status(): void
    {
        Livewire::actingAs($this->manager)
            ->test(MonitoringIndex::class, ['itemId' => $this->item->id, 'year' => 2026, 'month' => 11])
            ->call('showDetail')
            ->assertSee('Jhoni')
            ->assertSee('Belum')
            ->call('openCorrection', $this->employee->id)
            ->set('correctionStatus', 'done')
            ->set('correctionNote', 'Berkas dikirim via WhatsApp')
            ->call('saveCorrection')
            ->assertHasNoErrors()
            ->assertSee('Sudah');

        $this->assertDatabaseHas('monitoring_overrides', [
            'monitoring_item_id' => $this->item->id,
            'employee_id' => $this->employee->id,
            'period_year' => 2026,
            'period_month' => 11,
            'status' => 'done',
        ]);

        Livewire::actingAs($this->manager)
            ->test(MonitoringIndex::class, ['itemId' => $this->item->id, 'year' => 2026, 'month' => 11])
            ->call('showDetail')
            ->call('clearCorrection', $this->employee->id)
            ->assertSee('Belum');

        $this->assertDatabaseCount('monitoring_overrides', 0);
    }

    public function test_pengelola_dapat_menambah_dan_menghapus_entri_jp_manual(): void
    {
        $item = MonitoringItem::create([
            'name' => 'JP Tahunan', 'slug' => 'jp-tahunan',
            'type' => MonitoringItem::TYPE_NUMERIC, 'period_type' => MonitoringItem::PERIOD_YEARLY,
            'target_value' => 20, 'unit_label' => 'JP', 'is_active' => true,
        ]);

        $component = Livewire::actingAs($this->manager)
            ->test(MonitoringIndex::class, ['itemId' => $item->id, 'year' => 2026])
            ->call('openEntry', $this->employee->id)
            ->set('entryTitle', 'Workshop Statistik')
            ->set('entryValue', '8')
            ->call('saveEntry')
            ->assertHasNoErrors();

        $entry = MonitoringEntry::firstOrFail();
        $this->assertSame('8.00', $entry->value);

        $component->call('deleteEntry', $entry->id);
        $this->assertDatabaseCount('monitoring_entries', 0);
    }

    public function test_filter_pencarian_dan_tim_menyaring_daftar(): void
    {
        $other = Employee::create(['nip' => '199001012020011002', 'name' => 'Rina', 'employment_status' => 'PNS', 'is_active' => true]);

        Livewire::actingAs($this->manager)
            ->test(MonitoringIndex::class, ['itemId' => $this->item->id, 'year' => 2026, 'month' => 11])
            ->call('showDetail')
            ->set('search', 'Jhoni')
            ->assertSee('Jhoni')
            ->assertDontSee('Rina')
            ->assertSee('0/1')
            ->set('search', '')
            ->set('teamId', $this->employee->team_id)
            ->assertSee('Jhoni')
            ->assertDontSee('Rina');
    }

    public function test_item_angka_tidak_menampilkan_kolom_nilai_atau_entri(): void
    {
        $item = MonitoringItem::create([
            'name' => 'JP Tahunan', 'slug' => 'jp-tahunan',
            'type' => MonitoringItem::TYPE_NUMERIC, 'period_type' => MonitoringItem::PERIOD_YEARLY,
            'target_value' => 20, 'unit_label' => 'JP', 'is_active' => true,
        ]);
        MonitoringEntry::create([
            'monitoring_item_id' => $item->id,
            'employee_id' => $this->employee->id,
            'period_year' => 2026,
            'period_month' => null,
            'title' => 'Workshop Manual JP',
            'value' => 8,
            'source' => 'manual',
        ]);

        Livewire::actingAs($this->manager)
            ->test(MonitoringIndex::class, ['itemId' => $item->id, 'year' => 2026])
            ->call('showDetail')
            ->assertSee('Jhoni')
            ->assertSee('8 / 20 JP')
            ->assertSee('Tambah entri')
            ->assertDontSee('Nilai / Entri')
            ->assertDontSee('Belum ada entri.')
            ->assertDontSee('Workshop Manual JP');
    }

    public function test_item_dokumen_tetap_menampilkan_kolom_bukti_dokumen(): void
    {
        $folder = ModuleFolder::create(['module_key' => 'kinerja', 'name' => 'SKP']);
        $this->item->update(['source_folder_id' => $folder->id]);
        ModuleDocument::create([
            'module_folder_id' => $folder->id,
            'title' => 'SKP November Jhoni',
            'employee_id' => $this->employee->id,
            'period_year' => 2026,
            'period_month' => 11,
            'external_url' => 'https://contoh.test/skp-jhoni.pdf',
        ]);

        Livewire::actingAs($this->manager)
            ->test(MonitoringIndex::class, ['itemId' => $this->item->id, 'year' => 2026, 'month' => 11])
            ->call('showDetail')
            ->assertSee('Bukti Dokumen')
            ->assertSee('SKP November Jhoni')
            ->assertSee('https://contoh.test/skp-jhoni.pdf', false)
            ->assertDontSee('Nilai / Entri');
    }

    public function test_halaman_detail_memilih_item_dari_query_lihat_semua(): void
    {
        $item = MonitoringItem::create([
            'name' => 'JP Tahunan', 'slug' => 'jp-tahunan',
            'type' => MonitoringItem::TYPE_NUMERIC, 'period_type' => MonitoringItem::PERIOD_YEARLY,
            'target_value' => 20, 'unit_label' => 'JP', 'is_active' => true,
        ]);

        $this->actingAs($this->manager)
            ->get(route('monitoring.index', ['item' => $item->slug]))
            ->assertOk()
            ->assertSeeHtml('<h2 class="text-sm font-semibold text-ink-900">JP Tahunan</h2>')
            ->assertSee('Target 20 JP')
            ->assertDontSee('Bukti Dokumen');
    }
}
