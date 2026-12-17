<?php

namespace App\Policies;

use App\Domain\Performance\Models\PerformanceOutputEntryEvidence;
use App\Models\User;

class PerformanceOutputEntryEvidencePolicy
{
    public function download(User $user, PerformanceOutputEntryEvidence $evidence): bool
    {
        if (! $user->canAny(['kinerja.view_all', 'kinerja.view_own', 'file.download'])) {
            return false;
        }

        $evidence->loadMissing(['entry.periodOutput.period']);
        $periodOutput = $evidence->entry?->periodOutput;

        if (! $periodOutput || ! $periodOutput->period) {
            return false;
        }

        if ($user->hasPermissionTo('kinerja.view_all')) {
            return true;
        }

        if ($user->employee_id === null) {
            return false;
        }

        return (int) $periodOutput->period->team_leader_id === (int) $user->employee_id;
    }
}
