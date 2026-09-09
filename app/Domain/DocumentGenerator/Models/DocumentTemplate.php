<?php

namespace App\Domain\DocumentGenerator\Models;

use App\Domain\Shared\Models\File;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DocumentTemplate extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function templateFile()
    {
        return $this->belongsTo(File::class, 'template_file_id');
    }

    public function generatedDocuments()
    {
        return $this->hasMany(GeneratedDocument::class);
    }
}
