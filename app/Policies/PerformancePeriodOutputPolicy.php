<?php

namespace App\Policies;

use App\Domain\Performance\Models\PerformancePeriodOutput;
use App\Domain\Performance\Services\PerformanceAccessService;
use App\Models\User;

class PerformancePeriodOutputPolicy
{
    public function __construct(private readonly PerformanceAccessService $access)
    {
    }

    public function view(User $user, PerformancePeriodOutput $periodOutput): bool
    {
        return $this->access->canView($user, $periodOutput);
    }

    public function manageEntries(User $user, PerformancePeriodOutput $periodOutput): bool
    {
        return $this->access->canManageEntries($user, $periodOutput);
    }
}
