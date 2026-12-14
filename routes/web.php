<?php

use App\Domain\Performance\Models\PerformanceEvidence;
use App\Domain\Performance\Models\PerformanceOutputEntryEvidence;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\FileDownloadController;
use App\Http\Controllers\Portal\DashboardController;
use App\Livewire\Portal\Agenda\AgendaIndex;
use App\Livewire\Portal\Announcement\AnnouncementIndex;
use App\Livewire\Portal\Archive\ArchiveIndex;
use App\Livewire\Portal\Asset\AssetIndex;
use App\Livewire\Portal\Audit\AuditLogIndex;
use App\Livewire\Portal\Correspondence\CorrespondenceIndex;
use App\Livewire\Portal\Documentation\DocumentationIndex;
use App\Livewire\Portal\DocumentCenter\DocumentCenterIndex;
use App\Livewire\Portal\Employee\EmployeeDirectory;
use App\Livewire\Portal\Finance\FinanceDashboard;
use App\Livewire\Portal\Generator\InnovationIndex;
use App\Livewire\Portal\Generator\OvertimeReportGenerator;
use App\Livewire\Portal\Helpdesk\HelpdeskIndex;
use App\Livewire\Portal\Monitoring\MonitoringIndex;
use App\Livewire\Portal\Performance\PerformanceIndex;
use App\Livewire\Portal\PlanningLegal\PlanningLegalIndex;
use App\Livewire\Portal\Search\GlobalSearch;
use App\Livewire\Portal\Supply\SupplyIndex;
use App\Livewire\Portal\System\RolePermissionIndex;
use App\Livewire\Portal\System\SettingsIndex;
use App\Livewire\Portal\System\UserListIndex;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('login', [AuthController::class, 'showLogin'])->name('login');
Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::post('logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('keuangan', FinanceDashboard::class)->middleware('can:keuangan.view')->name('finance.dashboard');
    Route::get('kinerja', PerformanceIndex::class)->name('performance.index');

    Route::get('kepegawaian', EmployeeDirectory::class)->name('employee.directory');
    Route::get('monitoring', MonitoringIndex::class)->middleware('can:monitoring.view')->name('monitoring.index');
    Route::get('bmn', AssetIndex::class)->name('asset.index');
    Route::get('perlengkapan', SupplyIndex::class)->name('supply.index');
    Route::get('perencanaan-hukum', PlanningLegalIndex::class)->name('planning-legal.index');
    Route::get('arsip', ArchiveIndex::class)->name('archive.index');
    Route::get('persuratan', CorrespondenceIndex::class)->name('correspondence.index');

    Route::get('agenda', AgendaIndex::class)->name('agenda.index');
    Route::get('pengumuman', AnnouncementIndex::class)->name('announcement.index');
    Route::get('helpdesk', HelpdeskIndex::class)->name('helpdesk.index');
    Route::get('dokumentasi', DocumentationIndex::class)->name('documentation.index');
    Route::get('pusat-dokumen', DocumentCenterIndex::class)->name('document-center.index');
    Route::get('pusat-dokumen/{template}/download', [FileDownloadController::class, 'documentTemplate'])->name('document-center.download');
    Route::get('generator', InnovationIndex::class)->name('generator.index');
    Route::get('generator/lembur', OvertimeReportGenerator::class)->name('generator.overtime');
    Route::get('search', GlobalSearch::class)->name('search.global');
    Route::get('audit-log', AuditLogIndex::class)->name('audit-log.index');
    Route::get('users', UserListIndex::class)->name('users.index');
    Route::get('roles', RolePermissionIndex::class)->name('roles.index');
    Route::get('settings', SettingsIndex::class)->name('settings.index');

    Route::get('files/{file}/download', [FileDownloadController::class, 'download'])->name('files.download');
    Route::get('files/{file}/preview', [FileDownloadController::class, 'preview'])->name('files.preview');
    Route::get('module-documents/{document}/download', [FileDownloadController::class, 'moduleDocument'])->name('module-documents.download');

    Route::get('bukti-dukung/{evidence}', function (PerformanceEvidence $evidence) {
        abort_unless(auth()->user()->canAny(['kinerja.view_all', 'kinerja.view_own', 'file.download']), 403);

        $entry = $evidence->entry()->with('period')->first();

        if (auth()->user()->hasPermissionTo('kinerja.view_all')) {
            // ok
        } elseif ($entry->period && $entry->period->team_leader_id !== auth()->user()->employee_id) {
            abort(403, 'Anda tidak memiliki akses ke file ini.');
        }

        if (! $evidence->file || ! Storage::disk('local')->exists($evidence->file->storage_path)) {
            abort(404, 'File tidak ditemukan.');
        }

        return Storage::disk('local')->download(
            $evidence->file->storage_path,
            $evidence->file->original_name
        );
    })->name('performance.evidence.download');

    Route::get('bukti-dukung-ro/{evidence}', function (PerformanceOutputEntryEvidence $evidence) {
        abort_unless(auth()->user()->canAny(['kinerja.view_all', 'kinerja.view_own', 'file.download']), 403);

        $evidence->loadMissing(['entry.periodOutput.period', 'file']);
        $periodOutput = $evidence->entry?->periodOutput;

        if (! $periodOutput) {
            abort(403, 'Anda tidak memiliki akses ke file ini.');
        }

        if (! auth()->user()->hasPermissionTo('kinerja.view_all')
            && (int) $periodOutput->period?->team_leader_id !== (int) auth()->user()->employee_id) {
            abort(403, 'Anda tidak memiliki akses ke file ini.');
        }

        if (! $evidence->file || ! Storage::disk($evidence->file->storage_disk)->exists($evidence->file->storage_path)) {
            abort(404, 'File tidak ditemukan.');
        }

        return Storage::disk($evidence->file->storage_disk)->download(
            $evidence->file->storage_path,
            $evidence->file->original_name
        );
    })->name('performance.output-evidence.download');
});
