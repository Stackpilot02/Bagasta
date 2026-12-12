<?php

namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\Team;
use App\Domain\Performance\Actions\ExportPerformanceOutputWordAction;
use App\Domain\Performance\Actions\ExportPerformanceOutputZipAction;
use App\Domain\Performance\Actions\SavePerformanceOutputEntryAction;
use App\Domain\Performance\Models\PerformanceIndicator;
use App\Domain\Performance\Models\PerformanceOutput;
use App\Domain\Performance\Models\PerformanceOutputEntry;
use App\Domain\Performance\Models\PerformancePeriod;
use App\Domain\Performance\Models\PerformancePeriodOutput;
use App\Domain\Performance\Models\StrategicTarget;
use App\Domain\Shared\Models\File;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;
use ZipArchive;

class PerformanceOutputExportTest extends TestCase
{
    use RefreshDatabase;

    private PerformancePeriodOutput $periodOutput;

    private PerformanceOutputEntry $activity1;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $team = Team::create(['code' => 'TIM1', 'name' => 'Tim Satu', 'is_active' => true]);
        $leader = Employee::create([
            'nip' => '199001012020011001',
            'name' => 'Budi Santoso',
            'team_id' => $team->id,
            'employment_status' => 'Aktif',
            'is_active' => true,
        ]);
        $this->user = User::unguarded(fn () => User::create([
            'name' => 'Budi Santoso',
            'username' => 'budi-ekspor',
            'email' => 'budi-ekspor@example.test',
            'password' => bcrypt('password'),
            'employee_id' => $leader->id,
            'is_active' => true,
        ]));
        $target = StrategicTarget::create(['year' => 2026, 'code' => 'SS-01', 'name' => 'Sasaran', 'is_active' => true]);
        $indicator = PerformanceIndicator::create([
            'strategic_target_id' => $target->id,
            'year' => 2026,
            'code' => 'IKU-01',
            'name' => 'Indikator',
            'is_active' => true,
        ]);
        $output = PerformanceOutput::create([
            'performance_indicator_id' => $indicator->id,
            'code' => 'RO-01',
            'name' => 'Rincian Output Satu',
            'is_active' => true,
        ]);
        $period = PerformancePeriod::create(['year' => 2026, 'quarter' => 4, 'team_leader_id' => $leader->id]);
        $this->periodOutput = PerformancePeriodOutput::create([
            'performance_period_id' => $period->id,
            'performance_output_id' => $output->id,
            'pic_id' => $leader->id,
            'follow_up_deadline' => '2026-12-31',
        ]);

        $this->activity1 = app(SavePerformanceOutputEntryAction::class)->execute(
            $this->periodOutput,
            PerformanceOutputEntry::TYPE_ACTIVITY,
            'Kegiatan pertama yang diekspor.',
            [],
            $this->user->id,
        );
        app(SavePerformanceOutputEntryAction::class)->execute(
            $this->periodOutput,
            PerformanceOutputEntry::TYPE_ACTIVITY,
            'Kegiatan kedua yang diekspor.',
            [],
            $this->user->id,
        );
        app(SavePerformanceOutputEntryAction::class)->execute(
            $this->periodOutput,
            PerformanceOutputEntry::TYPE_OBSTACLE,
            'Kendala rahasia tidak boleh ikut.',
            [],
            $this->user->id,
        );

