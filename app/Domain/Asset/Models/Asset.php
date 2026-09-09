<?php

namespace App\Domain\Asset\Models;

use App\Domain\Employee\Models\Employee;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Asset extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'acquisition_year' => 'integer',
            'acquisition_value' => 'decimal:2',
        ];
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function responsibleEmployee()
    {
        return $this->belongsTo(Employee::class, 'responsible_employee_id');
    }

    public function histories()
    {
        return $this->hasMany(AssetHistory::class);
    }

    public function vehicles()
    {
        return $this->hasMany(Vehicle::class);
    }
}
