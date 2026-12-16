<?php

namespace App\Domain\Monitoring\Models;

use App\Domain\Employee\Models\Employee;
use App\Domain\Shared\Models\ModuleDocument;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonitoringEntry extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(MonitoringItem::class, 'monitoring_item_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(MonitoringSubmission::class, 'monitoring_submission_id');
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(ModuleDocument::class, 'module_document_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
