<?php

namespace App\Policies;

use App\Domain\Performance\Models\PerformanceEvidence;
use App\Models\User;

class PerformanceEvidencePolicy
{
    public function download(User $user, PerformanceEvidence $evidence): bool
    {
        if (! $user->canAny(['kinerja.view_all', 'kinerja.view_own', 'file.download'])) {
            return false;
        }

        if ($user->hasPermissionTo('kinerja.view_all')) {
            return true;
        }

        if ($user->employee_id === null) {
            return false;
        }

        $entry = $evidence->entry()->with('period')->first();

        return $entry?->period !== null
            && (int) $entry->period->team_leader_id === (int) $user->employee_id;
    }
}
