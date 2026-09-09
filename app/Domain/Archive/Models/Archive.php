<?php

namespace App\Domain\Archive\Models;

use App\Domain\Shared\Models\File;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Archive extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'document_date' => 'date',
        ];
    }

    public function category()
    {
        return $this->belongsTo(ArchiveCategory::class, 'archive_category_id');
    }

    public function file()
    {
        return $this->belongsTo(File::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function tags()
    {
        return $this->belongsToMany(ArchiveTag::class, 'archive_tag_map');
    }
}
