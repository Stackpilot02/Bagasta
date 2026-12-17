<?php

namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Performance\Models\PerformanceEntry;
use App\Domain\Performance\Models\PerformanceEvidence;
use App\Domain\Performance\Models\PerformanceIndicator;
use App\Domain\Performance\Models\PerformanceOutput;
use App\Domain\Performance\Models\PerformanceOutputEntry;
use App\Domain\Performance\Models\PerformanceOutputEntryEvidence;
use App\Domain\Performance\Models\PerformancePeriod;
use App\Domain\Performance\Models\PerformancePeriodOutput;
use App\Domain\Performance\Models\StrategicTarget;
use App\Domain\Shared\Models\File;
use App\Http\Controllers\FileDownloadController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PerformanceEvidenceDownloadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (['kinerja.view_all', 'kinerja.view_own', 'file.download'] as $permission) {
            Permission::findOrCreate($permission, 'web');
        }
        Storage::fake('local');
    }

    private function buatPegawai(string $nip, string $nama): Employee
    {
        return Employee::create([
            'nip' => $nip,
            'name' => $nama,
            'employment_status' => 'Aktif',
            'is_active' => true,
        ]);
    }

    private function buatPengguna(Employee $pegawai, string $username, array $permissions = []): User
    {
        $user = User::unguarded(fn () => User::create([
            'name' => $pegawai->name,
            'username' => $username,
            'email' => $username.'@example.test',
            'password' => bcrypt('password'),
            'employee_id' => $pegawai->id,
            'is_active' => true,
        ]));

        foreach ($permissions as $permission) {
            $user->givePermissionTo($permission);
        }

        return $user;
    }

    private function idPengunggah(): int
    {
        $pengunggah = User::query()->where('username', 'pengunggah_berkas')->first();

        if ($pengunggah) {
            return $pengunggah->id;
        }

        $pengunggah = User::unguarded(fn () => User::create([
            'name' => 'Pengunggah Berkas',
            'username' => 'pengunggah_berkas',
            'email' => 'pengunggah@example.test',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]));

        return $pengunggah->id;
    }

    private function buatBerkas(string $nama = 'bukti.pdf'): File
    {
        $path = 'kinerja/'.Str::uuid().'-'.$nama;
        Storage::disk('local')->put($path, 'isi berkas bukti');

        return File::create([
            'uuid' => (string) Str::uuid(),
            'original_name' => $nama,
            'storage_disk' => 'local',
            'storage_path' => $path,
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size_bytes' => 16,
            'uploaded_by' => $this->idPengunggah(),
            'source_module' => 'kinerja',
            'source_label' => 'Kinerja Pegawai',
            'visibility' => 'internal',
        ]);
    }

    /** @return array{0: StrategicTarget, 1: PerformanceIndicator} */
    private function buatSasaranDanIndikator(): array
    {
        $sasaran = StrategicTarget::firstOrCreate(
            ['year' => 2026, 'code' => 'SS-01'],
            ['name' => 'Sasaran Strategis', 'is_active' => true],
        );
        $indikator = PerformanceIndicator::firstOrCreate(
            ['strategic_target_id' => $sasaran->id, 'year' => 2026, 'code' => 'IKU-01'],
            ['name' => 'Indikator Kinerja', 'is_active' => true],
        );

        return [$sasaran, $indikator];
    }

    private function buatPeriode(Employee $ketuaTim): PerformancePeriod
    {
        return PerformancePeriod::firstOrCreate(
            ['year' => 2026, 'quarter' => 3, 'team_leader_id' => $ketuaTim->id],
        );
    }

    private function buatBuktiDukungEntry(Employee $ketuaTim, string $namaBerkas = 'bukti.pdf'): PerformanceEvidence
    {
        [$sasaran, $indikator] = $this->buatSasaranDanIndikator();
        $periode = $this->buatPeriode($ketuaTim);
        $entry = PerformanceEntry::create([
            'performance_period_id' => $periode->id,
            'strategic_target_id' => $sasaran->id,
            'performance_indicator_id' => $indikator->id,
            'activity_text' => 'Kegiatan yang memiliki bukti dukung.',
        ]);

        return PerformanceEvidence::create([
            'performance_entry_id' => $entry->id,
            'file_id' => $this->buatBerkas($namaBerkas)->id,
            'title' => 'Bukti Dukung',
            'sort_order' => 1,
        ]);
    }

    private function buatBuktiDukungRo(Employee $ketuaTim, string $namaBerkas = 'bukti-ro.pdf'): PerformanceOutputEntryEvidence
    {
        [, $indikator] = $this->buatSasaranDanIndikator();
        $output = PerformanceOutput::firstOrCreate(
            ['performance_indicator_id' => $indikator->id, 'code' => 'RO-01'],
            ['name' => 'Rincian Output', 'is_active' => true],
        );
        $periode = $this->buatPeriode($ketuaTim);
        $periodOutput = PerformancePeriodOutput::firstOrCreate([
            'performance_period_id' => $periode->id,
            'performance_output_id' => $output->id,
        ], [
            'pic_id' => $ketuaTim->id,
        ]);
        $entry = PerformanceOutputEntry::create([
            'performance_period_output_id' => $periodOutput->id,
            'type' => PerformanceOutputEntry::TYPE_ACTIVITY,
            'content' => 'Kegiatan RO.',
        ]);

        return PerformanceOutputEntryEvidence::create([
            'performance_output_entry_id' => $entry->id,
            'file_id' => $this->buatBerkas($namaBerkas)->id,
            'title' => 'Bukti Dukung RO',
            'sort_order' => 1,
        ]);
    }

    public function test_route_bukti_dukung_ditangani_controller(): void
    {
        $router = app('router');

        $this->assertSame(
            FileDownloadController::class.'@performanceEvidence',
            $router->getRoutes()->getByName('performance.evidence.download')->getActionName()
        );
        $this->assertSame(
            FileDownloadController::class.'@performanceOutputEvidence',
            $router->getRoutes()->getByName('performance.output-evidence.download')->getActionName()
        );
    }

    public function test_ketua_tim_dapat_mengunduh_bukti_dukung_entry(): void
    {
        $ketua = $this->buatPegawai('199001012020011001', 'Ketua Tim');
        $user = $this->buatPengguna($ketua, 'ketua_tim', ['kinerja.view_own', 'file.download']);
        $evidence = $this->buatBuktiDukungEntry($ketua, 'kegiatan.pdf');

        $this->actingAs($user)
            ->get(route('performance.evidence.download', $evidence))
            ->assertOk()
            ->assertDownload('kegiatan.pdf');
    }

    public function test_ketua_tim_lain_ditolak_mengunduh_bukti_dukung_entry(): void
    {
        $ketua = $this->buatPegawai('199001012020011001', 'Ketua Tim');
        $ketuaLain = $this->buatPegawai('199001012020011002', 'Ketua Tim Lain');
        $user = $this->buatPengguna($ketuaLain, 'ketua_lain', ['kinerja.view_own', 'file.download']);
        $evidence = $this->buatBuktiDukungEntry($ketua);

        $this->actingAs($user)
            ->get(route('performance.evidence.download', $evidence))
            ->assertForbidden();
    }

    public function test_pemilik_kinerja_view_all_dapat_mengunduh_bukti_dukung_entry(): void
    {
        $ketua = $this->buatPegawai('199001012020011001', 'Ketua Tim');
        $pimpinan = $this->buatPegawai('197501012000011001', 'Pimpinan');
        $user = $this->buatPengguna($pimpinan, 'pimpinan', ['kinerja.view_all']);
        $evidence = $this->buatBuktiDukungEntry($ketua, 'pimpinan.pdf');

        $this->actingAs($user)
            ->get(route('performance.evidence.download', $evidence))
            ->assertOk()
            ->assertDownload('pimpinan.pdf');
    }

    public function test_pengguna_tanpa_izin_ditolak_mengunduh_bukti_dukung_entry(): void
    {
        $ketua = $this->buatPegawai('199001012020011001', 'Ketua Tim');
        $pegawai = $this->buatPegawai('199501012021011001', 'Pegawai Biasa');
        $user = $this->buatPengguna($pegawai, 'pegawai_biasa');
        $evidence = $this->buatBuktiDukungEntry($ketua);

        $this->actingAs($user)
            ->get(route('performance.evidence.download', $evidence))
            ->assertForbidden();
    }

    public function test_bukti_dukung_entry_yang_berkasnya_tidak_ada_menghasilkan_404(): void
    {
        $ketua = $this->buatPegawai('199001012020011001', 'Ketua Tim');
        $user = $this->buatPengguna($ketua, 'ketua_tim', ['kinerja.view_own', 'file.download']);
        $evidence = $this->buatBuktiDukungEntry($ketua);
        Storage::disk('local')->delete($evidence->file->storage_path);

        $this->actingAs($user)
            ->get(route('performance.evidence.download', $evidence))
            ->assertNotFound();
    }

    public function test_ketua_tim_dapat_mengunduh_bukti_dukung_ro(): void
    {
        $ketua = $this->buatPegawai('199001012020011001', 'Ketua Tim');
        $user = $this->buatPengguna($ketua, 'ketua_tim', ['kinerja.view_own', 'file.download']);
        $evidence = $this->buatBuktiDukungRo($ketua, 'kegiatan-ro.pdf');

        $this->actingAs($user)
            ->get(route('performance.output-evidence.download', $evidence))
            ->assertOk()
            ->assertDownload('kegiatan-ro.pdf');
    }

    public function test_ketua_tim_lain_ditolak_mengunduh_bukti_dukung_ro(): void
    {
        $ketua = $this->buatPegawai('199001012020011001', 'Ketua Tim');
        $ketuaLain = $this->buatPegawai('199001012020011002', 'Ketua Tim Lain');
        $user = $this->buatPengguna($ketuaLain, 'ketua_lain', ['kinerja.view_own', 'file.download']);
        $evidence = $this->buatBuktiDukungRo($ketua);

        $this->actingAs($user)
            ->get(route('performance.output-evidence.download', $evidence))
            ->assertForbidden();
    }

    public function test_pemilik_kinerja_view_all_dapat_mengunduh_bukti_dukung_ro(): void
    {
        $ketua = $this->buatPegawai('199001012020011001', 'Ketua Tim');
        $pimpinan = $this->buatPegawai('197501012000011001', 'Pimpinan');
        $user = $this->buatPengguna($pimpinan, 'pimpinan', ['kinerja.view_all']);
        $evidence = $this->buatBuktiDukungRo($ketua, 'pimpinan-ro.pdf');

        $this->actingAs($user)
            ->get(route('performance.output-evidence.download', $evidence))
            ->assertOk()
            ->assertDownload('pimpinan-ro.pdf');
    }

    public function test_bukti_dukung_ro_yang_berkasnya_tidak_ada_menghasilkan_404(): void
    {
        $ketua = $this->buatPegawai('199001012020011001', 'Ketua Tim');
        $user = $this->buatPengguna($ketua, 'ketua_tim', ['kinerja.view_own', 'file.download']);
        $evidence = $this->buatBuktiDukungRo($ketua);
        Storage::disk('local')->delete($evidence->file->storage_path);

        $this->actingAs($user)
            ->get(route('performance.output-evidence.download', $evidence))
            ->assertNotFound();
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $ketua = $this->buatPegawai('199001012020011001', 'Ketua Tim');
        $evidenceEntry = $this->buatBuktiDukungEntry($ketua);
        $evidenceRo = $this->buatBuktiDukungRo($ketua);

        $this->get(route('performance.evidence.download', $evidenceEntry))
            ->assertRedirect(route('login'));
        $this->get(route('performance.output-evidence.download', $evidenceRo))
            ->assertRedirect(route('login'));
    }
}
