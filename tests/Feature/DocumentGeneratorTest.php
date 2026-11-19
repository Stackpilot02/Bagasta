<?php

namespace Tests\Feature;

use App\Domain\DocumentGenerator\Services\DocumentGeneratorService;
use InvalidArgumentException;
use Tests\TestCase;

class DocumentGeneratorTest extends TestCase
{
    public function test_service_generates_all_document_types(): void
    {
        $service = app(DocumentGeneratorService::class);

        $data = [
            'employee_name' => 'Budi Santoso',
            'employee_nip' => '199001012020011001',
            'number' => '800/123/2026',
            'date' => '2026-11-19',
            'place' => 'Padang Lawas',
            'purpose' => 'Penyelesaian laporan',
            'result' => 'Laporan selesai',
            'start_time' => '18:00',
            'end_time' => '21:00',
        ];

        foreach (array_keys(DocumentGeneratorService::TYPES) as $type) {
            $path = $service->generate($type, $data);

            $this->assertFileExists($path, "Tipe {$type} gagal menghasilkan berkas.");
            $this->assertSame('PK', substr(file_get_contents($path), 0, 2), "Tipe {$type} bukan DOCX.");

            unlink($path);
        }
    }

    public function test_unknown_type_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(DocumentGeneratorService::class)->generate('tidak_ada', []);
    }
}
