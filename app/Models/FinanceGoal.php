<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFinanceUser;
use Database\Factories\FinanceGoalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'reserve_id',
    'name',
    'monthly_target_cents',
    'is_active',
])]
class FinanceGoal extends Model
{
    /** @use HasFactory<FinanceGoalFactory> */
    use BelongsToFinanceUser, HasFactory;

    protected function casts(): array
    {
        return [
            'monthly_target_cents' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function reserve(): BelongsTo
    {
        return $this->belongsTo(FinanceReserve::class, 'reserve_id');
    }
}
