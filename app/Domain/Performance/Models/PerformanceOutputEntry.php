<?php

namespace App\Domain\Performance\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu baris isian pada sebuah RO, dikelompokkan berdasarkan jenis isian.
 */
class PerformanceOutputEntry extends Model
{
    public const TYPE_ACTIVITY = 'activity';

    public const TYPE_OBSTACLE = 'obstacle';

    public const TYPE_SOLUTION = 'solution';

    public const TYPE_FOLLOW_UP = 'follow_up';

    public const TYPE_PREVIOUS_QUARTER_FOLLOW_UP = 'previous_quarter_follow_up';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    /**
     * Daftar jenis isian yang diizinkan, sesuai urutan tampilan.
     *
     * @return array<int, string>
     */
    public static function types(): array
    {
        return [
            self::TYPE_ACTIVITY,
            self::TYPE_OBSTACLE,
            self::TYPE_SOLUTION,
            self::TYPE_FOLLOW_UP,
            self::TYPE_PREVIOUS_QUARTER_FOLLOW_UP,
        ];
    }

    public function periodOutput(): BelongsTo
    {
        return $this->belongsTo(PerformancePeriodOutput::class, 'performance_period_output_id');
    }

    public function evidences(): HasMany
    {
        return $this->hasMany(PerformanceOutputEntryEvidence::class, 'performance_output_entry_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