        $this->attachEvidence($this->activity1, 'foto.png', 'png', 'performance-evidence/foto.png');
        $this->attachEvidence($this->activity1, 'dokumen.pdf', 'pdf', 'performance-evidence/dokumen.pdf');
        $this->attachEvidence($this->activity1, 'hilang.png', 'png', 'performance-evidence/hilang.png', false);
        $this->activity1->evidences()->create([
            'external_url' => 'https://example.test/bukti-lama',
            'title' => 'Bukti tautan',
            'sort_order' => 10,
        ]);
    }

    private function attachEvidence(PerformanceOutputEntry $entry, string $name, string $extension, string $path, bool $writeFile = true): void
    {
        if ($writeFile) {
            $contents = $extension === 'png'
                ? base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==')
                : '%PDF-1.4 bukti';
            Storage::disk('local')->put($path, $contents);
        }

        $file = File::create([
            'uuid' => (string) Str::uuid(),
            'original_name' => $name,
            'storage_disk' => 'local',
            'storage_path' => $path,
            'mime_type' => $extension === 'png' ? 'image/png' : 'application/pdf',
            'extension' => $extension,
            'size_bytes' => 100,
            'uploaded_by' => $this->user->id,
            'source_module' => 'kinerja',
            'source_label' => 'Bukti Dukung',
            'visibility' => 'internal',
        ]);

        $entry->evidences()->create([
            'file_id' => $file->id,
            'title' => $name,
            'sort_order' => 1,
        ]);
    }

    public function test_word_export_contains_only_the_selected_ro_and_type(): void
    {
        $path = app(ExportPerformanceOutputWordAction::class)->execute([
            'period_output_id' => $this->periodOutput->id,
            'type' => PerformanceOutputEntry::TYPE_ACTIVITY,
        ]);

        $this->assertSame('Kinerja_2026_TW4_RO-01_activity.docx', basename($path));

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path));
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        $this->assertStringContainsString('LEMBAR KERJA KINERJA PER RINCIAN OUTPUT', $xml);
        $this->assertStringContainsString('A. IDENTITAS KINERJA', $xml);
        $this->assertStringContainsString('B. URAIAN ISIAN DAN BUKTI DUKUNG', $xml);
        $this->assertStringContainsString('Ketua Tim,', $xml);
        $this->assertStringContainsString('NIP. 199001012020011001', $xml);
        $this->assertStringContainsString('Kegiatan pertama yang diekspor.', $xml);
        $this->assertStringContainsString('Kegiatan kedua yang diekspor.', $xml);
        $this->assertStringContainsString('https://example.test/bukti-lama', $xml);
        $this->assertStringNotContainsString('Kendala rahasia tidak boleh ikut.', $xml);
        $this->assertStringContainsString('<w:tbl', $xml);
        $firstEntryPosition = strpos($xml, 'Kegiatan pertama yang diekspor.');
        $imagePosition = strpos($xml, '<w:pict');
        $secondEntryPosition = strpos($xml, 'Kegiatan kedua yang diekspor.');
        $this->assertLessThan($imagePosition, $firstEntryPosition);
        $this->assertLessThan($secondEntryPosition, $imagePosition);
        $this->assertStringNotContainsString('LAMPIRAN GAMBAR', $xml);

        @unlink($path);
    }

    public function test_word_export_embeds_evidence_image_instead_of_linking_missing_file(): void
    {
        $path = app(ExportPerformanceOutputWordAction::class)->execute([
            'period_output_id' => $this->periodOutput->id,
            'type' => PerformanceOutputEntry::TYPE_ACTIVITY,
        ]);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path));

        $media = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (str_starts_with($name, 'word/media/') && str_ends_with($name, '.png')) {
                $media[$name] = strlen((string) $zip->getFromName($name));
            }
        }
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        $this->assertNotEmpty($media, 'DOCX harus memuat berkas gambar di word/media.');
        $this->assertGreaterThan(50, max($media), 'Gambar yang disematkan tidak boleh kosong.');
        $this->assertMatchesRegularExpression('/<v:imagedata[^>]+r:id="rId\d+"/', $xml);

        @unlink($path);
    }

    public function test_word_export_limits_evidence_image_without_distorting_aspect_ratio(): void
    {
        $image = imagecreatetruecolor(1600, 1200);
        ob_start();
        imagepng($image);
        $contents = ob_get_clean();
        imagedestroy($image);
        Storage::disk('local')->put('performance-evidence/foto.png', $contents);

        $path = app(ExportPerformanceOutputWordAction::class)->execute([
            'period_output_id' => $this->periodOutput->id,
            'type' => PerformanceOutputEntry::TYPE_ACTIVITY,
        ]);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path));
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        preg_match('/<v:shape[^>]+style="([^"]+)"/', $xml, $shape);
        preg_match('/width:([0-9.]+)pt;\s*height:([0-9.]+)pt/', $shape[1] ?? '', $dimensions);

        $this->assertSame(300.0, (float) ($dimensions[1] ?? 0));
        $this->assertSame(225.0, (float) ($dimensions[2] ?? 0));

        @unlink($path);
    }

    public function test_word_export_aligns_identity_metadata_with_tab_stops(): void
    {
        $path = app(ExportPerformanceOutputWordAction::class)->execute([
            'period_output_id' => $this->periodOutput->id,
            'type' => PerformanceOutputEntry::TYPE_ACTIVITY,
        ]);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path));
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        $this->assertStringContainsString('<w:tbl', $xml);
        $this->assertGreaterThanOrEqual(8, substr_count($xml, '<w:tc>'));
        $this->assertStringContainsString('<w:t xml:space="preserve">Tahun</w:t>', $xml);
        $this->assertStringContainsString('<w:t xml:space="preserve">2026</w:t>', $xml);
        $this->assertStringNotContainsString('Tahun: 2026', $xml);

        @unlink($path);
    }

    public function test_zip_export_contains_word_and_only_selected_ro_type_evidence(): void
    {
        $path = app(ExportPerformanceOutputZipAction::class)->execute([
            'period_output_id' => $this->periodOutput->id,
            'type' => PerformanceOutputEntry::TYPE_ACTIVITY,
        ]);

        $this->assertSame('Kinerja_2026_TW4_RO-01_activity.zip', basename($path));

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path));
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $names[] = $zip->getNameIndex($i);
        }
        $zip->close();

        $this->assertContains('Kinerja_2026_TW4_RO-01_activity.docx', $names);
        $this->assertContains('bukti_dukung/foto.png', $names);
        $this->assertContains('bukti_dukung/dokumen.pdf', $names);
        $this->assertNotContains('bukti_dukung/hilang.png', $names);

        @unlink($path);
    }

    public function test_export_rejects_unknown_type_and_missing_period_output(): void
    {
        $this->expectException(InvalidArgumentException::class);
        app(ExportPerformanceOutputWordAction::class)->execute([
            'period_output_id' => $this->periodOutput->id,
            'type' => 'unknown',
        ]);
    }

    public function test_export_rejects_missing_period_output(): void
    {
        $this->expectException(InvalidArgumentException::class);
        app(ExportPerformanceOutputZipAction::class)->execute([
            'period_output_id' => 999999,
            'type' => PerformanceOutputEntry::TYPE_ACTIVITY,
        ]);
    }
}
