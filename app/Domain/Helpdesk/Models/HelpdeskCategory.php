<?php

namespace App\Domain\Helpdesk\Models;

use App\Domain\Employee\Models\Team;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HelpdeskCategory extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function responsibleTeam()
    {
        return $this->belongsTo(Team::class, 'responsible_team_id');
    }

    public function tickets()
    {
        return $this->hasMany(HelpdeskTicket::class, 'category_id');
    }
}
