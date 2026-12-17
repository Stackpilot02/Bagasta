<?php

namespace Tests\Feature;

use App\Domain\Employee\Actions\DeleteEmployeeDocumentAction;
use App\Domain\Employee\Actions\SaveEmployeeDocumentAction;
use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeDocument;
use App\Domain\Shared\Models\File;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EmployeeDocumentActionsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->admin = User::factory()->create(['username' => 'admin_kepegawaian']);
        $this->employee = Employee::create([
            'nip' => '199001012020011001',
            'name' => 'Budi Santoso',
            'employment_status' => 'Aktif',
            'is_active' => true,
        ]);
    }

    public function test_action_menyimpan_dokumen_pegawai_dengan_berkas(): void
    {
        $document = app(SaveEmployeeDocumentAction::class)->execute(
            [
                'document_type' => 'SK',
                'document_number' => '800/123/2026',
                'document_date' => '2026-01-15',
                'valid_until' => null,
                'notes' => 'Catatan dokumen',
            ],
            UploadedFile::fake()->create('sk.pdf', 100, 'application/pdf'),
            null,
            $this->employee->id,
            'https://example.test/dokumen',
            $this->admin->id,
        );

        $this->assertSame($this->employee->id, $document->employee_id);
        $this->assertSame('SK', $document->document_type);
        $this->assertSame('800/123/2026', $document->document_number);
        $this->assertNotNull($document->file_id);

        $file = File::findOrFail($document->file_id);
        $this->assertSame('sk.pdf', $file->original_name);
        $this->assertSame('kepegawaian', $file->source_module);
        $this->assertSame('restricted', $file->visibility);
        $this->assertSame('https://example.test/dokumen', $file->external_url);
        $this->assertSame($this->admin->id, $file->uploaded_by);
        Storage::disk('local')->assertExists($file->storage_path);
    }

    public function test_action_memperbarui_metadata_tanpa_mengganti_berkas(): void
    {
        $action = app(SaveEmployeeDocumentAction::class);
        $document = $action->execute(
            [
                'document_type' => 'SK',
                'document_number' => '800/123/2026',
                'document_date' => '2026-01-15',
                'valid_until' => null,
                'notes' => null,
            ],
            UploadedFile::fake()->create('sk-lama.pdf', 100, 'application/pdf'),
            null,
            $this->employee->id,
            'https://example.test/lama',
            $this->admin->id,
        );

        $oldFileId = $document->file_id;
        $oldPath = $document->file->storage_path;

        $updated = $action->execute(
            [
                'document_type' => 'SK',
                'document_number' => '800/999/2026',
                'document_date' => '2026-03-01',
                'valid_until' => '2028-03-01',
                'notes' => 'Catatan baru',
            ],
            UploadedFile::fake()->create('sk-baru.pdf', 100, 'application/pdf'),
            $document->id,
            $this->employee->id,
            'https://example.test/baru',
            $this->admin->id,
        );

        $this->assertSame($document->id, $updated->id);
        $this->assertSame('800/999/2026', $updated->document_number);
        $this->assertSame('2026-03-01', $updated->document_date->format('Y-m-d'));
        $this->assertSame('2028-03-01', $updated->valid_until->format('Y-m-d'));
        $this->assertSame('Catatan baru', $updated->notes);
        $this->assertSame($oldFileId, $updated->file_id, 'Berkas lama tidak boleh diganti saat edit metadata.');
        $this->assertSame(1, File::count());
        Storage::disk('local')->assertExists($oldPath);
    }

    public function test_action_menghapus_dokumen_dan_berkas_fisik(): void
    {
        $document = app(SaveEmployeeDocumentAction::class)->execute(
            [
                'document_type' => 'SK',
                'document_number' => '800/123/2026',
                'document_date' => '2026-01-15',
                'valid_until' => null,
                'notes' => null,
            ],
            UploadedFile::fake()->create('sk.pdf', 100, 'application/pdf'),
            null,
            $this->employee->id,
            null,
            $this->admin->id,
        );
        $file = $document->file;
        $path = $file->storage_path;

        app(DeleteEmployeeDocumentAction::class)->execute($document->id);

        $this->assertDatabaseMissing('employee_documents', ['id' => $document->id]);
        $this->assertDatabaseMissing('files', ['id' => $file->id]);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_action_menolak_dokumen_baru_tanpa_berkas(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        app(SaveEmployeeDocumentAction::class)->execute(
            [
                'document_type' => 'SK',
                'document_number' => '800/123/2026',
                'document_date' => '2026-01-15',
                'valid_until' => null,
                'notes' => null,
            ],
            null,
            null,
            $this->employee->id,
            null,
            $this->admin->id,
        );
    }
}
