<?php

namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Performance\Models\PerformanceIndicator;
use App\Domain\Performance\Models\PerformanceOutput;
use App\Domain\Performance\Models\PerformancePeriod;
use App\Domain\Performance\Models\PerformancePeriodOutput;
use App\Domain\Performance\Models\StrategicTarget;
use App\Domain\Performance\Services\PerformanceAccessService;
use App\Models\User;
use App\Policies\PerformancePeriodOutputPolicy;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PerformanceAccessServiceTest extends TestCase
{
    use RefreshDatabase;

    protected User $pimpinan;

    protected User $ketua;

    protected User $ketuaLain;

    protected User $pic;

    protected User $pegawai;

    protected PerformancePeriodOutput $periodOutput;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);

        $ketuaEmployee = $this->pegawai('199001012020011001', 'Ketua Tim Satu');
        $ketuaLainEmployee = $this->pegawai('199001012020011002', 'Ketua Tim Dua');
        $picEmployee = $this->pegawai('199501012021011001', 'PIC RO');
        $biasaEmployee = $this->pegawai('199501012021011002', 'Pegawai Biasa');

        $this->pimpinan = $this->pengguna('pimpinan', 'Pimpinan', null);
        $this->ketua = $this->pengguna('ketua_satu', 'Ketua Tim', $ketuaEmployee);
        $this->ketuaLain = $this->pengguna('ketua_dua', 'Ketua Tim', $ketuaLainEmployee);
        $this->pic = $this->pengguna('pic_ro', 'Pegawai', $picEmployee);
        $this->pegawai = $this->pengguna('pegawai_biasa', 'Pegawai', $biasaEmployee);

        $target = StrategicTarget::create([
            'year' => 2026,
            'code' => '01',
            'name' => 'Sasaran Strategis',
            'is_active' => true,
        ]);
        $indicator = PerformanceIndicator::create([
            'strategic_target_id' => $target->id,
            'year' => 2026,
            'code' => 'IKU-01',
            'name' => 'Indikator Kinerja',
            'is_active' => true,
        ]);
        $output = PerformanceOutput::create([
            'performance_indicator_id' => $indicator->id,
            'code' => 'RO-01',
            'name' => 'Rincian Output',
            'is_active' => true,
        ]);
        $period = PerformancePeriod::create([
            'year' => 2026,
            'quarter' => 1,
            'team_leader_id' => $ketuaEmployee->id,
        ]);
        $this->periodOutput = PerformancePeriodOutput::create([
            'performance_period_id' => $period->id,
            'performance_output_id' => $output->id,
            'pic_id' => $picEmployee->id,
        ]);
    }

    private function pegawai(string $nip, string $name): Employee
    {
        return Employee::create([
            'nip' => $nip,
            'name' => $name,
            'employment_status' => 'PNS',
            'is_active' => true,
        ]);
    }

    private function pengguna(string $username, string $role, ?Employee $employee): User
    {
        $user = User::factory()->create([
            'username' => $username,
            'employee_id' => $employee?->id,
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_akses_lihat_ro_mengikuti_peran_dan_periode(): void
    {
        $service = app(PerformanceAccessService::class);

        $this->assertTrue($service->canView($this->pimpinan, $this->periodOutput));
        $this->assertTrue($service->canView($this->ketua, $this->periodOutput));
        $this->assertTrue($service->canView($this->pic, $this->periodOutput));
        $this->assertFalse($service->canView($this->ketuaLain, $this->periodOutput));
        $this->assertFalse($service->canView($this->pegawai, $this->periodOutput));
    }

    public function test_hak_kelola_isian_berdasarkan_izin_dan_pic(): void
    {
        $service = app(PerformanceAccessService::class);

        $this->assertTrue($service->canManageEntries($this->ketua));
        $this->assertTrue($service->canManageEntries($this->ketua, null));
        $this->assertTrue($service->canManageEntries($this->pic, $this->periodOutput));
        $this->assertFalse($service->canManageEntries($this->pic));
        $this->assertFalse($service->canManageEntries($this->pegawai, $this->periodOutput));
        // Ketua Tim lain tetap boleh mengelola karena memiliki izin global kinerja.manage_entries.
        $this->assertTrue($service->canManageEntries($this->ketuaLain, $this->periodOutput));
    }

    public function test_hak_ekspor_mengikuti_izin_kinerja(): void
    {
        $service = app(PerformanceAccessService::class);

        $this->assertTrue($service->canExport($this->ketua));
        $this->assertTrue($service->canExport($this->pimpinan));
        $this->assertFalse($service->canExport($this->pegawai));
    }

    public function test_effective_team_leader_id_mengikuti_peran_view_all(): void
    {
        $service = app(PerformanceAccessService::class);

        $this->assertSame(99, $service->effectiveTeamLeaderId($this->pimpinan, 99));
        $this->assertNull($service->effectiveTeamLeaderId($this->pimpinan, null));
        $this->assertSame($this->ketua->employee_id, $service->effectiveTeamLeaderId($this->ketua, 99));
        $this->assertSame($this->pegawai->employee_id, $service->effectiveTeamLeaderId($this->pegawai, null));
    }

    public function test_gate_mendaftarkan_policy_view_dan_manage_entries(): void
    {
        $this->assertInstanceOf(
            PerformancePeriodOutputPolicy::class,
            Gate::getPolicyFor(PerformancePeriodOutput::class),
        );

        $this->assertTrue(Gate::forUser($this->pimpinan)->allows('view', $this->periodOutput));
        $this->assertTrue(Gate::forUser($this->ketua)->allows('view', $this->periodOutput));
        $this->assertTrue(Gate::forUser($this->pic)->allows('view', $this->periodOutput));
        $this->assertFalse(Gate::forUser($this->ketuaLain)->allows('view', $this->periodOutput));
        $this->assertTrue(Gate::forUser($this->pic)->allows('manageEntries', $this->periodOutput));
        $this->assertFalse(Gate::forUser($this->pegawai)->allows('manageEntries', $this->periodOutput));
    }

    public function test_identitas_tanpa_pegawai_dan_ro_tanpa_pic_ditolak(): void
    {
        $tanpaPegawai = $this->pengguna('tanpa_pegawai', 'Pegawai', null);

        $outputKedua = PerformanceOutput::create([
            'performance_indicator_id' => $this->periodOutput->output->performance_indicator_id,
            'code' => 'RO-02',
            'name' => 'Rincian Output Tanpa PIC',
            'is_active' => true,
        ]);
        $roTanpaPic = PerformancePeriodOutput::create([
            'performance_period_id' => $this->periodOutput->performance_period_id,
            'performance_output_id' => $outputKedua->id,
            'pic_id' => null,
        ]);

        $service = app(PerformanceAccessService::class);

        $this->assertFalse($service->canView($tanpaPegawai, $roTanpaPic));
        $this->assertFalse($service->canManageEntries($tanpaPegawai, $roTanpaPic));
        $this->assertFalse(Gate::forUser($tanpaPegawai)->allows('view', $roTanpaPic));
        $this->assertFalse(Gate::forUser($tanpaPegawai)->allows('manageEntries', $roTanpaPic));
    }
}
