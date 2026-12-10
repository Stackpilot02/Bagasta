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

    protected User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::findOrCreate('generator.use', 'web');
        Permission::findOrCreate('generator.manage', 'web');
        Permission::findOrCreate('file.download', 'web');

        $this->user = User::factory()->create(['username' => 'pegawai_user']);
        $this->user->givePermissionTo(['generator.use', 'file.download']);

        $this->manager = User::factory()->create(['username' => 'admin_dokumentasi']);
        $this->manager->givePermissionTo(['generator.use', 'generator.manage', 'file.download']);

        Storage::fake('local');
    }

    public function test_user_can_view_document_center_list(): void
    {
        $file = $this->createTemplateFile('templates/Formulir_Cuti.docx');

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
            ->assertDontSee('Upload Dokumen');
    }

    public function test_user_with_manage_permission_can_upload_new_document_template(): void
    {
        $fakeFile = UploadedFile::fake()->create('Template_Laporan_Kegiatan.docx', 500, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

        Livewire::actingAs($this->manager)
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

    public function test_manager_can_edit_deactivate_and_delete_template(): void
    {
        $file = $this->createTemplateFile('templates/Formulir_Cuti.docx');

        $template = DocumentTemplate::create([
            'code' => 'TPL-CUTI',
            'name' => 'Formulir Permohonan Cuti',
            'document_type' => 'Word',
            'template_file_id' => $file->id,
            'version' => '1.0',
            'is_active' => true,
        ]);
        $originalContent = Storage::disk('local')->get($file->storage_path);

        Livewire::actingAs($this->manager)->test(DocumentCenterIndex::class)
            ->call('openEdit', $template->id)
            ->set('name', 'Formulir Cuti Revisi')
            ->set('version', '1.1')
            ->call('saveDocument')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('document_templates', [
            'id' => $template->id,
            'name' => 'Formulir Cuti Revisi',
            'version' => '1.1',
        ]);
        $this->assertSame($file->id, $template->fresh()->template_file_id);
        $this->assertSame($originalContent, Storage::disk('local')->get($file->storage_path));

        Livewire::actingAs($this->manager)->test(DocumentCenterIndex::class)
            ->call('toggleActive', $template->id);

        $this->assertFalse($template->fresh()->is_active);

        $path = $file->storage_path;

        Livewire::actingAs($this->manager)->test(DocumentCenterIndex::class)
            ->call('deleteTemplate', $template->id);

        $this->assertDatabaseMissing('document_templates', ['id' => $template->id]);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_external_link_template_can_be_saved_without_file(): void
    {
        Livewire::actingAs($this->manager)->test(DocumentCenterIndex::class)
            ->call('openUploadModal')
            ->set('name', 'Panduan BAGASTA')
            ->set('documentType', 'Panduan')
            ->set('version', '1.0')
            ->set('externalUrl', 'https://example.go.id/panduan')
            ->call('saveDocument')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('document_templates', [
            'name' => 'Panduan BAGASTA',
            'external_url' => 'https://example.go.id/panduan',
        ]);
    }

    public function test_download_route_redirects_to_external_url(): void
    {
        $template = DocumentTemplate::create([
            'code' => 'TPL-LINK',
            'name' => 'Panduan BAGASTA',
            'document_type' => 'Panduan',
            'external_url' => 'https://example.go.id/panduan',
            'version' => '1.0',
            'is_active' => true,
        ]);

        $this->actingAs($this->user)
            ->get(route('document-center.download', $template))
            ->assertRedirect('https://example.go.id/panduan');
    }

    private function createTemplateFile(string $path): File
    {
        Storage::disk('local')->put($path, 'dummy');

        return File::create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'original_name' => basename($path),
            'storage_disk' => 'local',
            'storage_path' => $path,
            'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'extension' => 'docx',
            'size_bytes' => 1024,
            'uploaded_by' => $this->manager->id,
        ]);
    }
}
