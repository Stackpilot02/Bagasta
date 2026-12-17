<?php

namespace App\Http\Controllers\Portal;

use App\Domain\Agenda\Models\AgendaEvent;
use App\Domain\Announcement\Models\Announcement;
use App\Domain\DocumentGenerator\Models\DocumentTemplate;
use App\Domain\Employee\Models\Employee;
use App\Domain\Finance\Models\BudgetFaImport;
use App\Domain\Finance\Models\BudgetYear;
use App\Domain\Finance\Services\BudgetSummaryService;
use App\Domain\Finance\Services\FaSummaryService;
use App\Domain\Performance\Models\PerformanceEntry;
use App\Domain\Shared\Support\FileSource;
use App\Http\Controllers\Controller;

class DashboardController extends Controller
{
    public function index(BudgetSummaryService $budgetSummaryService, FaSummaryService $faSummaryService)
    {
        $user = auth()->user();
        $now = now()->timezone('Asia/Jakarta');

        $metrics = [
            'employees_active' => Employee::query()
                ->where('is_active', true)
                ->where('nip', '!=', '000000000000000000')
                ->count(),
            'archives_total' => FileSource::archiveFilesQuery($user)->count(),
            'templates_active' => DocumentTemplate::query()->where('is_active', true)->count(),
            'agenda_today' => AgendaEvent::query()
                ->whereDate('starts_at', $now->toDateString())
                ->count(),
            'performance_entries' => PerformanceEntry::query()
                ->whereHas('period', fn ($query) => $query->where('year', (int) $now->format('Y')))
                ->count(),
        ];

        $budgetSummary = null;

        if (BudgetYear::query()->where('year', (int) $now->format('Y'))->exists()) {
            try {
                $budgetSummary = $budgetSummaryService->getSummaryForYear((int) $now->format('Y'));

                $faImport = BudgetFaImport::activeForYear((int) $now->format('Y'));
                if ($faImport) {
                    $budgetSummary = $faSummaryService->applyToSummary($budgetSummary, $faImport);
                }
            } catch (\RuntimeException $exception) {
                report($exception);
                $budgetSummary = null;
            }
        }

        $greetingName = $user->employee?->name ?? $user->username;

        $agendaToday = AgendaEvent::query()
            ->whereDate('starts_at', $now->toDateString())
            ->orderBy('starts_at')
            ->limit(5)
            ->get();

        $announcements = Announcement::query()
            ->where('publish_at', '<=', now())
            ->where(function ($query) {
                $query->whereNull('expires_at')->orWhere('expires_at', '>=', now());
            })
            ->limit(3)
            ->get();

        $ceiling = $budgetSummary['current_ceiling'] ?? 0.0;
        $realization = $budgetSummary['total_realizations'] ?? 0.0;
        $percentage = $budgetSummary['realization_percentage'] ?? 0.0;

        $statusCounts = Employee::query()
            ->selectRaw('UPPER(TRIM(employment_status)) AS employment_status, COUNT(*) AS employee_count')
            ->where('is_active', true)
            ->where('nip', '!=', '000000000000000000')
            ->groupByRaw('UPPER(TRIM(employment_status))')
            ->get()
            ->keyBy('employment_status');

        $employeeComposition = [
            'PNS' => (int) ($statusCounts->get('PNS')?->employee_count ?? 0),
            'PPPK' => (int) ($statusCounts->get('PPPK')?->employee_count ?? 0),
            'CPNS' => (int) ($statusCounts->get('CPNS')?->employee_count ?? 0),
            'Lainnya' => (int) $statusCounts->except(['PNS', 'PPPK', 'CPNS'])->sum('employee_count'),
        ];

        return view('portal.dashboard', [
            'title' => 'Dashboard Eksekutif',
            'user' => $user,
            'now' => $now,
            'metrics' => $metrics,
            'budgetSummary' => $budgetSummary,
            'greetingName' => $greetingName,
            'agendaToday' => $agendaToday,
            'announcements' => $announcements,
            'employeeComposition' => $employeeComposition,
            'ceiling' => $ceiling,
            'realization' => $realization,
            'percentage' => $percentage,
        ]);
    }
}
