<?php

namespace App\Domain\Finance\Models;

use App\Domain\Shared\Models\File;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class BudgetFaImport extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_ARCHIVED = 'archived';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'version' => 'integer',
            'period_date' => 'date',
            'published_at' => 'datetime',
            'total_pagu' => 'decimal:2',
            'total_lock' => 'decimal:2',
            'total_realisasi_lalu' => 'decimal:2',
            'total_realisasi_ini' => 'decimal:2',
            'total_realisasi' => 'decimal:2',
            'total_persentase' => 'decimal:2',
            'total_sisa' => 'decimal:2',
        ];
    }

    public function rows()
    {
        return $this->hasMany(BudgetFaRow::class)->orderBy('sort_order');
    }

    public function sourceFile()
    {
        return $this->belongsTo(File::class, 'source_file_id');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public static function activeForYear(int $year): ?self
    {
        return static::query()
            ->where('year', $year)
            ->where('status', self::STATUS_PUBLISHED)
            ->orderByDesc('published_at')
            ->first();
    }

    public function totals(): array
    {
        return [
            'total_pagu' => (float) $this->total_pagu,
            'total_lock' => (float) $this->total_lock,
            'total_realisasi_lalu' => (float) $this->total_realisasi_lalu,
            'total_realisasi_ini' => (float) $this->total_realisasi_ini,
            'total_realisasi' => (float) $this->total_realisasi,
            'total_persentase' => (float) $this->total_persentase,
            'total_sisa' => (float) $this->total_sisa,
        ];
    }
}
