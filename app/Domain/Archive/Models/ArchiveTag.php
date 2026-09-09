<?php

namespace App\Domain\Archive\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ArchiveTag extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $guarded = [];

    public function archives()
    {
        return $this->belongsToMany(Archive::class, 'archive_tag_map');
    }
}
