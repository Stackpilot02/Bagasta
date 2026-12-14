<?php

namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\Team;
use App\Domain\Monitoring\Models\MonitoringEntry;
use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Monitoring\Models\MonitoringOverride;
use App\Domain\Monitoring\Models\MonitoringSubmission;
use App\Domain\Monitoring\Services\MonitoringProgressService;
use App\Domain\Shared\Models\ModuleDocument;
use App\Domain\Shared\Models\ModuleFolder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonitoringProgressServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_dokumen_mengikuti_tag_folder_termasuk_subfolder_dan_override(): void
    {
        $folder = ModuleFolder::create(['module_key' => 'kinerja', 'name' => 'SKP']);
        $child = ModuleFolder::create(['module_key' => 'kinerja', 'name' => '2026', 'parent_id' => $folder->id]);
        $employee = Employee::create(['nip' => '199001012020011001', 'name' => 'Jhoni', 'employment_status' => 'PNS', 'is_active' => true]);

        $item = MonitoringItem::create([
            'name' => 'SKP Bulanan', 'slug' => 'skp-bulanan',
            'type' => MonitoringItem::TYPE_DOCUMENT, 'period_type' => MonitoringItem::PERIOD_MONTHLY,
            'target_value' => 1, 'source_module_key' => 'kinerja', 'source_folder_id' => $folder->id, 'is_active' => true,
        ]);

        $service = app(MonitoringProgressService::class);

        $this->assertFalse($service->statusFor($item, $employee->id, 2026, 11)['done']);

        $document = ModuleDocument::create([
            'module_folder_id' => $child->id, 'title' => 'SKP November',
            'employee_id' => $employee->id, 'period_year' => 2026, 'period_month' => 11,
        ]);

        $this->assertTrue($service->statusFor($item, $employee->id, 2026, 11)['done']);
        $this->assertSame(1, $service->statusFor($item, $employee->id, 2026, 11)['documents']);

        MonitoringOverride::create([
            'monitoring_item_id' => $item->id, 'employee_id' => $employee->id,
            'period_year' => 2026, 'period_month' => 11, 'status' => 'pending',
        ]);

        $this->assertFalse($service->statusFor($item, $employee->id, 2026, 11)['done']);

        $document->delete();
        MonitoringOverride::query()->update(['status' => 'done']);

        $this->assertTrue($service->statusFor($item, $employee->id, 2026, 11)['done']);
        $this->assertSame(0, $service->statusFor($item, $employee->id, 2026, 11)['documents']);
    }

    public function test_item_angka_menjumlahkan_entri_dan_mengabaikan_usulan_pending(): void
    {
        $employee = Employee::create(['nip' => '199001012020011002', 'name' => 'Rina', 'employment_status' => 'PNS', 'is_active' => true]);
        $item = MonitoringItem::create([
            'name' => 'JP Tahunan', 'slug' => 'jp-tahunan',
            'type' => MonitoringItem::TYPE_NUMERIC, 'period_type' => MonitoringItem::PERIOD_YEARLY,
            'target_value' => 20, 'unit_label' => 'JP', 'is_active' => true,
        ]);

        MonitoringEntry::create(['monitoring_item_id' => $item->id, 'employee_id' => $employee->id, 'period_year' => 2026, 'title' => 'Workshop', 'value' => 8]);
        MonitoringSubmission::create(['monitoring_item_id' => $item->id, 'employee_id' => $employee->id, 'period_year' => 2026, 'title' => 'Seminar', 'value' => 5]);

        $service = app(MonitoringProgressService::class);
        $status = $service->statusFor($item, $employee->id, 2026, null);

        $this->assertSame(8.0, $status['value']);
        $this->assertSame(5.0, $status['pending_value']);
        $this->assertFalse($status['done']);

        MonitoringEntry::create(['monitoring_item_id' => $item->id, 'employee_id' => $employee->id, 'period_year' => 2026, 'title' => 'Pelatihan', 'value' => 12]);

        $this->assertTrue($service->statusFor($item, $employee->id, 2026, null)['done']);
    }

    public function test_ringkasan_hanya_menghitung_pegawai_aktif_dan_filter_tim(): void
    {
        $teamA = Team::create(['code' => 'A', 'name' => 'Tim A', 'is_active' => true]);
        $employeeA = Employee::create(['nip' => '199001012020011003', 'name' => 'Ahmad', 'employment_status' => 'PNS', 'is_active' => true, 'team_id' => $teamA->id]);
        Employee::create(['nip' => '199001012020011005', 'name' => 'Tanpa Tim', 'employment_status' => 'PNS', 'is_active' => true]);
        Employee::create(['nip' => '199001012020011004', 'name' => 'Nonaktif', 'employment_status' => 'PNS', 'is_active' => false]);
        Employee::create(['nip' => '000000000000000000', 'name' => 'Akun Sistem', 'employment_status' => 'PNS', 'is_active' => true]);

        $item = MonitoringItem::create([
            'name' => 'Absensi', 'slug' => 'absensi',
            'type' => MonitoringItem::TYPE_DOCUMENT, 'period_type' => MonitoringItem::PERIOD_MONTHLY,
            'target_value' => 1, 'source_module_key' => 'kepegawaian', 'is_active' => true,
        ]);

        $service = app(MonitoringProgressService::class);

        $this->assertSame(2, $service->summary($item, 2026, 11)['total']);
        $this->assertSame(0, $service->summary($item, 2026, 11)['done']);
        $this->assertSame(1, $service->summary($item, 2026, 11, $teamA->id)['total']);
        $this->assertSame(0, $service->summary($item, 2026, 11, $teamA->id + 999)['total']);
        $this->assertSame(2, $service->rows($item, 2026, 11)->count());
        $this->assertSame($employeeA->id, $service->rows($item, 2026, 11)->first()['employee']->id);
    }

    public function test_periode_tidak_tercampur_dan_folder_hilang_tidak_error(): void
    {
        $folder = ModuleFolder::create(['module_key' => 'kinerja', 'name' => 'SKP']);
        $other = ModuleFolder::create(['module_key' => 'kinerja', 'name' => 'Lain']);
        $employee = Employee::create(['nip' => '199001012020011006', 'name' => 'Sari', 'employment_status' => 'PNS', 'is_active' => true]);

        $item = MonitoringItem::create([
            'name' => 'SKP Bulanan', 'slug' => 'skp-bulanan',
            'type' => MonitoringItem::TYPE_DOCUMENT, 'period_type' => MonitoringItem::PERIOD_MONTHLY,
            'target_value' => 1, 'source_module_key' => 'kinerja', 'source_folder_id' => $folder->id, 'is_active' => true,
        ]);

        $service = app(MonitoringProgressService::class);

        // Dokumen Desember 2025 tidak boleh dihitung untuk Januari 2026
        ModuleDocument::create([
            'module_folder_id' => $folder->id, 'title' => 'SKP Desember',
            'employee_id' => $employee->id, 'period_year' => 2025, 'period_month' => 12,
        ]);
        $this->assertFalse($service->statusFor($item, $employee->id, 2026, 1)['done']);

        // Dokumen di folder lain tidak dihitung
        $outside = ModuleDocument::create([
            'module_folder_id' => $other->id, 'title' => 'SKP Januari',
            'employee_id' => $employee->id, 'period_year' => 2026, 'period_month' => 1,
        ]);
        $this->assertFalse($service->statusFor($item, $employee->id, 2026, 1)['done']);

        // Dipindah ke folder sumber → dihitung; dipindah keluar → kembali Belum
        $outside->update(['module_folder_id' => $folder->id]);
        $this->assertTrue($service->statusFor($item, $employee->id, 2026, 1)['done']);
        $outside->update(['module_folder_id' => $other->id]);
        $this->assertFalse($service->statusFor($item, $employee->id, 2026, 1)['done']);

        // Folder sumber dihapus (kolom menjadi null) tidak boleh error
        $item->update(['source_folder_id' => null]);
        $this->assertFalse($service->statusFor($item, $employee->id, 2026, 1)['done']);
        $this->assertSame(0, $service->summary($item, 2026, 1)['done']);
    }
}
