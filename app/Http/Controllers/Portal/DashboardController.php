<?php

namespace App\Http\Controllers\Portal;

use App\Domain\Agenda\Models\AgendaEvent;
use App\Domain\Archive\Models\Archive;
use App\Domain\DocumentGenerator\Models\DocumentTemplate;
use App\Domain\Employee\Models\Employee;
use App\Domain\Finance\Models\BudgetYear;
use App\Domain\Finance\Services\BudgetSummaryService;
use App\Domain\Performance\Models\PerformanceEntry;
use App\Http\Controllers\Controller;

class DashboardController extends Controller
{
    public function index(BudgetSummaryService $budgetSummaryService)
    {
        $user = auth()->user();
        $year = (int) now()->timezone('Asia/Jakarta')->format('Y');

        $metrics = [
            'employees_active' => Employee::query()
                ->where('is_active', true)
                ->where('nip', '!=', '000000000000000000')
                ->count(),
            'archives_total' => Archive::query()->count(),
            'templates_active' => DocumentTemplate::query()->where('is_active', true)->count(),
            'agenda_today' => AgendaEvent::query()
                ->whereDate('starts_at', now()->timezone('Asia/Jakarta')->toDateString())
                ->count(),
            'performance_entries' => PerformanceEntry::query()
                ->whereHas('period', fn ($query) => $query->where('year', $year))
                ->count(),
        ];

        $budgetSummary = null;

        if (BudgetYear::query()->where('year', $year)->exists()) {
            try {
                $budgetSummary = $budgetSummaryService->getSummaryForYear($year);
            } catch (\RuntimeException $exception) {
                report($exception);
                $budgetSummary = null;
            }
        }

        return view('portal.dashboard', [
            'title' => 'Dashboard Eksekutif',
            'user' => $user,
            'now' => now()->timezone('Asia/Jakarta'),
            'metrics' => $metrics,
            'budgetSummary' => $budgetSummary,
        ]);
    }
}
