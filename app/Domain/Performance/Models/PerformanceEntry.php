<?php

namespace App\Domain\Performance\Models;

use App\Domain\Employee\Models\Employee;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PerformanceEntry extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'follow_up_deadline' => 'date',
            'sort_order' => 'integer',
        ];
    }

    public function period()
    {
        return $this->belongsTo(PerformancePeriod::class, 'performance_period_id');
    }

    public function strategicTarget()
    {
        return $this->belongsTo(StrategicTarget::class);
    }

    public function indicator()
    {
        return $this->belongsTo(PerformanceIndicator::class, 'performance_indicator_id');
    }

    public function pics()
    {
        return $this->belongsToMany(Employee::class, 'performance_entry_pics')
            ->withPivot('created_at');
    }

    public function evidences()
    {
        return $this->hasMany(PerformanceEvidence::class);
    }
}
