<?php

namespace App\Domain\Performance\Models;

use App\Domain\Shared\Models\File;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bukti dukung yang melekat pada satu baris isian RO.
 */
class PerformanceOutputEntryEvidence extends Model
{
    protected $table = 'performance_output_entry_evidences';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(PerformanceOutputEntry::class, 'performance_output_entry_id');
    }

    public function file(): BelongsTo
    {
        return $this->belongsTo(File::class);
    }
}
