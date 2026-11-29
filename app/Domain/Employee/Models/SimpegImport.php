<?php

namespace App\Domain\Employee\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SimpegImport extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'total_records' => 'integer',
            'updated_records' => 'integer',
            'issue_records' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function issues(): HasMany
    {
        return $this->hasMany(SimpegImportIssue::class);
    }
}
