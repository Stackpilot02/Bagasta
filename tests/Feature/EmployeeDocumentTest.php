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

    public function test_pegawai_without_manage_permission_cannot_save_document(): void
    {
        Livewire::actingAs($this->pegawai)->test(EmployeeDirectory::class)
            ->call('saveDocument')
            ->assertForbidden();
    }
}
