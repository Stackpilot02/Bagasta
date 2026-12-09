<?php

namespace App\Console\Commands;

use App\Domain\Archive\Models\Archive;
use App\Domain\Correspondence\Models\BastLetter;
use App\Domain\Correspondence\Models\DutyLetter;
use App\Domain\Correspondence\Models\IncomingLetter;
use App\Domain\Correspondence\Models\OutgoingLetter;
use App\Domain\Correspondence\Models\SkLetter;
use App\Domain\Correspondence\Models\SpdLetter;
use App\Domain\DocumentGenerator\Models\DocumentTemplate;
use App\Domain\Employee\Models\EmployeeDocument;
use App\Domain\Finance\Models\BudgetRevision;
use App\Domain\Performance\Models\PerformanceEvidence;
use App\Domain\PlanningLegal\Models\LegalDocument;
use App\Domain\Shared\Models\File;
use App\Domain\Shared\Models\ModuleDocument;
use App\Domain\Shared\Models\ModuleFolder;
use App\Domain\Shared\Support\FileSource;
use Illuminate\Console\Command;

/**
 * Mengisi metadata asal berkas untuk unggahan lama.
 */
class BackfillFileSources extends Command
{
    protected $signature = 'files:backfill-source';

    protected $description = 'Mengisi asal dan visibilitas berkas lama berdasarkan relasinya';

    private int $count = 0;

    public function handle(): int
    {
        $this->backfillArchives();
        $this->backfillEmployeeDocuments();
        $this->backfillPerformanceEvidences();
        $this->backfillBudgetRevisions();
        $this->backfillLegalDocuments();
        $this->backfillLetters();
        $this->backfillDocumentTemplates();
        $this->backfillModuleDocuments();

        $this->info("{$this->count} berkas diperbarui.");

        return self::SUCCESS;
    }

    private function backfillArchives(): void
    {
        Archive::query()->with(['file', 'category'])->each(function (Archive $archive): void {
            $this->assign($archive->file, 'arsip', $archive->category?->name);
        });
    }

    private function backfillEmployeeDocuments(): void
    {
        EmployeeDocument::query()->with('file')->each(function (EmployeeDocument $document): void {
            $this->assign($document->file, 'kepegawaian', 'Dokumen Pegawai');
        });
    }

    private function backfillPerformanceEvidences(): void
    {
        PerformanceEvidence::query()->with('file')->each(function (PerformanceEvidence $evidence): void {
            $this->assign($evidence->file, 'kinerja', 'Bukti Dukung');
        });
    }

    private function backfillBudgetRevisions(): void
    {
        BudgetRevision::query()->with('documentFile')->each(function (BudgetRevision $revision): void {
            $this->assign($revision->documentFile, 'keuangan', 'Revisi Anggaran');
        });
    }

    private function backfillLegalDocuments(): void
    {
        LegalDocument::query()->with('file')->each(function (LegalDocument $document): void {
            $this->assign($document->file, 'perencanaan_hukum', 'Dokumen Hukum');
        });
    }

    private function backfillLetters(): void
    {
        IncomingLetter::query()->with('file')->each(fn (IncomingLetter $letter) => $this->assign($letter->file, 'persuratan', 'Surat Masuk'));
        OutgoingLetter::query()->with('file')->each(fn (OutgoingLetter $letter) => $this->assign($letter->file, 'persuratan', 'Surat Keluar'));
        SkLetter::query()->with('file')->each(fn (SkLetter $letter) => $this->assign($letter->file, 'persuratan', 'Surat Keputusan'));
        BastLetter::query()->with('file')->each(fn (BastLetter $letter) => $this->assign($letter->file, 'persuratan', 'BAST'));
        SpdLetter::query()->with('file')->each(fn (SpdLetter $letter) => $this->assign($letter->file, 'persuratan', 'SPD'));
        DutyLetter::query()->with('file')->each(fn (DutyLetter $letter) => $this->assign($letter->file, 'persuratan', 'Surat Tugas'));
    }

    private function backfillDocumentTemplates(): void
    {
        DocumentTemplate::query()->with('templateFile')->each(function (DocumentTemplate $template): void {
            $this->assign($template->templateFile, 'pusat-dokumen', 'Template');
        });
    }

    private function backfillModuleDocuments(): void
    {
        ModuleDocument::query()->with(['file', 'folder'])->each(function (ModuleDocument $document): void {
            $moduleKey = $document->folder?->module_key;

            if (! $moduleKey || ! ModuleFolder::isValidModule($moduleKey)) {
                $moduleKey = 'lainnya';
            }

            $this->assign($document->file, $moduleKey, $this->folderPath($document->folder));
        });
    }

    private function assign(?File $file, string $module, ?string $detail = null): void
    {
        if (! $file || $file->source_module !== null) {
            return;
        }

        $file->update([
            'source_module' => $module,
            'source_label' => FileSource::labelFor($module, $detail),
            'visibility' => FileSource::visibilityFor($module),
        ]);

        $this->count++;
    }

    private function folderPath(?ModuleFolder $folder): ?string
    {
        if (! $folder) {
            return null;
        }

        $names = [];
        $cursor = $folder;
        $guard = 0;

        while ($cursor && $guard < 20) {
            array_unshift($names, $cursor->name);
            $cursor = $cursor->parent_id ? ModuleFolder::find($cursor->parent_id) : null;
            $guard++;
        }

        return implode(' / ', $names);
    }
}
