<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFinanceUser;
use Database\Factories\FinanceSalaryPlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'user_id',
    'account_id',
    'category_id',
    'name',
    'monthly_amount_cents',
    'is_active',
])]
class FinanceSalaryPlan extends Model
{
    /** @use HasFactory<FinanceSalaryPlanFactory> */
    use BelongsToFinanceUser, HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'monthly_amount_cents' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(FinanceAccount::class, 'account_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FinanceCategory::class, 'category_id');
    }

    public function parts(): HasMany
    {
        return $this->hasMany(FinanceSalaryPart::class, 'salary_plan_id')->orderBy('day');
    }
}
