<?php

namespace App\Domain\Performance\Models;

use App\Domain\Shared\Models\File;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PerformanceEvidence extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $table = 'performance_evidences';

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function entry()
    {
        return $this->belongsTo(PerformanceEntry::class, 'performance_entry_id');
    }

    public function file()
    {
        return $this->belongsTo(File::class);
    }
}
