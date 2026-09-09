<?php

namespace App\Domain\Documentation\Models;

use App\Domain\Shared\Models\File;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActivityMedia extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'captured_at' => 'datetime',
            'sort_order' => 'integer',
        ];
    }

    public function documentation()
    {
        return $this->belongsTo(ActivityDocumentation::class, 'activity_documentation_id');
    }

    public function file()
    {
        return $this->belongsTo(File::class);
    }
}
