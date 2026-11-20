<?php

namespace App\Domain\Employee\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SimpegImportIssue extends Model
{
    protected $guarded = [];

    public function import(): BelongsTo
    {
        return $this->belongsTo(SimpegImport::class, 'simpeg_import_id');
    }
}
