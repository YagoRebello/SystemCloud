<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'salary_plan_id',
    'day',
    'amount_cents',
    'is_remainder',
    'label',
])]
class FinanceSalaryPart extends Model
{
    protected function casts(): array
    {
        return [
            'day' => 'integer',
            'amount_cents' => 'integer',
            'is_remainder' => 'boolean',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(FinanceSalaryPlan::class, 'salary_plan_id');
    }
}
