<?php

namespace App\Domain\PlanningLegal\Models;

use App\Domain\Shared\Models\File;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LegalDocument extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'issued_date' => 'date',
            'effective_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function file()
    {
        return $this->belongsTo(File::class);
    }
}
