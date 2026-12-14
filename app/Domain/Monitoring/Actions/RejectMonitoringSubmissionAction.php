<?php

namespace App\Domain\Monitoring\Actions;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Monitoring\Models\MonitoringSubmission;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Menolak usulan JP dengan catatan wajib agar pegawai tahu alasannya.
 */
class RejectMonitoringSubmissionAction
{
    public function execute(MonitoringSubmission $submission, string $note, ?int $reviewerId = null): void
    {
        if (trim($note) === '') {
            throw ValidationException::withMessages([
                'note' => 'Catatan penolakan wajib diisi.',
            ]);
        }

        DB::transaction(function () use ($submission, $note, $reviewerId): void {
            $locked = MonitoringSubmission::query()->lockForUpdate()->findOrFail($submission->id);

            if ($locked->status !== MonitoringSubmission::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'status' => 'Usulan ini sudah diproses.',
                ]);
            }

            $locked->update([
                'status' => MonitoringSubmission::STATUS_REJECTED,
                'reviewed_by' => $reviewerId ?? auth()->id(),
                'reviewed_at' => now(),
                'review_note' => trim($note),
            ]);

            app(AuditLogger::class)->record('monitoring.submission.rejected', $locked);
        });
    }
}
