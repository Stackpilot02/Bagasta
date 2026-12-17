<?php

namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Monitoring\Models\MonitoringEntry;
use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Shared\Actions\SaveModuleDocumentAction;
use App\Domain\Shared\Models\File;
use App\Domain\Shared\Models\ModuleDocument;
use App\Domain\Shared\Models\ModuleFolder;
use App\Domain\Shared\Support\FileSource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class SaveModuleDocumentActionTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected ModuleFolder $folder;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->user = User::factory()->create(['username' => 'petugas_folder']);
        $this->folder = ModuleFolder::create([
            'module_key' => 'kepegawaian',
            'name' => 'Dokumen Pegawai',
            'created_by' => $this->user->id,
        ]);
    }

    public function test_action_menyimpan_dokumen_tunggal(): void
    {
        $document = app(SaveModuleDocumentAction::class)->execute([
            'module_key' => 'kepegawaian',
            'module_folder_id' => $this->folder->id,
            'title' => '',
            'description' => 'Deskripsi dokumen',
            'external_url' => null,
            'files' => [UploadedFile::fake()->create('Risalah Rapat.pdf', 100, 'application/pdf')],
            'tags' => [],
            'jp_values' => [],
            'created_by' => $this->user->id,
        ]);

        $this->assertSame($this->folder->id, $document->module_folder_id);
        $this->assertSame('Risalah Rapat', $document->title);
        $this->assertSame('Deskripsi dokumen', $document->description);
        $this->assertSame($this->user->id, $document->created_by);
        $this->assertNotNull($document->file_id);

        $file = File::findOrFail($document->file_id);
        $this->assertSame('Risalah Rapat.pdf', $file->original_name);
        $this->assertSame('kepegawaian', $file->source_module);
        $this->assertSame(FileSource::labelFor('kepegawaian', 'Dokumen Pegawai'), $file->source_label);
        Storage::disk('local')->assertExists($file->storage_path);
    }

    public function test_action_menyimpan_banyak_berkas_dan_entri_jp(): void
    {
        $employee = Employee::create([
            'nip' => '199001012020011001',
            'name' => 'Pegawai Terdaftar',
            'employment_status' => 'PNS',
            'is_active' => true,
        ]);
        $item = MonitoringItem::create([
            'name' => 'JP Tahunan',
            'slug' => 'jp-tahunan',
            'type' => MonitoringItem::TYPE_NUMERIC,
            'period_type' => MonitoringItem::PERIOD_YEARLY,
            'target_value' => 20,
            'unit_label' => 'JP',
            'source_module_key' => 'kepegawaian',
            'source_folder_id' => $this->folder->id,
            'is_active' => true,
        ]);

        $documents = [];
        // Action mengembalikan dokumen terakhir pada mode multi-berkas; ambil semua dari DB.
        app(SaveModuleDocumentAction::class)->execute([
            'module_key' => 'kepegawaian',
            'module_folder_id' => $this->folder->id,
            'title' => 'Judul Diabaikan',
            'description' => 'Dua sertifikat',
            'external_url' => null,
            'files' => [
                UploadedFile::fake()->create('Sertifikat A.pdf', 100, 'application/pdf'),
                UploadedFile::fake()->create('Sertifikat B.pdf', 100, 'application/pdf'),
            ],
            'tags' => [
                'employee_id' => $employee->id,
                'period_year' => 2026,
                'period_month' => null,
            ],
            'jp_values' => [$item->id => '8'],
            'created_by' => $this->user->id,
        ]);

        $documents = ModuleDocument::orderBy('id')->get();
        $this->assertCount(2, $documents);
        $this->assertSame(['Sertifikat A', 'Sertifikat B'], $documents->pluck('title')->all());
        $this->assertSame([$employee->id, $employee->id], $documents->pluck('employee_id')->all());
        $this->assertSame([2026, 2026], $documents->pluck('period_year')->all());

        $this->assertSame(2, MonitoringEntry::count());
        foreach ($documents as $document) {
            $entry = MonitoringEntry::where('module_document_id', $document->id)->firstOrFail();
            $this->assertSame($item->id, $entry->monitoring_item_id);
            $this->assertSame('document', $entry->source);
            $this->assertSame('8.00', $entry->value);
            $this->assertSame($employee->id, $entry->employee_id);
            $this->assertSame(2026, (int) $entry->period_year);
            $this->assertSame($document->title, $entry->title);
        }
    }

    public function test_action_memperbarui_dokumen_dan_mengganti_berkas(): void
    {
        $document = app(SaveModuleDocumentAction::class)->execute([
            'module_key' => 'kepegawaian',
            'module_folder_id' => $this->folder->id,
            'title' => 'Dokumen Awal',
            'description' => null,
            'external_url' => null,
            'files' => [UploadedFile::fake()->create('lama.pdf', 100, 'application/pdf')],
            'tags' => [],
            'jp_values' => [],
            'created_by' => $this->user->id,
        ]);

        $oldFile = File::findOrFail($document->file_id);
        $oldPath = $oldFile->storage_path;

        $updated = app(SaveModuleDocumentAction::class)->execute([
            'module_key' => 'kepegawaian',
            'module_folder_id' => $this->folder->id,
            'title' => 'Dokumen Baru',
            'description' => 'Deskripsi baru',
            'external_url' => 'https://example.test/baru',
            'files' => [UploadedFile::fake()->create('baru.pdf', 100, 'application/pdf')],
            'tags' => [],
            'jp_values' => [],
            'created_by' => $this->user->id,
        ], $document->id);

        $this->assertSame($document->id, $updated->id);
        $this->assertSame('Dokumen Baru', $updated->title);
        $this->assertSame('Deskripsi baru', $updated->description);
        $this->assertNotSame($oldFile->id, $updated->file_id);

        $newFile = File::findOrFail($updated->file_id);
        $this->assertSame('baru.pdf', $newFile->original_name);
        $this->assertSame('https://example.test/baru', $newFile->external_url);
        Storage::disk('local')->assertExists($newFile->storage_path);
        Storage::disk('local')->assertMissing($oldPath);
        $this->assertDatabaseMissing('files', ['id' => $oldFile->id]);
    }

    public function test_action_rollback_dan_bersihkan_berkas_bila_gagal(): void
    {
        $created = 0;
        File::creating(function () use (&$created) {
            $created++;
            if ($created === 2) {
                throw new RuntimeException('Gagal membuat metadata berkas kedua');
            }
        });

        try {
            $this->expectException(RuntimeException::class);

            app(SaveModuleDocumentAction::class)->execute([
                'module_key' => 'kepegawaian',
                'module_folder_id' => $this->folder->id,
                'title' => '',
                'description' => null,
                'external_url' => null,
                'files' => [
                    UploadedFile::fake()->create('pertama.pdf', 100, 'application/pdf'),
                    UploadedFile::fake()->create('kedua.pdf', 100, 'application/pdf'),
                ],
                'tags' => [],
                'jp_values' => [],
                'created_by' => $this->user->id,
            ]);
        } finally {
            File::flushEventListeners();

            $this->assertSame(0, ModuleDocument::count());
            $this->assertSame(0, File::count());
            $this->assertSame([], Storage::disk('local')->allFiles());
        }
    }
}
