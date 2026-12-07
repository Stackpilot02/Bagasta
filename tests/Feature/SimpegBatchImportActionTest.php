<?php

namespace Tests\Feature;

use App\Domain\Employee\Actions\ImportSimpegBatchAction;
use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\Grade;
use App\Domain\Employee\Models\Position;
use App\Domain\Employee\Models\Rank;
use App\Domain\Employee\Models\SimpegImport;
use App\Domain\Employee\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SimpegBatchImportActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_memperbarui_field_allowlist_pegawai_berdasarkan_nip(): void
    {
        $employee = $this->buatPegawai();
        $team = Team::create(['code' => 'TIM-01', 'name' => 'Tim Data']);
        $position = Position::create(['code' => 'JAB-01', 'name' => 'Statistisi Ahli']);
        $rank = Rank::create(['code' => 'III', 'name' => 'Penata']);
        $grade = Grade::create(['code' => 'III/a', 'name' => 'Penata Muda']);

        $import = app(ImportSimpegBatchAction::class)->handle(
            'c15e2b94-16a0-4ee1-98a7-7c8b8d098b1d',
            [[
                'nip' => $employee->nip,
                'name' => 'Budi Santoso',
                'employment_status' => 'PNS',
                'team' => 'TIM-01',
                'position' => 'JAB-01',
                'rank' => 'III',
                'grade' => 'III/a',
                'rank_start_date' => '2024-04-01',
                'next_salary_review_date' => '2026-04-01',
                'retirement_date' => '2045-01-01',
            ]],
        );

        $employee->refresh();

        $this->assertSame('Budi Santoso', $employee->name);
        $this->assertSame('PNS', $employee->employment_status);
        $this->assertSame($team->id, $employee->team_id);
        $this->assertSame($position->id, $employee->position_id);
        $this->assertSame($rank->id, $employee->rank_id);
        $this->assertSame($grade->id, $employee->grade_id);
        $this->assertSame('2024-04-01', $employee->rank_start_date->toDateString());
        $this->assertSame('2026-04-01', $employee->next_salary_review_date->toDateString());
        $this->assertSame('2045-01-01', $employee->retirement_date->toDateString());
        $this->assertTrue($employee->is_active);
        $this->assertSame(1, $import->updated_records);
        $this->assertSame(0, $import->issue_records);
    }

    public function test_record_dengan_nip_tidak_dikenal_ditahan_sebagai_issue(): void
    {
        $import = app(ImportSimpegBatchAction::class)->handle(
            'c15e2b94-16a0-4ee1-98a7-7c8b8d098b1d',
            [[
                'nip' => '199999999999999999',
                'name' => 'Tidak Dibuat',
                'employment_status' => 'PNS',
            ]],
        );

        $this->assertDatabaseMissing('employees', ['nip' => '199999999999999999']);
        $this->assertSame(0, $import->updated_records);
        $this->assertSame(1, $import->issue_records);
        $this->assertDatabaseHas('simpeg_import_issues', [
            'simpeg_import_id' => $import->id,
            'nip' => '199999999999999999',
            'field' => 'nip',
        ]);
    }

    public function test_record_invalid_tidak_mengubah_field_pegawai_lainnya(): void
    {
        $employee = $this->buatPegawai();

        $import = app(ImportSimpegBatchAction::class)->handle(
            'c15e2b94-16a0-4ee1-98a7-7c8b8d098b1d',
            [[
                'nip' => $employee->nip,
                'name' => 'Nama Tidak Boleh Tersimpan',
                'rank_start_date' => 'tanggal-tidak-valid',
            ]],
        );

        $this->assertSame('Nama Lama', $employee->fresh()->name);
        $this->assertSame(0, $import->updated_records);
        $this->assertSame(1, $import->issue_records);
        $this->assertDatabaseHas('simpeg_import_issues', [
            'simpeg_import_id' => $import->id,
            'nip' => $employee->nip,
            'field' => 'rank_start_date',
        ]);
    }

    public function test_field_yang_tidak_dikirim_tidak_menghapus_data_yang_tersimpan(): void
    {
        $employee = $this->buatPegawai([
            'name' => 'Nama Tetap',
            'next_salary_review_date' => '2026-04-01',
        ]);

        app(ImportSimpegBatchAction::class)->handle(
            'c15e2b94-16a0-4ee1-98a7-7c8b8d098b1d',
            [['nip' => $employee->nip, 'employment_status' => 'PNS']],
        );

        $employee->refresh();

        $this->assertSame('Nama Tetap', $employee->name);
        $this->assertSame('2026-04-01', $employee->next_salary_review_date->toDateString());
    }

    public function test_retry_batch_yang_sama_tidak_menerapkan_payload_kedua(): void
    {
        $employee = $this->buatPegawai();
        $action = app(ImportSimpegBatchAction::class);
        $batchId = 'c15e2b94-16a0-4ee1-98a7-7c8b8d098b1d';

        $first = $action->handle($batchId, [[
            'nip' => $employee->nip,
            'name' => 'Nama Pertama',
        ]]);
        $retry = $action->handle($batchId, [[
            'nip' => $employee->nip,
            'name' => 'Nama Kedua',
        ]]);

        $this->assertTrue($first->is($retry));
        $this->assertSame('Nama Pertama', $employee->fresh()->name);
        $this->assertSame(1, SimpegImport::query()->count());
    }

    private function buatPegawai(array $attributes = []): Employee
    {
        return Employee::create(array_merge([
            'nip' => '199001012020011001',
            'name' => 'Nama Lama',
            'employment_status' => 'PNS',
            'is_active' => true,
        ], $attributes));
    }
}
