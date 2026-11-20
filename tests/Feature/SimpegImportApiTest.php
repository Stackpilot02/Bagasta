<?php

namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\SimpegImport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SimpegImportApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_request_tanpa_token_integrasi_ditolak(): void
    {
        config(['services.simpeg.token' => 'token-uji-yang-tidak-nyata']);

        $this->postJson('/api/integrations/simpeg/imports', [
            'batch_id' => 'c15e2b94-16a0-4ee1-98a7-7c8b8d098b1d',
            'records' => [],
        ])->assertUnauthorized();

        $this->assertDatabaseCount('simpeg_imports', 0);
    }

    public function test_token_valid_dapat_mengimpor_record_tanpa_login_web(): void
    {
        config(['services.simpeg.token' => 'token-uji-yang-tidak-nyata']);
        $employee = Employee::create([
            'nip' => '199001012020011001',
            'name' => 'Nama Lama',
            'employment_status' => 'PNS',
            'is_active' => true,
        ]);

        $this->withToken('token-uji-yang-tidak-nyata')
            ->postJson('/api/integrations/simpeg/imports', [
                'batch_id' => 'c15e2b94-16a0-4ee1-98a7-7c8b8d098b1d',
                'records' => [[
                    'nip' => $employee->nip,
                    'name' => 'Nama Baru',
                    'employment_status' => 'PNS',
                    'rank_start_date' => '2024-04-01',
                ]],
            ])
            ->assertOk()
            ->assertJsonPath('batch_id', 'c15e2b94-16a0-4ee1-98a7-7c8b8d098b1d')
            ->assertJsonPath('status', 'completed')
            ->assertJsonPath('total', 1)
            ->assertJsonPath('updated', 1)
            ->assertJsonPath('issues', 0)
            ->assertJsonMissingPath('token');

        $this->assertSame('Nama Baru', $employee->fresh()->name);
        $this->assertSame(1, SimpegImport::query()->count());
    }

    public function test_token_tidak_valid_ditolak_tanpa_mengungkap_token_yang_diharapkan(): void
    {
        config(['services.simpeg.token' => 'token-uji-yang-tidak-nyata']);

        $this->withToken('token-salah')
            ->postJson('/api/integrations/simpeg/imports', [
                'batch_id' => 'c15e2b94-16a0-4ee1-98a7-7c8b8d098b1d',
                'records' => [],
            ])
            ->assertUnauthorized()
            ->assertJsonMissing(['message' => 'token-uji-yang-tidak-nyata']);
    }

    public function test_integrasi_tanpa_kredensial_runtime_gagal_tertutup(): void
    {
        config(['services.simpeg.token' => null]);

        $this->postJson('/api/integrations/simpeg/imports', [
            'batch_id' => 'c15e2b94-16a0-4ee1-98a7-7c8b8d098b1d',
            'records' => [],
        ])
            ->assertServiceUnavailable()
            ->assertJsonMissing(['token']);
    }

    public function test_api_menolak_field_di_luar_allowlist(): void
    {
        config(['services.simpeg.token' => 'token-uji-yang-tidak-nyata']);

        $this->withToken('token-uji-yang-tidak-nyata')
            ->postJson('/api/integrations/simpeg/imports', [
                'batch_id' => 'c15e2b94-16a0-4ee1-98a7-7c8b8d098b1d',
                'records' => [[
                    'nip' => '199001012020011001',
                    'name' => 'Nama Pegawai',
                    'rekening_bank' => '123456789',
                ]],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('records.0');

        $this->assertDatabaseCount('simpeg_imports', 0);
    }

    public function test_api_menolak_snapshot_kosong_dan_batch_id_bukan_uuid(): void
    {
        config(['services.simpeg.token' => 'token-uji-yang-tidak-nyata']);

        $this->withToken('token-uji-yang-tidak-nyata')
            ->postJson('/api/integrations/simpeg/imports', [
                'batch_id' => 'bukan-uuid',
                'records' => [],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['batch_id', 'records']);
    }
}
