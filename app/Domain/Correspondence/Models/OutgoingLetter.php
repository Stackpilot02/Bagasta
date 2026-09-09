<?php

namespace App\Domain\Correspondence\Models;

use App\Domain\Shared\Models\File;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OutgoingLetter extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'letter_date' => 'date',
        ];
    }

    public function file()
    {
        return $this->belongsTo(File::class);
    }
}
