<?php

namespace Tests\Feature;

use App\Domain\DocumentGenerator\Models\DocumentTemplate;
use App\Domain\Shared\Models\File;
use App\Livewire\Portal\DocumentCenter\DocumentCenterIndex;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class DocumentCenterTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::findOrCreate('generator.use', 'web');
        Permission::findOrCreate('file.download', 'web');

        $this->user = User::factory()->create(['username' => 'pegawai_user']);
        $this->user->givePermissionTo(['generator.use', 'file.download']);

        Storage::fake('local');
    }

    public function test_user_can_view_document_center_list(): void
    {
        $file = File::create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'original_name' => 'Formulir_Cuti.docx',
            'storage_disk' => 'local',
            'storage_path' => 'templates/Formulir_Cuti.docx',
            'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'extension' => 'docx',
            'size_bytes' => 1024,
            'uploaded_by' => $this->user->id,
        ]);

        DocumentTemplate::create([
            'code' => 'TPL-CUTI',
            'name' => 'Formulir Permohonan Cuti',
            'document_type' => 'Word',
            'template_file_id' => $file->id,
            'version' => '1.0',
            'is_active' => true,
        ]);

        Livewire::actingAs($this->user)
            ->test(DocumentCenterIndex::class)
            ->assertSee('Formulir Permohonan Cuti')
            ->assertSee('TPL-CUTI')
            ->assertSee('Upload Dokumen');
    }

    public function test_user_can_upload_new_document_template(): void
    {
        $fakeFile = UploadedFile::fake()->create('Template_Laporan_Kegiatan.docx', 500, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

        Livewire::actingAs($this->user)
            ->test(DocumentCenterIndex::class)
            ->call('openUploadModal')
            ->assertSet('showUploadModal', true)
            ->set('name', 'Template Laporan Kegiatan')
            ->set('documentType', 'Word')
            ->set('version', '1.0')
            ->set('fileUpload', $fakeFile)
            ->call('saveDocument')
            ->assertSet('showUploadModal', false);

        $this->assertDatabaseHas('document_templates', [
            'name' => 'Template Laporan Kegiatan',
            'document_type' => 'Word',
            'version' => '1.0',
        ]);

        $created = DocumentTemplate::where('name', 'Template Laporan Kegiatan')->first();
        $this->assertNotNull($created);
        $this->assertNotNull($created->templateFile);
        $this->assertEquals('Template_Laporan_Kegiatan.docx', $created->templateFile->original_name);
        Storage::disk('local')->assertExists($created->templateFile->storage_path);
    }
}
