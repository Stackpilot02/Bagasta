<?php

namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\SimpegImport;
use App\Domain\Employee\Models\SimpegImportIssue;
use App\Livewire\Portal\Employee\EmployeeDirectory;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SimpegImportReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $pegawai;

    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);

        $this->admin = User::factory()->create(['username' => 'admin_kepegawaian']);
        $this->admin->assignRole('Admin Kepegawaian');

        $this->pegawai = User::factory()->create(['username' => 'pegawai_biasa']);
        $this->pegawai->assignRole('Pegawai');

        $this->employee = Employee::create([
            'nip' => '199001012020011001',
            'name' => 'Budi Santoso',
            'employment_status' => 'PNS',
            'rank_start_date' => '2024-04-01',
            'next_salary_review_date' => '2026-04-01',
            'retirement_date' => '2045-01-01',
            'is_active' => true,
        ]);
    }

    public function test_direktori_menampilkan_tanggal_penting_kepegawaian(): void
    {
        Livewire::actingAs($this->pegawai)
            ->test(EmployeeDirectory::class)
            ->assertSee('TMT Pangkat')
            ->assertSee('KGB Berikutnya')
            ->assertSee('Perkiraan Pensiun')
            ->assertSee('01/04/2024')
            ->assertSee('01/04/2026')
            ->assertSee('01/01/2045');
    }

    public function test_admin_kepegawaian_dapat_melihat_hasil_dan_issue_impor(): void
    {
        $import = SimpegImport::create([
            'batch_id' => 'c15e2b94-16a0-4ee1-98a7-7c8b8d098b1d',
            'source' => 'playwright',
            'status' => 'completed_with_issues',
            'total_records' => 1,
            'updated_records' => 0,
            'issue_records' => 1,
            'started_at' => now(),
            'completed_at' => now(),
        ]);

        SimpegImportIssue::create([
            'simpeg_import_id' => $import->id,
            'nip' => $this->employee->nip,
            'field' => 'team',
            'reason' => 'Nilai tidak ditemukan secara unik pada master BAGASTA.',
            'received_value' => 'Tim Uji',
        ]);

        Livewire::actingAs($this->admin)
            ->test(EmployeeDirectory::class)
            ->assertSee('Riwayat Sinkronisasi SIMPEG')
            ->assertSee('Selesai, perlu pemeriksaan')
            ->assertSee('c15e2b94-16a0-4ee1-98a7-7c8b8d098b1d')
            ->call('viewImportIssues', $import->id)
            ->assertSee('Nilai tidak ditemukan secara unik pada master BAGASTA.')
            ->assertSee('Tim Uji');
    }

    public function test_pegawai_tidak_melihat_atau_dapat_membuka_issue_impor(): void
    {
        $import = SimpegImport::create([
            'batch_id' => 'c15e2b94-16a0-4ee1-98a7-7c8b8d098b1d',
            'source' => 'playwright',
            'status' => 'completed_with_issues',
            'total_records' => 1,
            'updated_records' => 0,
            'issue_records' => 1,
            'started_at' => now(),
            'completed_at' => now(),
        ]);

        SimpegImportIssue::create([
            'simpeg_import_id' => $import->id,
            'nip' => $this->employee->nip,
            'field' => 'team',
            'reason' => 'Alasan yang hanya boleh dilihat admin.',
            'received_value' => 'Unit Internal',
        ]);

        Livewire::actingAs($this->pegawai)
            ->test(EmployeeDirectory::class)
            ->assertDontSee('Riwayat Sinkronisasi SIMPEG')
            ->assertDontSee('Unit Internal')
            ->call('viewImportIssues', $import->id)
            ->assertForbidden();
    }
}
