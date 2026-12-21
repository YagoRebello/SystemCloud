<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFinanceUser;
use Database\Factories\FinanceReserveFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'user_id',
    'name',
    'purpose',
    'target_cents',
    'is_active',
])]
class FinanceReserve extends Model
{
    /** @use HasFactory<FinanceReserveFactory> */
    use BelongsToFinanceUser, HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'target_cents' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function movements(): HasMany
    {
        return $this->hasMany(FinanceReserveMovement::class, 'reserve_id');
    }
}
