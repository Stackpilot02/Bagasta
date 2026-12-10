<?php

namespace Tests\Feature;

use App\Domain\PlanningLegal\Models\LegalDocument;
use App\Livewire\Portal\PlanningLegal\PlanningLegalIndex;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PlanningLegalTest extends TestCase
{
    use RefreshDatabase;

    protected User $manager;

    protected User $viewer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
        Storage::fake('local');

        $this->manager = User::factory()->create(['username' => 'admin_perencanaan']);
        $this->manager->assignRole('Admin Perencanaan & Hukum');

        $this->viewer = User::factory()->create(['username' => 'pegawai_viewer']);
        $this->viewer->assignRole('Pimpinan');
    }

    public function test_manager_can_create_update_and_delete_legal_document(): void
    {
        Livewire::actingAs($this->manager)->test(PlanningLegalIndex::class)
            ->call('openCreate')
            ->set('category', 'SOP')
            ->set('title', 'SOP Tata Kelola Portal')
            ->set('isActive', true)
            ->set('documentFile', UploadedFile::fake()->create('sop.pdf', 200, 'application/pdf'))
            ->call('save')
            ->assertHasNoErrors();

        $document = LegalDocument::firstOrFail();
        $path = $document->file->storage_path;
        $originalContent = Storage::disk('local')->get($path);
        Storage::disk('local')->assertExists($path);

        $fileId = $document->file_id;
        Livewire::actingAs($this->manager)->test(PlanningLegalIndex::class)
            ->call('openEdit', $document->id)
            ->set('title', 'SOP Tata Kelola Portal Revisi')
            ->set('number', 'SOP/02/2026')
            ->set('issuedDate', '2026-02-01')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('legal_documents', [
            'id' => $document->id,
            'title' => 'SOP Tata Kelola Portal Revisi',
            'number' => 'SOP/02/2026',
        ]);
        $this->assertSame($fileId, $document->fresh()->file_id, 'Edit metadata tidak boleh mengganti berkas.');
        $this->assertSame($originalContent, Storage::disk('local')->get($path));

        Livewire::actingAs($this->manager)->test(PlanningLegalIndex::class)
            ->call('openEdit', $document->id)
            ->set('documentFile', UploadedFile::fake()->create('sop-revisi.pdf', 200, 'application/pdf'))
            ->call('save')
            ->assertHasNoErrors();

        Storage::disk('local')->assertMissing($path);
        Storage::disk('local')->assertExists($document->fresh()->file->storage_path);

        Livewire::actingAs($this->manager)->test(PlanningLegalIndex::class)
            ->call('toggleActive', $document->id);

        $this->assertFalse($document->fresh()->is_active);

        $path = $document->fresh()->file->storage_path;

        Livewire::actingAs($this->manager)->test(PlanningLegalIndex::class)
            ->call('delete', $document->id);

        $this->assertDatabaseMissing('legal_documents', ['id' => $document->id]);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_view_only_user_cannot_create_document(): void
    {
        Livewire::actingAs($this->viewer)->test(PlanningLegalIndex::class)
            ->call('openCreate')
            ->assertForbidden();
    }
}
