<?php

namespace App\Domain\Finance\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BudgetActivity extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function program()
    {
        return $this->belongsTo(BudgetProgram::class, 'budget_program_id');
    }

    public function allocations()
    {
        return $this->hasMany(BudgetAllocation::class);
    }

    public function realizations()
    {
        return $this->hasMany(BudgetRealization::class);
    }
}
