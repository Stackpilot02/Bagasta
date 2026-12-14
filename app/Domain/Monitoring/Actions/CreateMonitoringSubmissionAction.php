<?php

namespace App\Domain\Monitoring\Actions;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Monitoring\Models\MonitoringSubmission;
use App\Domain\Shared\Actions\StoreFile;
use App\Domain\Shared\Support\FileSource;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * Menerima usulan JP dari pegawai beserta bukti; usulan berstatus pending
 * sampai diverifikasi pengelola dan belum dihitung ke total JP.
 */
class CreateMonitoringSubmissionAction
{
    public function execute(
        MonitoringItem $item,
        int $employeeId,
        string $title,
        ?string $activityDate,
        float $value,
        ?UploadedFile $file = null,
    ): MonitoringSubmission {
        if (! $item->is_active || ! $item->isNumeric()) {
            throw ValidationException::withMessages([
                'item' => 'Item monitoring ini tidak menerima usulan JP.',
            ]);
        }

        if (trim($title) === '') {
            throw ValidationException::withMessages([
                'title' => 'Nama kegiatan wajib diisi.',
            ]);
        }

        if ($value < 0.01 || $value > 1000) {
            throw ValidationException::withMessages([
                'value' => 'Jumlah JP harus antara 0,01 dan 1.000.',
            ]);
        }

        if ($activityDate !== null && strtotime($activityDate) === false) {
            throw ValidationException::withMessages([
                'activity_date' => 'Tanggal kegiatan tidak valid.',
            ]);
        }

        $fileModel = $file !== null
            ? app(StoreFile::class)->handle(
                $file,
                'monitoring/jp',
                'monitoring',
                FileSource::labelFor('monitoring', 'JP'),
            )
            : null;

        $now = now()->timezone('Asia/Jakarta');

        $submission = MonitoringSubmission::create([
            'monitoring_item_id' => $item->id,
            'employee_id' => $employeeId,
            'period_year' => (int) $now->format('Y'),
            'period_month' => $item->period_type === MonitoringItem::PERIOD_MONTHLY ? (int) $now->format('n') : null,
            'title' => trim($title),
            'activity_date' => $activityDate ?: null,
            'value' => $value,
            'file_id' => $fileModel?->id,
            'status' => MonitoringSubmission::STATUS_PENDING,
        ]);

        app(AuditLogger::class)->record('monitoring.submission.created', $submission);

        return $submission;
    }
}
