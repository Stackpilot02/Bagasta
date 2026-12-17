<?php

namespace Tests\Feature;

use App\Domain\Correspondence\Actions\SaveLetterAction;
use App\Domain\Correspondence\Models\IncomingLetter;
use App\Domain\Correspondence\Models\OutgoingLetter;
use App\Domain\Correspondence\Services\LetterNumberGenerator;
use App\Domain\Shared\Models\File;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class CorrespondenceActionsTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (['persuratan.view', 'persuratan.manage', 'file.download'] as $permission) {
            Permission::findOrCreate($permission, 'web');
        }
        Storage::fake('local');

        $this->user = User::factory()->create(['username' => 'surat_admin']);
        $this->user->givePermissionTo(['persuratan.view', 'persuratan.manage', 'file.download']);
    }

    public function test_letter_number_generator_menghasilkan_nomor_sesuai_jenis(): void
    {
        $generator = app(LetterNumberGenerator::class);

        $this->assertSame('B-0001/1221/KU.320/2026', $generator->preview('outgoing', '2026-07-01', 'KU.320'));
        $this->assertSame('B-0001/1221/KU.320/2026', $generator->preview('outgoing', '2026-07-01', null));
        $this->assertSame('001 Tahun 2026', $generator->preview('sk', '2026-07-01', 'KU.320'));
        $this->assertSame('001/1221/SPD/07/2026', $generator->preview('spd', '2026-07-01', 'KU.320'));
        $this->assertSame('001/1221/07/2026', $generator->preview('duty', '2026-07-01', 'KU.320'));
        $this->assertNull($generator->preview('incoming', '2026-07-01', 'KU.320'));
        $this->assertNull($generator->preview('bast', '2026-07-01', 'KU.320'));

        OutgoingLetter::create([
            'letter_number' => 'B-0001/1221/KU.320/2026',
            'letter_date' => '2026-01-10',
            'recipient' => 'PPK',
            'subject' => 'Surat sebelumnya',
        ]);
        OutgoingLetter::create([
            'letter_number' => 'B-0001/1221/KU.320/2025',
            'letter_date' => '2025-01-10',
            'recipient' => 'PPK',
            'subject' => 'Surat tahun lalu',
        ]);

        $this->assertSame('B-0002/1221/KU.320/2026', $generator->preview('outgoing', '2026-07-01', 'KU.320'));
    }

    public function test_save_letter_action_membuat_surat_dengan_berkas_dan_url(): void
    {
        $action = app(SaveLetterAction::class);
        $file = UploadedFile::fake()->create('masuk.pdf', 10, 'application/pdf');

        $letter = $action->execute('incoming', [
            'letter_number' => '400.12/702/2026',
            'letter_date' => '2026-05-11',
            'received_date' => '2026-05-12',
            'sender' => 'Dinas Kependudukan',
            'subject' => 'Penyampaian Data Agregat',
            'external_url' => 'https://example.test/surat-masuk',
        ], $file, null, $this->user->id);

        $this->assertInstanceOf(IncomingLetter::class, $letter);
        $this->assertSame('400.12/702/2026', $letter->letter_number);
        $this->assertSame('2026-05-11', $letter->letter_date->format('Y-m-d'));
        $this->assertSame('2026-05-12', $letter->received_date->format('Y-m-d'));
        $this->assertSame('Dinas Kependudukan', $letter->sender);
        $this->assertNotNull($letter->file_id);

        $stored = File::findOrFail($letter->file_id);
        $this->assertSame('masuk.pdf', $stored->original_name);
        $this->assertSame('persuratan', $stored->source_module);
        $this->assertSame('internal', $stored->visibility);
        $this->assertSame('https://example.test/surat-masuk', $stored->external_url);
        $this->assertSame($this->user->id, $stored->uploaded_by);
        Storage::disk('local')->assertExists($stored->storage_path);
    }

    public function test_save_letter_action_memperbarui_surat_tanpa_mengganti_berkas(): void
    {
        $action = app(SaveLetterAction::class);
        $file = UploadedFile::fake()->create('lama.pdf', 10, 'application/pdf');

        $letter = $action->execute('incoming', [
            'letter_number' => '400.12/702/2026',
            'letter_date' => '2026-05-11',
            'received_date' => '2026-05-11',
            'sender' => 'Dinas Kependudukan',
            'subject' => 'Subjek lama',
            'external_url' => 'https://example.test/lama',
        ], $file, null, $this->user->id);

        $oldFileId = $letter->file_id;

        $updated = $action->execute('incoming', [
            'letter_number' => '400.12/999/2026',
            'letter_date' => '2026-05-20',
            'received_date' => '2026-05-20',
            'sender' => 'Dinas Kependudukan',
            'subject' => 'Subjek baru',
            'external_url' => 'https://example.test/baru',
        ], null, $letter->id, $this->user->id);

        $this->assertSame($letter->id, $updated->id);
        $this->assertSame('400.12/999/2026', $updated->letter_number);
        $this->assertSame('2026-05-20', $updated->letter_date->format('Y-m-d'));
        $this->assertSame('Subjek baru', $updated->subject);
        $this->assertSame($oldFileId, $updated->file_id);
        $this->assertSame(1, File::count());
        $this->assertSame('https://example.test/baru', File::findOrFail($oldFileId)->external_url);
    }

    public function test_save_letter_action_memperbarui_surat_dengan_berkas_baru(): void
    {
        $action = app(SaveLetterAction::class);

        $letter = $action->execute('outgoing', [
            'letter_number' => 'B-0001/1221/KU.320/2026',
            'letter_date' => '2026-06-17',
            'recipient' => 'PPK',
            'subject' => 'Pembayaran Belanja ATK',
        ], UploadedFile::fake()->create('keluar-lama.pdf', 10, 'application/pdf'), null, $this->user->id);

        $oldFileId = $letter->file_id;

        $updated = $action->execute('outgoing', [
            'letter_number' => 'B-0002/1221/KU.320/2026',
            'letter_date' => '2026-06-18',
            'recipient' => 'PPK',
            'subject' => 'Pembayaran Belanja ATK Revisi',
        ], UploadedFile::fake()->create('keluar-baru.pdf', 10, 'application/pdf'), $letter->id, $this->user->id);

        $this->assertNotSame($oldFileId, $updated->file_id);
        $this->assertSame('keluar-baru.pdf', File::findOrFail($updated->file_id)->original_name);
    }

    public function test_save_letter_action_menolak_jenis_tidak_dikenal(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        app(SaveLetterAction::class)->execute('jenis_aneh', [
            'letter_number' => 'X-001',
            'letter_date' => '2026-05-11',
            'subject' => 'Tidak dikenal',
        ]);
    }
}
