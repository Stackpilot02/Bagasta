<?php

namespace App\Domain\Performance\Services;

use App\Domain\Performance\Models\PerformancePeriodOutput;
use App\Models\User;

/**
 * Pusat aturan akses modul kinerja pegawai:
 * melihat RO periode, mengelola isian, mengekspor, dan menentukan ketua tim efektif.
 */
class PerformanceAccessService
{
    public function canView(User $user, PerformancePeriodOutput $periodOutput): bool
    {
        if ($user->hasPermissionTo('kinerja.view_all')) {
            return true;
        }

        $employeeId = $user->employee_id;

        if ($employeeId === null) {
            return false;
        }

        if ((int) $periodOutput->period?->team_leader_id === (int) $employeeId) {
            return true;
        }

        // PIC berhak melihat RO yang ditugaskan kepadanya.
        return $periodOutput->pic_id !== null
            && (int) $periodOutput->pic_id === (int) $employeeId;
    }

    public function canManageEntries(User $user, ?PerformancePeriodOutput $periodOutput = null): bool
    {
        if ($user->hasPermissionTo('kinerja.manage_entries')) {
            return true;
        }

        return $periodOutput !== null
            && $user->employee_id !== null
            && $periodOutput->pic_id !== null
            && (int) $periodOutput->pic_id === (int) $user->employee_id;
    }

    public function canExport(User $user): bool
    {
        return $user->canAny(['kinerja.export', 'kinerja.manage_entries', 'kinerja.view_all']);
    }

    public function effectiveTeamLeaderId(User $user, ?int $selectedTeamLeaderId): ?int
    {
        if ($user->hasPermissionTo('kinerja.view_all')) {
            return $selectedTeamLeaderId;
        }

        return $user->employee_id;
    }
}
