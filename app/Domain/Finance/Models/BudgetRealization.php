<?php

namespace App\Domain\Finance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BudgetRealization extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'realization_date' => 'date',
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

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
