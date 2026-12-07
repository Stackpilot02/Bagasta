<?php

namespace Tests\Feature;

use App\Domain\Employee\Models\SimpegImport;
use App\Domain\Employee\Models\SimpegImportIssue;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SimpegImportPersistenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_menyimpan_ringkasan_sumber_dan_status(): void
    {
        $import = SimpegImport::create([
            'batch_id' => '72a6b267-17b9-4d57-9af1-901834467bb1',
            'source' => 'playwright',
            'status' => 'completed_with_issues',
            'total_records' => 3,
            'updated_records' => 2,
            'issue_records' => 1,
            'started_at' => now(),
            'completed_at' => now(),
        ]);

        $this->assertDatabaseHas('simpeg_imports', [
            'id' => $import->id,
            'batch_id' => '72a6b267-17b9-4d57-9af1-901834467bb1',
            'source' => 'playwright',
            'status' => 'completed_with_issues',
            'total_records' => 3,
            'updated_records' => 2,
            'issue_records' => 1,
        ]);
    }

    public function test_batch_id_harus_unik(): void
    {
        SimpegImport::create([
            'batch_id' => '72a6b267-17b9-4d57-9af1-901834467bb1',
            'source' => 'playwright',
            'status' => 'completed',
            'total_records' => 0,
            'updated_records' => 0,
            'issue_records' => 0,
            'started_at' => now(),
        ]);

        $this->expectException(QueryException::class);

        SimpegImport::create([
            'batch_id' => '72a6b267-17b9-4d57-9af1-901834467bb1',
            'source' => 'playwright',
            'status' => 'completed',
            'total_records' => 0,
            'updated_records' => 0,
            'issue_records' => 0,
            'started_at' => now(),
        ]);
    }

    public function test_issue_terhubung_ke_import_dan_hanya_menyimpan_rincian_minimal(): void
    {
        $import = SimpegImport::create([
            'batch_id' => '72a6b267-17b9-4d57-9af1-901834467bb1',
            'source' => 'playwright',
            'status' => 'completed_with_issues',
            'total_records' => 1,
            'updated_records' => 0,
            'issue_records' => 1,
            'started_at' => now(),
            'completed_at' => now(),
        ]);

        $issue = SimpegImportIssue::create([
            'simpeg_import_id' => $import->id,
            'nip' => '199001012020011001',
            'field' => 'team',
            'reason' => 'Nilai unit tidak cocok dengan master BAGASTA.',
            'received_value' => 'Tim Statistik Sosial',
        ]);

        $this->assertTrue($issue->import->is($import));
        $this->assertDatabaseHas('simpeg_import_issues', [
            'id' => $issue->id,
            'simpeg_import_id' => $import->id,
            'nip' => '199001012020011001',
            'field' => 'team',
            'received_value' => 'Tim Statistik Sosial',
        ]);
        $this->assertSame(1, $import->issues()->count());
    }
}
