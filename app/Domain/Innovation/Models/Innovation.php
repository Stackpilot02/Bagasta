<?php

namespace App\Domain\Innovation\Models;

use Illuminate\Database\Eloquent\Model;

class Innovation extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
