<?php

namespace App\Domain\Documentation\Models;

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\Team;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Activity extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function responsibleEmployee()
    {
        return $this->belongsTo(Employee::class, 'responsible_employee_id');
    }

    public function team()
    {
        return $this->belongsTo(Team::class);
    }

    public function documentations()
    {
        return $this->hasMany(ActivityDocumentation::class);
    }
}
