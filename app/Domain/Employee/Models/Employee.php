<?php

namespace App\Domain\Employee\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'cpns_start_date' => 'date',
            'pns_start_date' => 'date',
            'rank_start_date' => 'date',
            'next_salary_review_date' => 'date',
            'retirement_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function team()
    {
        return $this->belongsTo(Team::class);
    }

    public function position()
    {
        return $this->belongsTo(Position::class);
    }

    public function rank()
    {
        return $this->belongsTo(Rank::class);
    }

    public function grade()
    {
        return $this->belongsTo(Grade::class);
    }

    public function documents()
    {
        return $this->hasMany(EmployeeDocument::class);
    }

    public function user()
    {
        return $this->hasOne(User::class);
    }
}
