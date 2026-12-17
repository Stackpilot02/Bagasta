<?php

namespace Tests\Unit\Domain\DocumentGenerator;

use App\Domain\DocumentGenerator\Services\DocumentGeneratorService;
use InvalidArgumentException;
use Tests\TestCase;

class DocumentGeneratorServiceTest extends TestCase
{
    public function test_types_memuat_empat_jenis_dengan_urutan_label(): void
    {
        $this->assertSame([
            'laporan_lembur' => 'Laporan Hasil Pelaksanaan Lembur',
            'surat_perintah_lembur' => 'Surat Perintah Kerja Lembur',
            'surat_tugas' => 'Surat Tugas',
            'daftar_hadir_lembur' => 'Daftar Hadir Pelaksanaan Lembur',
        ], DocumentGeneratorService::TYPES);
    }

    public function test_jenis_tidak_dikenal_menolak_generate(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Jenis dokumen tidak dikenal: jenis_aneh');

        app(DocumentGeneratorService::class)->generate('jenis_aneh', []);
    }

    public function test_generate_surat_tugas_menghasilkan_docx_dan_menghapus_berkas_sementara(): void
    {
        $path = null;

        try {
            $path = app(DocumentGeneratorService::class)->generate('surat_tugas', [
                'number' => '001/ST/2026',
                'employee_name' => 'Budi Santoso',
                'employee_nip' => '199001012020011001',
                'date' => '2026-07-01',
                'purpose' => 'Melaksanakan tugas lapangan',
                'place' => 'Padang Lawas',
            ]);

            $this->assertFileExists($path);
            $this->assertSame('docx', strtolower(pathinfo($path, PATHINFO_EXTENSION)));
            $this->assertSame('PK', file_get_contents($path, false, null, 0, 2), 'Berkas DOCX harus berformat ZIP (awalan PK).');
        } finally {
            if ($path !== null && is_file($path)) {
                unlink($path);
            }
        }

        $this->assertFileDoesNotExist($path);
    }
}
