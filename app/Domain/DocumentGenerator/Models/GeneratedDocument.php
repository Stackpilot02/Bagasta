<?php

namespace App\Domain\DocumentGenerator\Models;

use App\Domain\Shared\Models\File;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GeneratedDocument extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'generated_at' => 'datetime',
        ];
    }

    public function template()
    {
        return $this->belongsTo(DocumentTemplate::class);
    }

    public function generator()
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function outputFile()
    {
        return $this->belongsTo(File::class, 'output_file_id');
    }
}
