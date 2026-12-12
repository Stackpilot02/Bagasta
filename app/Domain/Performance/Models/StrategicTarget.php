<?php

namespace App\Domain\Performance\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StrategicTarget extends Model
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

    public function indicators()
    {
        return $this->hasMany(PerformanceIndicator::class);
    }

    /**
     * Kode sasaran ditampilkan seperti di Excel (tanpa awalan "SS-").
     * Data lama yang sudah terlanjur memakai awalan tetap terbaca.
     */
    public function getDisplayCodeAttribute(): string
    {
        $code = trim((string) $this->code);

        return preg_replace('/^SS[-\s]*/i', '', $code) ?: $code;
    }
}
