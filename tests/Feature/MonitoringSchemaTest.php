<?php

namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Monitoring\Models\MonitoringEntry;
use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Monitoring\Models\MonitoringOverride;
use App\Domain\Monitoring\Models\MonitoringSubmission;
use App\Domain\Shared\Models\ModuleDocument;
use App\Domain\Shared\Models\ModuleFolder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MonitoringSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_skema_dan_relasi_monitoring_tersedia(): void
    {
        $folder = ModuleFolder::create(['module_key' => 'kinerja', 'name' => 'SKP Bulanan dan Tahunan, PPK per Tahun']);
        $subfolder = ModuleFolder::create(['module_key' => 'kinerja', 'name' => '2026', 'parent_id' => $folder->id]);

        $employee = Employee::create([
            'nip' => '199001012020011001',
            'name' => 'Jhoni',
            'employment_status' => 'PNS',
            'is_active' => true,
        ]);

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

        $submission = MonitoringSubmission::create([
            'monitoring_item_id' => $item->id,
            'employee_id' => $employee->id,
            'period_year' => 2026,
            'period_month' => 11,
            'title' => 'Workshop Statistik',
            'value' => 8,
            'status' => MonitoringSubmission::STATUS_PENDING,
        ]);

        $entry = MonitoringEntry::create([
            'monitoring_item_id' => $item->id,
            'employee_id' => $employee->id,
            'period_year' => 2026,
            'period_month' => 11,
            'title' => 'Workshop Statistik',
            'value' => 8,
            'source' => 'submission',
            'monitoring_submission_id' => $submission->id,
        ]);

        $override = MonitoringOverride::create([
            'monitoring_item_id' => $item->id,
            'employee_id' => $employee->id,
            'period_year' => 2026,
            'period_month' => 11,
            'status' => 'done',
        ]);

        $document = ModuleDocument::create([
            'module_folder_id' => $subfolder->id,
            'title' => 'SKP November',
            'employee_id' => $employee->id,
            'period_year' => 2026,
            'period_month' => 11,
        ]);

        $this->assertTrue($item->isDocument());
        $this->assertFalse($item->isNumeric());
        $this->assertSame([$folder->id, $subfolder->id], $item->folderIds());
        $this->assertSame($employee->id, $entry->employee->id);
        $this->assertSame($employee->id, $submission->employee->id);
        $this->assertSame($employee->id, $override->employee->id);
        $this->assertSame($employee->id, $document->employee->id);
        $this->assertSame('November 2026', $item->periodLabel(2026, 11));
    }

    public function test_tabel_monitoring_entries_memiliki_module_document_id(): void
    {
        $this->assertTrue(Schema::hasColumn('monitoring_entries', 'module_document_id'));
    }

    public function test_relasi_dan_unique_module_document_id_terpasang(): void
    {
        $indexes = collect(Schema::getIndexes('monitoring_entries'));
        $this->assertTrue($indexes->contains(
            fn ($index) => $index['name'] === 'monitoring_entries_document_item_unique' && $index['unique']
        ));

        $foreignKeys = collect(Schema::getForeignKeys('monitoring_entries'));
        $this->assertTrue($foreignKeys->contains(
            fn ($key) => $key['columns'] === ['module_document_id'] && $key['foreign_table'] === 'module_documents'
        ));
    }

    public function test_migrasi_module_document_id_dapat_di_rollback(): void
    {
        $migration = require database_path('migrations/2026_12_16_000001_add_module_document_id_to_monitoring_entries_table.php');

        $migration->down();
        $this->assertFalse(Schema::hasColumn('monitoring_entries', 'module_document_id'));

        $migration->up();
        $this->assertTrue(Schema::hasColumn('monitoring_entries', 'module_document_id'));
    }
}
