<?php

namespace App\Domain\Correspondence\Models;

use App\Domain\Shared\Models\File;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IncomingLetter extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'letter_date' => 'date',
            'received_date' => 'date',
        ];
    }

    public function file()
    {
        return $this->belongsTo(File::class);
    }

    public function dispositions()
    {
        return $this->hasMany(Disposition::class, 'incoming_letter_id');
    }
}
