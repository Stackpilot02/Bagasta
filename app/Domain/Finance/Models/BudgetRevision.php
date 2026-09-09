<?php

namespace App\Domain\Finance\Models;

use App\Domain\Shared\Models\File;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BudgetRevision extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'revision_number' => 'integer',
            'revision_date' => 'date',
            'amount_before' => 'decimal:2',
            'amount_change' => 'decimal:2',
            'amount_after' => 'decimal:2',
        ];
    }

    public function budgetYear()
    {
        return $this->belongsTo(BudgetYear::class);
    }

    public function documentFile()
    {
        return $this->belongsTo(File::class, 'document_file_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
