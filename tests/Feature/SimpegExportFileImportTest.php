<?php

namespace Tests\Feature;

use App\Domain\Employee\Actions\ImportSimpegXlsAction;
use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\Grade;
use App\Domain\Employee\Models\Position;
use App\Domain\Employee\Models\SimpegImport;
use App\Domain\Employee\Models\SimpegImportIssue;
use App\Livewire\Portal\Employee\EmployeeDirectory;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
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

    public function test_admin_kepegawaian_dapat_mengunggah_file_ekspor_simpeg_lewat_komponen_livewire(): void
    {
        Employee::create([
            'nip' => '199001012020011001',
            'name' => 'Budi Santoso',
            'employment_status' => 'PNS',
            'is_active' => true,
        ]);

        $tempPath = $this->createSimpegXlsx([
            [
                'nip_bps' => '340000001',
                'nip' => '199001012020011001',
                'nama' => 'Budi Santoso, S.Tr.Stat.',
                'kode_org' => '92800',
                'jabatan' => 'Statistisi Ahli Pertama BPS Kabupaten/Kota',
                'wilayah' => 'Kab. Padang Lawas',
                'tmt_jab' => '01-01-2024',
                'gol_akhir' => 'III/a',
                'tmt_gol' => '01-01-2024',
                'status' => 'PNS',
                'pend_sk' => 'D-IV Statistika',
                'tgl_ijazah' => '15-06-2019',
                'tmt_cpns' => '01-01-2020',
                'mks_thn' => '4',
                'mks_bln' => '0',
                'mk_plus_thn' => '0',
                'mk_plus_bln' => '0',
                'tempat_lahir' => 'Jakarta',
                'tgl_lahir' => '01-01-1990',
                'jk' => 'LK',
                'agama' => 'Islam',
                'username' => 'budi.santoso',
            ],
        ]);

        $uploadedFile = UploadedFile::fake()->createWithContent(
            'Daftar Pegawai_20261129.xlsx',
            (string) file_get_contents($tempPath)
        );

        Livewire::actingAs($this->admin)
            ->test(EmployeeDirectory::class)
            ->call('openSimpegImport')
            ->assertSet('showSimpegImport', true)
            ->assertSee('Impor Data Pegawai SIMPEG')
            ->set('simpegImportFile', $uploadedFile)
            ->call('saveSimpegImport')
            ->assertHasNoErrors()
            ->assertSet('showSimpegImport', false)
            ->assertDispatched('toast')
            ->assertSee('BPS: 340000001')
            ->assertSee('Penata Muda (III/a)');

        $employee = Employee::where('nip', '199001012020011001')->firstOrFail();
        $this->assertSame('Budi Santoso, S.Tr.Stat.', $employee->name);
        $this->assertSame('340000001', $employee->old_nip);
        $this->assertSame('budi.santoso@bps.go.id', $employee->email);
        $this->assertSame('Penata Muda', $employee->rank?->name);
    }

    public function test_pegawai_biasa_ditolak_membuka_atau_menjalankan_impor_file_simpeg(): void
    {
        $pegawai = User::factory()->create(['username' => 'pegawai_biasa']);
        $pegawai->assignRole('Pegawai');

        Livewire::actingAs($pegawai)
            ->test(EmployeeDirectory::class)
            ->assertDontSee('Impor SIMPEG (.xls)')
            ->call('openSimpegImport')
            ->assertForbidden();

        Livewire::actingAs($pegawai)
            ->test(EmployeeDirectory::class)
            ->call('saveSimpegImport')
            ->assertForbidden();
    }

    public function test_action_mengimpor_berkas_xls_biff8_secara_native(): void
    {
        $employee = Employee::create([
            'nip' => '197403221997032001',
            'name' => 'Muslikhatun',
            'employment_status' => 'PNS',
            'is_active' => true,
        ]);

        $xlsPath = $this->createMinimalBiff8Xls([
            ['NIP BPS', 'NIP', 'Nama', 'Jabatan', 'Gol.Akhir', 'TMT Gol.', 'Status', 'Pend.(SK)', 'TMT CPNS', 'Tgl.Lahir', 'JK', 'Username'],
            ['340015425', '197403221997032001', 'Muslikhatun, S.ST', 'Kepala BPS Kabupaten/Kota', 'IV/a', '01-04-2024', 'PNS', 'D-IV Statistik Sosial Kependudukan', '01-03-1997', '22-03-1974', 'PR', 'leha'],
        ]);

        $import = app(ImportSimpegXlsAction::class)->handle($xlsPath);

        $this->assertSame('completed', $import->status);
        $this->assertSame(1, $import->updated_records);

        $employee->refresh();
        $this->assertSame('340015425', $employee->old_nip);
        $this->assertSame('Muslikhatun, S.ST', $employee->name);
        $this->assertSame('Pembina', $employee->rank?->name);
        $this->assertSame('IV/a', $employee->grade?->code);
        $this->assertSame('leha@bps.go.id', $employee->email);
        $this->assertSame('P', $employee->gender);
        $this->assertSame('2032-04-01', $employee->retirement_date?->format('Y-m-d'));
    }

    public function test_action_menolak_berkas_bukan_excel(): void
    {
        $txtFile = tempnam(sys_get_temp_dir(), 'simpeg_bad_').'.xls';
        $this->tempFiles[] = $txtFile;
        file_put_contents($txtFile, 'Bukan file excel biner');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Format berkas tidak didukung');

        app(ImportSimpegXlsAction::class)->handle($txtFile);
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

    /**
     * Membuat berkas OLE2 Compound Document + BIFF8 (.xls) minimal untuk pengujian native parser.
     *
     * @param  list<list<string>>  $rows
     */
    private function createMinimalBiff8Xls(array $rows): string
    {
        $biff = '';
        // BOF Workbook Globals (0x0809) + EOF (0x000A)
        $biff .= pack('vvvva12', 0x0809, 16, 0x0600, 0x0005, str_repeat("\x00", 12));
        $biff .= pack('vv', 0x000A, 0);
        // BOF Worksheet (0x0809)
        $biff .= pack('vvvva12', 0x0809, 16, 0x0600, 0x0010, str_repeat("\x00", 12));

        foreach ($rows as $r => $cols) {
            foreach ($cols as $c => $val) {
                // LABEL record (0x0204): row, col, xf, charLen, flags=0 (8-bit Latin1), bytes
                $latin = mb_convert_encoding($val, 'ISO-8859-1', 'UTF-8');
                $recData = pack('vvvvC', $r, $c, 0, strlen($latin), 0).$latin;
                $biff .= pack('vv', 0x0204, strlen($recData)).$recData;
            }
        }

        // EOF Worksheet
        $biff .= pack('vv', 0x000A, 0);

        $streamSize = max(4096, (int) (ceil(strlen($biff) / 512) * 512));
        $biffPadded = str_pad($biff, $streamSize, "\x00");
        $numStreamSectors = intdiv($streamSize, 512);

        // Directory sector: Entry 0 = Root Entry, Entry 1 = Workbook
        $makeDirEntry = static function (string $name, int $type, int $startSec, int $size): string {
            $utf16 = mb_convert_encoding($name, 'UTF-16LE', 'UTF-8')."\x00\x00";
            $entry = str_repeat("\x00", 128);
            $entry = substr_replace($entry, $utf16, 0, strlen($utf16));
            $entry = substr_replace($entry, pack('v', strlen($utf16)), 0x40, 2);
            $entry[0x42] = chr($type);
            $entry = substr_replace($entry, pack('VVV', 0xFFFFFFFF, 0xFFFFFFFF, 0xFFFFFFFF), 0x44, 12);
            $entry = substr_replace($entry, pack('VV', $startSec, $size), 0x74, 8);

            return $entry;
        };

        $dirSector = $makeDirEntry('Root Entry', 5, 0xFFFFFFFE, 0)
            .$makeDirEntry('Workbook', 2, 0, strlen($biff))
            .str_repeat("\x00", 256);

        $dirSecIdx = $numStreamSectors;
        $fatSecIdx = $numStreamSectors + 1;

        $fatEntries = [];
        for ($i = 0; $i < $numStreamSectors - 1; $i++) {
            $fatEntries[] = $i + 1;
        }
        $fatEntries[] = 0xFFFFFFFE; // akhir Workbook
        $fatEntries[] = 0xFFFFFFFE; // akhir Directory
        $fatEntries[] = 0xFFFFFFFD; // FAT sector sendiri
        while (count($fatEntries) < 128) {
            $fatEntries[] = 0xFFFFFFFF;
        }
        $fatSector = pack('V128', ...$fatEntries);

        // Header OLE2 512 byte
        $header = "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1"
            .str_repeat("\x00", 16)
            .pack('vvvvv', 0x003E, 0x0003, 0xFFFE, 9, 6)
            .str_repeat("\x00", 6)
            .pack('VVVVVVVV', 0, 1, $dirSecIdx, 0, 4096, 0xFFFFFFFE, 0, 0xFFFFFFFE)
            .pack('V', 0)
            .pack('V', $fatSecIdx)
            .str_repeat("\xFF", 108 * 4);

        $tempFile = tempnam(sys_get_temp_dir(), 'simpeg_biff8_').'.xls';
        $this->tempFiles[] = $tempFile;
        file_put_contents($tempFile, $header.$biffPadded.$dirSector.$fatSector);

        return $tempFile;
    }
}
