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
use App\Domain\Shared\Models\ModuleDocument;
use App\Domain\Shared\Models\ModuleFolder;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PolicyAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function pengguna(?string $role = null, ?Employee $pegawai = null): User
    {
        $user = User::factory()->create([
            'username' => 'uji-'.Str::lower(Str::random(10)),
            'employee_id' => $pegawai?->id,
        ]);

        if ($role !== null) {
            $user->assignRole($role);
        }

        return $user;
    }

    private function pegawai(string $nip, string $nama): Employee
    {
        return Employee::create([
            'nip' => $nip,
            'name' => $nama,
            'employment_status' => 'Aktif',
            'is_active' => true,
        ]);
    }

    private function berkas(array $overrides = []): File
    {
        $uploader = User::query()->firstOrFail();

        return File::create(array_merge([
            'uuid' => (string) Str::uuid(),
            'original_name' => 'dokumen.pdf',
            'storage_disk' => 'local',
            'storage_path' => 'uji/dokumen.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size_bytes' => 10,
            'uploaded_by' => $uploader->id,
            'source_module' => 'arsip',
            'visibility' => 'internal',
        ], $overrides));
    }

    public function test_file_policy_mengizinkan_pengguna_dengan_izin_file_download(): void
    {
        $file = $this->berkas();
        $user = $this->pengguna('Pegawai');

        $this->assertTrue($user->can('download', $file));
        $this->assertTrue($user->can('preview', $file));
    }

    public function test_file_policy_menolak_pengguna_tanpa_izin(): void
    {
        $file = $this->berkas();
        $user = $this->pengguna();

        $this->assertFalse($user->can('download', $file));
        $this->assertFalse($user->can('preview', $file));
    }

    public function test_file_policy_menolak_berkas_terbatas_untuk_pegawai_biasa(): void
    {
        $file = $this->berkas([
            'source_module' => 'kepegawaian',
            'visibility' => 'restricted',
        ]);

        $this->assertFalse($this->pengguna('Pegawai')->can('download', $file));
        $this->assertTrue($this->pengguna('Super Admin')->can('download', $file));
        $this->assertTrue($this->pengguna('Admin Kepegawaian')->can('download', $file));
    }

    public function test_module_folder_policy_membedakan_view_dan_manage(): void
    {
        $folder = ModuleFolder::create([
            'module_key' => 'bmn',
            'name' => 'Dokumen BMN',
        ]);

        $pimpinan = $this->pengguna('Pimpinan');
        $adminBmn = $this->pengguna('Admin BMN');

        $this->assertTrue($pimpinan->can('view', $folder));
        $this->assertFalse($pimpinan->can('manage', $folder));
        $this->assertTrue($adminBmn->can('view', $folder));
        $this->assertTrue($adminBmn->can('manage', $folder));
    }

    public function test_module_folder_policy_menolak_modul_tidak_valid(): void
    {
        $folder = ModuleFolder::create([
            'module_key' => 'modul_tidak_ada',
            'name' => 'Folder Aneh',
        ]);

        $adminBmn = $this->pengguna('Admin BMN');

        $this->assertFalse($adminBmn->can('view', $folder));
        $this->assertFalse($adminBmn->can('manage', $folder));
    }

    public function test_module_document_policy_mengikuti_akses_folder_dan_berkas(): void
    {
        $folder = ModuleFolder::create([
            'module_key' => 'bmn',
            'name' => 'Dokumen BMN',
        ]);
        $file = $this->berkas(['source_module' => 'bmn']);
        $dokumen = ModuleDocument::create([
            'module_folder_id' => $folder->id,
            'title' => 'Dokumen BMN',
            'file_id' => $file->id,
        ]);

        $pimpinan = $this->pengguna('Pimpinan');
        $pegawai = $this->pengguna('Pegawai');

        $this->assertTrue($pimpinan->can('view', $dokumen));
        $this->assertTrue($pimpinan->can('download', $dokumen));
        $this->assertFalse($pegawai->can('view', $dokumen));
        $this->assertFalse($pegawai->can('download', $dokumen));
    }

    public function test_module_document_policy_tautan_eksternal_hanya_butuh_akses_folder(): void
    {
        $folder = ModuleFolder::create([
            'module_key' => 'bmn',
            'name' => 'Dokumen BMN',
        ]);
        $dokumen = ModuleDocument::create([
            'module_folder_id' => $folder->id,
            'title' => 'Tautan BMN',
            'external_url' => 'https://example.test/dokumen',
        ]);

        $this->assertTrue($this->pengguna('Pimpinan')->can('view', $dokumen));
        $this->assertTrue($this->pengguna('Pimpinan')->can('download', $dokumen));
        $this->assertFalse($this->pengguna('Pegawai')->can('view', $dokumen));
        $this->assertFalse($this->pengguna('Pegawai')->can('download', $dokumen));
    }

    public function test_module_document_policy_menolak_berkas_terbatas_tanpa_hak_kepegawaian(): void
    {
        $folder = ModuleFolder::create([
            'module_key' => 'bmn',
            'name' => 'Dokumen BMN',
        ]);
        $file = $this->berkas([
            'source_module' => 'kepegawaian',
            'visibility' => 'restricted',
        ]);
        $dokumen = ModuleDocument::create([
            'module_folder_id' => $folder->id,
            'title' => 'Dokumen Terbatas',
            'file_id' => $file->id,
        ]);

        $this->assertTrue($this->pengguna('Pimpinan')->can('view', $dokumen));
        $this->assertFalse($this->pengguna('Pimpinan')->can('download', $dokumen));
        $this->assertTrue($this->pengguna('Super Admin')->can('download', $dokumen));
    }

    public function test_performance_evidence_policy_mengatur_akses_berdasarkan_ketua_tim(): void
    {
        $ketua = $this->pegawai('199001012020011001', 'Ketua Tim');
        $ketuaLain = $this->pegawai('199001012020011002', 'Ketua Tim Lain');
        $pegawaiBiasa = $this->pegawai('199501012021011001', 'Pegawai Biasa');
        $evidence = $this->buatBuktiDukungEntry($ketua);

        $this->assertTrue(
            $this->pengguna('Pimpinan')->can('download', $evidence)
        );
        $this->assertTrue(
            $this->pengguna('Ketua Tim', $ketua)->can('download', $evidence)
        );
        $this->assertFalse(
            $this->pengguna('Ketua Tim', $ketuaLain)->can('download', $evidence)
        );
        $this->assertFalse(
            $this->pengguna('Pegawai', $pegawaiBiasa)->can('download', $evidence)
        );
        $this->assertFalse(
            $this->pengguna(null, $ketua)->can('download', $evidence)
        );
    }

    public function test_performance_output_evidence_policy_mengatur_akses_berdasarkan_ketua_tim(): void
    {
        $ketua = $this->pegawai('199001012020011001', 'Ketua Tim');
        $ketuaLain = $this->pegawai('199001012020011002', 'Ketua Tim Lain');
        $pegawaiBiasa = $this->pegawai('199501012021011001', 'Pegawai Biasa');
        $evidence = $this->buatBuktiDukungRo($ketua);

        $this->assertTrue(
            $this->pengguna('Pimpinan')->can('download', $evidence)
        );
        $this->assertTrue(
            $this->pengguna('Ketua Tim', $ketua)->can('download', $evidence)
        );
        $this->assertFalse(
            $this->pengguna('Ketua Tim', $ketuaLain)->can('download', $evidence)
        );
        $this->assertFalse(
            $this->pengguna('Pegawai', $pegawaiBiasa)->can('download', $evidence)
        );
        $this->assertFalse(
            $this->pengguna('Ketua Tim', $ketua)->can('download', new PerformanceOutputEntryEvidence())
        );
    }

    private function buatBuktiDukungEntry(Employee $ketuaTim): PerformanceEvidence
    {
        $sasaran = StrategicTarget::create([
            'year' => 2026,
            'code' => 'SS-01',
            'name' => 'Sasaran Strategis',
            'is_active' => true,
        ]);
        $indikator = PerformanceIndicator::create([
            'strategic_target_id' => $sasaran->id,
            'year' => 2026,
            'code' => 'IKU-01',
            'name' => 'Indikator Kinerja',
            'is_active' => true,
        ]);
        $periode = PerformancePeriod::create([
            'year' => 2026,
            'quarter' => 3,
            'team_leader_id' => $ketuaTim->id,
        ]);
        $entry = PerformanceEntry::create([
            'performance_period_id' => $periode->id,
            'strategic_target_id' => $sasaran->id,
            'performance_indicator_id' => $indikator->id,
            'activity_text' => 'Kegiatan.',
        ]);

        return PerformanceEvidence::create([
            'performance_entry_id' => $entry->id,
            'title' => 'Bukti Dukung',
            'sort_order' => 1,
        ]);
    }

    private function buatBuktiDukungRo(Employee $ketuaTim): PerformanceOutputEntryEvidence
    {
        $sasaran = StrategicTarget::create([
            'year' => 2026,
            'code' => 'SS-01',
            'name' => 'Sasaran Strategis',
            'is_active' => true,
        ]);
        $indikator = PerformanceIndicator::create([
            'strategic_target_id' => $sasaran->id,
            'year' => 2026,
            'code' => 'IKU-01',
            'name' => 'Indikator Kinerja',
            'is_active' => true,
        ]);
        $output = PerformanceOutput::create([
            'performance_indicator_id' => $indikator->id,
            'code' => 'RO-01',
            'name' => 'Rincian Output',
            'is_active' => true,
        ]);
        $periode = PerformancePeriod::create([
            'year' => 2026,
            'quarter' => 3,
            'team_leader_id' => $ketuaTim->id,
        ]);
        $periodOutput = PerformancePeriodOutput::create([
            'performance_period_id' => $periode->id,
            'performance_output_id' => $output->id,
            'pic_id' => $ketuaTim->id,
        ]);
        $entry = PerformanceOutputEntry::create([
            'performance_period_output_id' => $periodOutput->id,
            'type' => PerformanceOutputEntry::TYPE_ACTIVITY,
            'content' => 'Kegiatan RO.',
        ]);

        return PerformanceOutputEntryEvidence::create([
            'performance_output_entry_id' => $entry->id,
            'title' => 'Bukti Dukung RO',
            'sort_order' => 1,
        ]);
    }
}
