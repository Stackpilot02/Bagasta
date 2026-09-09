<?php

namespace App\Domain\Finance\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BudgetYear extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'initial_ceiling' => 'decimal:2',
        ];
    }

    public function programs()
    {
        return $this->hasMany(BudgetProgram::class);
    }

    public function allocations()
    {
        return $this->hasMany(BudgetAllocation::class);
    }

    public function revisions()
    {
        return $this->hasMany(BudgetRevision::class);
    }

    public function realizations()
    {
        return $this->hasMany(BudgetRealization::class);
    }
}
