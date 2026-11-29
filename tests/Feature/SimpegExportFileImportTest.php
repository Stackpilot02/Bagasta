<?php

namespace Tests\Feature;

use App\Domain\Employee\Actions\ImportSimpegXlsAction;
use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\Grade;
use App\Domain\Employee\Models\Position;
use App\Domain\Employee\Models\SimpegImport;
use App\Domain\Employee\Models\SimpegImportIssue;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class SimpegExportFileImportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    /** @var list<string> */
    private array $tempFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);

        $this->admin = User::factory()->create(['username' => 'admin_kepegawaian']);
        $this->admin->assignRole('Admin Kepegawaian');
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }

        parent::tearDown();
    }

    public function test_action_mengimpor_file_xlsx_dan_memperbarui_data_pegawai_beserta_pangkat_kgb_dan_pensiun(): void
    {
        $ben = Employee::create([
            'nip' => '199204132025061002',
            'name' => 'Ben Boman Limbong',
            'employment_status' => 'CPNS',
            'is_active' => true,
        ]);

        $joni = Employee::create([
            'nip' => '199902222025211017',
            'name' => 'Joni Saputra Hasibuan',
            'employment_status' => 'PPPK',
            'email' => 'jonihasibuan-pppk@bps.go.id',
            'is_active' => true,
        ]);

        Position::firstOrCreate(['name' => 'Staf Subbagian Umum'], ['is_active' => true]);
        Grade::firstOrCreate(['code' => 'II/c'], ['name' => 'Golongan II/c']);

        $tempPath = $this->createSimpegXlsx([
            [
                'nip_bps' => '340063707',
                'nip' => '199204132025061002',
                'nama' => 'Ben Boman Limbong, A.Md.',
                'kode_org' => '92800',
                'jabatan' => 'Pranata Keuangan APBN Terampil Subbagian Umum',
                'wilayah' => 'Kab. Padang Lawas',
                'tmt_jab' => '08-06-2026',
                'gol_akhir' => 'II/c',
                'tmt_gol' => '01-06-2025',
                'status' => 'PNS',
                'pend_sk' => 'D III Akuntansi',
                'tgl_ijazah' => '15-06-2015',
                'tmt_cpns' => '01-06-2025',
                'mks_thn' => '1',
                'mks_bln' => '5',
                'mk_plus_thn' => '0',
                'mk_plus_bln' => '0',
                'tempat_lahir' => 'Medan',
                'tgl_lahir' => '13-04-1992',
                'jk' => 'LK',
                'agama' => 'Islam',
                'username' => 'ben.boman',
            ],
            [
                'nip_bps' => '',
                'nip' => '199999992025011001',
                'nama' => 'Pegawai Tidak Terdaftar',
                'kode_org' => '92800',
                'jabatan' => 'Staf BPS Kabupaten/Kota',
                'wilayah' => 'Kab. Padang Lawas',
                'tmt_jab' => '01-01-2025',
                'gol_akhir' => 'II/a',
                'tmt_gol' => '01-01-2025',
                'status' => 'PNS',
                'pend_sk' => 'SMA',
                'tgl_ijazah' => '01-06-2010',
                'tmt_cpns' => '01-01-2025',
                'mks_thn' => '1',
                'mks_bln' => '0',
                'mk_plus_thn' => '0',
                'mk_plus_bln' => '0',
                'tempat_lahir' => 'Jakarta',
                'tgl_lahir' => '01-01-1999',
                'jk' => 'LK',
                'agama' => 'Islam',
                'username' => 'tidakterdaftar',
            ],
        ]);

        $action = app(ImportSimpegXlsAction::class);
        $import = $action->handle($tempPath);

        $this->assertSame('simpeg_export', $import->source);
        $this->assertSame(2, $import->total_records);
        $this->assertSame(1, $import->updated_records);
        $this->assertSame(1, $import->issue_records);
        $this->assertSame('completed_with_issues', $import->status);

        $ben->refresh();
        $this->assertSame('340063707', $ben->old_nip);
        $this->assertSame('PNS', $ben->employment_status);
        $this->assertSame('Pranata Keuangan APBN Terampil Subbagian Umum', $ben->position?->name);
        $this->assertSame('II/c', $ben->grade?->code);
        $this->assertSame('Pengatur', $ben->rank?->name);
        $this->assertSame('ben.boman@bps.go.id', $ben->email);
        $this->assertSame('L', $ben->gender);
        $this->assertSame('D III Akuntansi', $ben->education);
        $this->assertSame('1992-04-13', $ben->birth_date?->format('Y-m-d'));
        $this->assertSame('2050-05-01', $ben->retirement_date?->format('Y-m-d'));
        $this->assertSame('2027-06-01', $ben->next_salary_review_date?->format('Y-m-d'));

        $joni->refresh();
        $this->assertTrue($joni->is_active);
        $this->assertSame('jonihasibuan-pppk@bps.go.id', $joni->email);

        $this->assertNull(Employee::query()->where('nip', '199999992025011001')->first());
        $this->assertTrue(SimpegImportIssue::where('nip', '199999992025011001')->exists());
    }

    public function test_action_menolak_file_dengan_header_tidak_sesuai_sebelum_mengubah_data(): void
    {
        $tempPath = $this->createCustomXlsx(
            ['No', 'Nama Lengkap', 'Alamat'],
            [['1', 'Test User', 'Jl. Test']]
        );

        try {
            app(ImportSimpegXlsAction::class)->handle($tempPath);
            $this->fail('Seharusnya melempar InvalidArgumentException.');
        } catch (\InvalidArgumentException $e) {
            $this->assertSame(
                'Format header file tidak sesuai dengan ekspor Daftar Pegawai SIMPEG BPS.',
                $e->getMessage()
            );
        }

        $this->assertSame(0, SimpegImport::count());
    }

    public function test_action_tidak_menghapus_nilai_lama_ketika_kolom_opsional_kosong(): void
    {
        $employee = Employee::create([
            'nip' => '199001012020011001',
            'name' => 'Test Employee',
            'employment_status' => 'PNS',
            'email' => 'existing@bps.go.id',
            'education' => 'S-1 Statistika',
            'is_active' => true,
        ]);

        $tempPath = $this->createSimpegXlsx([
            [
                'nip_bps' => '',
                'nip' => '199001012020011001',
                'nama' => 'Test Employee Updated',
                'kode_org' => '92800',
                'jabatan' => 'Statistisi Pertama',
                'wilayah' => 'Kab. Padang Lawas',
                'tmt_jab' => '01-01-2024',
                'gol_akhir' => 'III/a',
                'tmt_gol' => '01-01-2024',
                'status' => 'PNS',
                'pend_sk' => '',
                'tgl_ijazah' => '',
                'tmt_cpns' => '01-01-2020',
                'mks_thn' => '4',
                'mks_bln' => '0',
                'mk_plus_thn' => '0',
                'mk_plus_bln' => '0',
                'tempat_lahir' => '',
                'tgl_lahir' => '',
                'jk' => '',
                'agama' => '',
                'username' => '',
            ],
        ]);

        app(ImportSimpegXlsAction::class)->handle($tempPath);

        $employee->refresh();
        $this->assertSame('Test Employee Updated', $employee->name);
        $this->assertSame('existing@bps.go.id', $employee->email);
        $this->assertSame('S-1 Statistika', $employee->education);
    }

    /**
     * @param  array<int, array<string, string>>  $data
     */
    private function createSimpegXlsx(array $data): string
    {
        $headers = [
            'NIP BPS', 'NIP', 'Nama', 'Kode.Org', 'Jabatan', 'Wilayah',
            'TMT Jab.', 'Gol.Akhir', 'TMT Gol.', 'Status', 'Pend.(SK)',
            'Tgl.Ijazah', 'TMT CPNS', 'MKS thn', 'MKS bln', 'MK+ thn',
            'MK+ bln', 'Tempat Lahir', 'Tgl.Lahir', 'JK', 'Agama', 'Username',
        ];

        $rows = array_map(static fn (array $row): array => [
            $row['nip_bps'] ?? '',
            $row['nip'],
            $row['nama'],
            $row['kode_org'] ?? '',
            $row['jabatan'],
            $row['wilayah'] ?? '',
            $row['tmt_jab'] ?? '',
            $row['gol_akhir'],
            $row['tmt_gol'],
            $row['status'],
            $row['pend_sk'] ?? '',
            $row['tgl_ijazah'] ?? '',
            $row['tmt_cpns'] ?? '',
            $row['mks_thn'] ?? '',
            $row['mks_bln'] ?? '',
            $row['mk_plus_thn'] ?? '',
            $row['mk_plus_bln'] ?? '',
            $row['tempat_lahir'] ?? '',
            $row['tgl_lahir'] ?? '',
            $row['jk'] ?? '',
            $row['agama'] ?? '',
            $row['username'] ?? '',
        ], $data);

        return $this->createCustomXlsx($headers, $rows);
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     */
    private function createCustomXlsx(array $headers, array $rows): string
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'simpeg_test_').'.xlsx';
        $this->tempFiles[] = $tempFile;

        $writer = new Writer;
        $writer->openToFile($tempFile);
        $writer->addRow(Row::fromValues($headers));

        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues($row));
        }

        $writer->close();

        return $tempFile;
    }
}
