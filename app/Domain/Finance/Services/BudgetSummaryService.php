<?php

namespace App\Domain\Finance\Services;

use App\Domain\Finance\Models\BudgetYear;

class BudgetSummaryService
{
    public function getSummaryForYear(int $year): array
    {
        $budgetYear = BudgetYear::where('year', $year)->firstOrFail();

        $latestRevisionNumber = $budgetYear->revisions()->max('revision_number');
        $totalRevisionDelta = (float) $budgetYear->revisions()->sum('amount_change');

        $currentCeiling = round((float) $budgetYear->initial_ceiling + $totalRevisionDelta, 2);
        $totalRealizations = (float) $budgetYear->realizations()->sum('amount');
        $remainingBudget = round($currentCeiling - $totalRealizations, 2);
        $realizationPercentage = $currentCeiling > 0
            ? round(($totalRealizations / $currentCeiling) * 100, 2)
            : 0.0;

        $activityBreakdown = $budgetYear
            ->allocations()
            ->with('budgetActivity.program', 'budgetAccount')
            ->get()
            ->groupBy('budget_activity_id')
            ->map(function ($allocations) {
                $activity = $allocations->first()->budgetActivity;
                $program = $activity->program;

                return [
                    'program_name' => $program?->name,
                    'program_code' => $program?->code,
                    'activity_name' => $activity->name,
                    'activity_code' => $activity->code,
                    'total_allocation' => round((float) $allocations->sum('amount'), 2),
                    'accounts' => $allocations
                        ->groupBy('budget_account_id')
                        ->map(fn ($group) => [
                            'account_name' => $group->first()->budgetAccount?->name ?? '-',
                            'account_code' => $group->first()->budgetAccount?->code ?? '-',
                            'total' => round((float) $group->sum('amount'), 2),
                        ])
                        ->values()
                        ->all(),
                ];
            })
            ->values()
            ->all();

        $accountBreakdown = $budgetYear
            ->allocations()
            ->with('budgetAccount')
            ->get()
            ->groupBy('budget_account_id')
            ->map(fn ($allocations) => [
                'account_name' => $allocations->first()->budgetAccount?->name ?? '-',
                'account_code' => $allocations->first()->budgetAccount?->code ?? '-',
                'total_allocation' => round((float) $allocations->sum('amount'), 2),
            ])
            ->values()
            ->all();

        return [
            'budget_year' => $budgetYear,
            'initial_ceiling' => (float) $budgetYear->initial_ceiling,
            'latest_revision_number' => $latestRevisionNumber ? (int) $latestRevisionNumber : null,
            'current_ceiling' => $currentCeiling,
            'total_realizations' => $totalRealizations,
            'remaining_budget' => $remainingBudget,
            'realization_percentage' => $realizationPercentage,
            'activity_breakdown' => $activityBreakdown,
            'account_breakdown' => $accountBreakdown,
        ];
    }
}
