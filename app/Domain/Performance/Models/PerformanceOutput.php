<?php

namespace App\Domain\Performance\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Master Rincian Output (RO) yang melekat pada satu IKU.
 */
class PerformanceOutput extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function indicator(): BelongsTo
    {
        return $this->belongsTo(PerformanceIndicator::class, 'performance_indicator_id');
    }

    public function periodOutputs(): HasMany
    {
        return $this->hasMany(PerformancePeriodOutput::class, 'performance_output_id');
    }
}
