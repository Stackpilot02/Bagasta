<?php

namespace App\Domain\Finance\Models;

use Illuminate\Database\Eloquent\Model;

class BudgetFaRow extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'pagu_revisi' => 'decimal:2',
            'lock_pagu' => 'decimal:2',
            'realisasi_periode_lalu' => 'decimal:2',
            'realisasi_periode_ini' => 'decimal:2',
            'realisasi_kumulatif' => 'decimal:2',
            'persentase' => 'decimal:2',
            'sisa' => 'decimal:2',
            'is_included' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function import()
    {
        return $this->belongsTo(BudgetFaImport::class, 'budget_fa_import_id');
    }
}
