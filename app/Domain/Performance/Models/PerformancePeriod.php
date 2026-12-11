<?php

namespace App\Domain\Performance\Models;

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\Team;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PerformancePeriod extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'quarter' => 'integer',
        ];
    }

    public function teamLeader()
    {
        return $this->belongsTo(Employee::class, 'team_leader_id');
    }

    public function team()
    {
        return $this->belongsTo(Team::class);
    }

    public function entries()
    {
        return $this->hasMany(PerformanceEntry::class);
    }

    public function periodOutputs()
    {
        return $this->hasMany(PerformancePeriodOutput::class, 'performance_period_id');
    }
}
