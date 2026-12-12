<?php

namespace App\Domain\Performance\Models;

use App\Domain\Employee\Models\Employee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Penugasan satu RO pada periode kerja tertentu.
 * Satu RO-periode memiliki tepat satu PIC dan satu batas waktu tindak lanjut.
 */
class PerformancePeriodOutput extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'follow_up_deadline' => 'date',
            'sort_order' => 'integer',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(PerformancePeriod::class, 'performance_period_id');
    }

    public function output(): BelongsTo
    {
        return $this->belongsTo(PerformanceOutput::class, 'performance_output_id');
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'pic_id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(PerformanceOutputEntry::class, 'performance_period_output_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
