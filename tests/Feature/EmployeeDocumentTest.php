<?php

namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\EmployeeDocument;
use App\Livewire\Portal\Employee\EmployeeDirectory;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class EmployeeDocumentTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $pegawai;

    protected Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
        Storage::fake('local');

        $this->admin = User::factory()->create(['username' => 'admin_kepegawaian']);
        $this->admin->assignRole('Admin Kepegawaian');

        $this->pegawai = User::factory()->create(['username' => 'pegawai_biasa']);
        $this->pegawai->assignRole('Pegawai');

        $this->employee = Employee::create([
            'nip' => '199001012020011001',
            'name' => 'Budi Santoso',
            'employment_status' => 'Aktif',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_upload_and_delete_employee_document(): void
    {
        Livewire::actingAs($this->admin)->test(EmployeeDirectory::class)
            ->call('openDocuments', $this->employee->id)
            ->set('documentType', 'SK')
            ->set('documentNumber', '800/123/2026')
            ->set('documentFile', UploadedFile::fake()->create('sk.pdf', 200, 'application/pdf'))
            ->call('saveDocument')
            ->assertHasNoErrors();

        $document = EmployeeDocument::firstOrFail();
        $path = $document->file->storage_path;
        Storage::disk('local')->assertExists($path);
        $this->assertSame('kepegawaian', $document->file->source_module);
        $this->assertSame('restricted', $document->file->visibility);

        Livewire::actingAs($this->admin)->test(EmployeeDirectory::class)
            ->call('deleteDocument', $document->id);

        $this->assertDatabaseMissing('employee_documents', ['id' => $document->id]);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_modal_dokumen_menampilkan_daftar_dan_form_tambah_hanya_setelah_tombol_ditekan(): void
    {
        $document = $this->createExistingDocument();

        Livewire::actingAs($this->admin)->test(EmployeeDirectory::class)
            ->call('openDocuments', $this->employee->id)
            ->assertSet('showDocumentForm', false)
            ->assertSee($document->document_type)
            ->assertSee($document->document_number)
            ->assertDontSee('Hapus')
            ->assertDontSee('Jenis Dokumen *')
            ->assertSee('Tambah Dokumen')
            ->call('openDocumentForm')
            ->assertSet('showDocumentForm', true)
            ->assertSee('Jenis Dokumen *');
    }

    public function test_admin_dapat_edit_metadata_dokumen_tanpa_mengubah_berkas(): void
    {
        $document = $this->createExistingDocument();
        $fileId = $document->file_id;
        $path = $document->file->storage_path;
        $content = Storage::disk('local')->get($path);

        Livewire::actingAs($this->admin)->test(EmployeeDirectory::class)
            ->call('openDocuments', $this->employee->id)
            ->call('editDocument', $document->id)
            ->assertSet('editingDocumentId', $document->id)
            ->assertSet('documentNumber', '800/123/2026')
            ->set('documentNumber', '800/999/2026')
            ->set('documentDate', '2026-03-01')
            ->call('saveDocument')
            ->assertHasNoErrors();

        $document->refresh();

        $this->assertSame('800/999/2026', $document->document_number);
        $this->assertSame('2026-03-01', $document->document_date->format('Y-m-d'));
        $this->assertSame($fileId, $document->file_id, 'Berkas dokumen lama tidak boleh berubah.');
        $this->assertDatabaseCount('employee_documents', 1);
        $this->assertSame($content, Storage::disk('local')->get($path), 'Isi berkas lama tidak boleh berubah.');
    }

    public function test_pegawai_without_manage_permission_tidak_dapat_membuka_daftar_dokumen(): void
    {
        Livewire::actingAs($this->pegawai)->test(EmployeeDirectory::class)
            ->call('openDocuments', $this->employee->id)
            ->assertForbidden();
    }

    public function test_pegawai_without_manage_permission_cannot_save_document(): void
    {
        Livewire::actingAs($this->pegawai)->test(EmployeeDirectory::class)
            ->call('saveDocument')
            ->assertForbidden();
    }

    private function createExistingDocument(): EmployeeDocument
    {
        $file = app(\App\Domain\Shared\Actions\StoreFile::class)->handle(
            UploadedFile::fake()->create('sk-lama.pdf', 200, 'application/pdf'),
            'employee-documents',
            'kepegawaian',
            null,
            null,
            $this->admin->id,
        );

        return EmployeeDocument::create([
            'employee_id' => $this->employee->id,
            'document_type' => 'SK',
            'document_number' => '800/123/2026',
            'document_date' => '2026-01-15',
            'file_id' => $file->id,
        ]);
    }
}
