<?php

namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Monitoring\Models\MonitoringEntry;
use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Monitoring\Models\MonitoringSubmission;
use App\Domain\Monitoring\Services\MonitoringDashboardService;
use App\Domain\Shared\Models\ModuleDocument;
use App\Domain\Shared\Models\ModuleFolder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonitoringDashboardServiceTest extends TestCase
{
    use RefreshDatabase;

    private function employee(string $name, string $nip): Employee
    {
        return Employee::create([
            'nip' => $nip,
            'name' => $name,
            'employment_status' => 'PNS',
            'is_active' => true,
        ]);
    }

    public function test_data_item_numerik_menghitung_kpi_ranking_dan_usulan_pending(): void
    {
        $item = MonitoringItem::create([
            'name' => 'JP Tahunan',
            'slug' => 'jp-tahunan',
            'type' => MonitoringItem::TYPE_NUMERIC,
            'period_type' => MonitoringItem::PERIOD_YEARLY,
            'target_value' => 20,
            'unit_label' => 'JP',
            'is_active' => true,
        ]);

        $andi = $this->employee('Andi', '199001012020011001');
        $budi = $this->employee('Budi', '199001012020011002');
        $citra = $this->employee('Citra', '199001012020011003');

        foreach ([[$andi, 52], [$budi, 8], [$citra, 8]] as [$employee, $value]) {
            MonitoringEntry::create([
                'monitoring_item_id' => $item->id,
                'employee_id' => $employee->id,
                'period_year' => 2026,
                'period_month' => null,
                'title' => 'Kegiatan '.$employee->name,
                'value' => $value,
                'source' => 'manual',
            ]);
        }

        MonitoringSubmission::create([
            'monitoring_item_id' => $item->id,
            'employee_id' => $budi->id,
            'period_year' => 2026,
            'period_month' => null,
            'title' => 'Usulan Pending',
            'value' => 4,
            'status' => MonitoringSubmission::STATUS_PENDING,
        ]);

        // Usulan periode lain tidak boleh ikut terhitung.
        MonitoringSubmission::create([
            'monitoring_item_id' => $item->id,
            'employee_id' => $andi->id,
            'period_year' => 2025,
            'period_month' => null,
            'title' => 'Usulan Tahun Lalu',
            'value' => 99,
            'status' => MonitoringSubmission::STATUS_PENDING,
        ]);

        $data = app(MonitoringDashboardService::class)->data($item, 2026, null);

        $this->assertSame(['total' => 3, 'done' => 1, 'percentage' => 33.3], $data['summary']);
        $this->assertSame(2, $data['remaining']);
        $this->assertSame(68.0, $data['total_value']);
        $this->assertSame(22.67, $data['average_value']);
        $this->assertSame(1, $data['pending_count']);
        $this->assertSame(4.0, $data['pending_value']);
        $this->assertSame(['Andi', 'Budi', 'Citra'], $data['top']->pluck('employee.name')->all());
        $this->assertSame(['Budi', 'Citra', 'Andi'], $data['bottom']->pluck('employee.name')->all());
    }

    public function test_data_item_dokumen_menghitung_jumlah_dokumen_tanpa_pending(): void
    {
        $folder = ModuleFolder::create(['module_key' => 'kinerja', 'name' => 'SKP']);
        $item = MonitoringItem::create([
            'name' => 'SKP Bulanan',
            'slug' => 'skp-bulanan',
            'type' => MonitoringItem::TYPE_DOCUMENT,
            'period_type' => MonitoringItem::PERIOD_MONTHLY,
            'target_value' => 1,
            'source_module_key' => 'kinerja',
            'source_folder_id' => $folder->id,
            'is_active' => true,
        ]);

        $dewi = $this->employee('Dewi', '199001012020011009');
        $eka = $this->employee('Eka', '199001012020011010');

        ModuleDocument::create([
            'module_folder_id' => $folder->id,
            'title' => 'SKP Januari',
            'employee_id' => $dewi->id,
            'period_year' => 2026,
            'period_month' => 1,
        ]);

        $data = app(MonitoringDashboardService::class)->data($item, 2026, 1);

        $this->assertSame(['total' => 2, 'done' => 1, 'percentage' => 50.0], $data['summary']);
        $this->assertSame(1, $data['remaining']);
        $this->assertSame(1.0, $data['total_value']);
        $this->assertSame(0.5, $data['average_value']);
        $this->assertSame(0, $data['pending_count']);
        $this->assertSame(0.0, $data['pending_value']);
        $this->assertSame(['Dewi', 'Eka'], $data['top']->pluck('employee.name')->all());
        $this->assertSame(['Eka', 'Dewi'], $data['bottom']->pluck('employee.name')->all());
    }
}
