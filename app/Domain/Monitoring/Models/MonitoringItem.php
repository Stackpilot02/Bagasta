<?php

namespace App\Domain\Monitoring\Models;

use App\Domain\Shared\Models\ModuleFolder;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MonitoringItem extends Model
{
    public const TYPE_DOCUMENT = 'document';

    public const TYPE_NUMERIC = 'numeric';

    public const TYPES = [self::TYPE_DOCUMENT, self::TYPE_NUMERIC];

    public const PERIOD_MONTHLY = 'monthly';

    public const PERIOD_YEARLY = 'yearly';

    public const PERIODS = [self::PERIOD_MONTHLY, self::PERIOD_YEARLY];

    public const ACCENTS = ['bps-blue', 'bps-green', 'bps-orange'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'target_value' => 'decimal:2',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(ModuleFolder::class, 'source_folder_id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(MonitoringEntry::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(MonitoringSubmission::class);
    }

    public function overrides(): HasMany
    {
        return $this->hasMany(MonitoringOverride::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function isDocument(): bool
    {
        return $this->type === self::TYPE_DOCUMENT;
    }

    public function isNumeric(): bool
    {
        return $this->type === self::TYPE_NUMERIC;
    }

    /**
     * Mengambil id folder sumber beserta seluruh subfolder turunannya.
     */
    public function folderIds(): array
    {
        if (! $this->source_folder_id) {
            return [];
        }

        $ids = [(int) $this->source_folder_id];
        $frontier = $ids;

        while ($frontier !== []) {
            $children = ModuleFolder::query()
                ->whereIn('parent_id', $frontier)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $frontier = array_values(array_diff($children, $ids));
            $ids = array_merge($ids, $frontier);
        }

        return $ids;
    }

    public function periodLabel(int $year, ?int $month): string
    {
        if ($this->period_type === self::PERIOD_YEARLY) {
            return (string) $year;
        }

        return Carbon::create($year, $month ?? 1, 1)->locale('id')->translatedFormat('F Y');
    }

    public function formattedTarget(): string
    {
        if ($this->isDocument()) {
            return (int) $this->target_value.' dokumen';
        }

        $unit = trim((string) $this->unit_label);

        return number_format((float) $this->target_value, 0, ',', '.').($unit !== '' ? ' '.$unit : '');
    }

    /**
     * Nama ikon Heroicon yang aman dipakai; jatuh ke ikon bawaan bila berkas tidak ada.
     * Nota: ikon berasal dari paket blade-heroicons sehingga divalidasi lewat berkas SVG.
     */
    public function safeIcon(): string
    {
        $path = base_path('vendor/blade-ui-kit/blade-heroicons/resources/svg/'.$this->icon.'.svg');

        return is_file($path) ? $this->icon : 'o-clipboard-document-check';
    }
}
