<?php

namespace App\Domain\Monitoring\Actions;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Monitoring\Models\MonitoringEntry;
use App\Domain\Monitoring\Models\MonitoringSubmission;
use App\Domain\Shared\Models\ModuleDocument;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Menyetujui usulan JP: membuat entri terverifikasi, menandai usulan selesai,
 * dan (bila ada bukti) menyalin bukti menjadi dokumen folder Kompetensi Pegawai.
 */
class ApproveMonitoringSubmissionAction
{
    public function execute(
        MonitoringSubmission $submission,
        float $value,
        ?int $reviewerId = null,
        ?string $note = null,
    ): MonitoringEntry {
        if ($value < 0.01 || $value > 1000) {
            throw ValidationException::withMessages([
                'value' => 'Jumlah JP harus antara 0,01 dan 1.000.',
            ]);
        }

        return DB::transaction(function () use ($submission, $value, $reviewerId, $note): MonitoringEntry {
            // Kunci baris agar klik ganda tidak menghasilkan dua entri/dokumen.
            $locked = MonitoringSubmission::query()->lockForUpdate()->findOrFail($submission->id);

            if ($locked->status !== MonitoringSubmission::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'status' => 'Usulan ini sudah diproses.',
                ]);
            }

            $reviewer = $reviewerId ?? auth()->id();
            $item = $locked->item;

            $entry = MonitoringEntry::create([
                'monitoring_item_id' => $locked->monitoring_item_id,
                'employee_id' => $locked->employee_id,
                'period_year' => $locked->period_year,
                'period_month' => $locked->period_month,
                'title' => $locked->title,
                'value' => $value,
                'source' => 'submission',
                'monitoring_submission_id' => $locked->id,
                'note' => $note,
                'recorded_by' => $reviewer,
            ]);

            $locked->update([
                'status' => MonitoringSubmission::STATUS_APPROVED,
                'reviewed_by' => $reviewer,
                'reviewed_at' => now(),
                'review_note' => $note,
            ]);

            if ($locked->file_id && $item?->source_folder_id) {
                $document = ModuleDocument::create([
                    'module_folder_id' => $item->source_folder_id,
                    'file_id' => $locked->file_id,
                    'title' => $locked->title,
                    'employee_id' => $locked->employee_id,
                    'period_year' => $locked->period_year,
                    'period_month' => $locked->period_month,
                    'created_by' => $reviewer,
                ]);

                // Tautkan entri hasil verifikasi ke dokumen cermin agar edit dokumen tidak membuat entri ganda.
                $entry->update(['module_document_id' => $document->id]);
            }

            app(AuditLogger::class)->record('monitoring.submission.approved', $locked);

            return $entry;
        });
    }
}
