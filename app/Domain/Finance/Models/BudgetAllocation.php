<?php

namespace App\Domain\Finance\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BudgetAllocation extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'effective_date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function budgetYear()
    {
        return $this->belongsTo(BudgetYear::class);
    }

    public function budgetActivity()
    {
        return $this->belongsTo(BudgetActivity::class);
    }

    public function budgetAccount()
    {
        return $this->belongsTo(BudgetAccount::class);
    }
}
