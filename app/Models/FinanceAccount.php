<?php

namespace App\Models;

use App\Enums\FinanceAccountType;
use App\Models\Concerns\BelongsToFinanceUser;
use Database\Factories\FinanceAccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'user_id',
    'name',
    'institution',
    'type',
    'opening_balance_cents',
    'opening_balance_on',
    'is_active',
])]
class FinanceAccount extends Model
{
    /** @use HasFactory<FinanceAccountFactory> */
    use BelongsToFinanceUser, HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'type' => FinanceAccountType::class,
            'opening_balance_cents' => 'integer',
            'opening_balance_on' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(FinanceTransaction::class, 'account_id');
    }
}
