<?php

namespace App\Domain\Performance\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PerformanceIndicator extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function strategicTarget()
    {
        return $this->belongsTo(StrategicTarget::class);
    }

    public function entries()
    {
        return $this->hasMany(PerformanceEntry::class);
    }

    public function outputs()
    {
        return $this->hasMany(PerformanceOutput::class, 'performance_indicator_id');
    }
}
