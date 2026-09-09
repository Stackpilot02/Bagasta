<?php

namespace App\Domain\Employee\Models;

use App\Domain\Shared\Models\File;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmployeeDocument extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'document_date' => 'date',
            'valid_until' => 'date',
        ];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function file()
    {
        return $this->belongsTo(File::class);
    }
}
