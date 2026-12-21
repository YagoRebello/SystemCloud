<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFinanceUser;
use Database\Factories\FinanceCardFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'user_id',
    'payment_account_id',
    'name',
    'institution',
    'limit_cents',
    'closing_day',
    'due_day',
    'is_active',
])]
class FinanceCard extends Model
{
    /** @use HasFactory<FinanceCardFactory> */
    use BelongsToFinanceUser, HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'limit_cents' => 'integer',
            'closing_day' => 'integer',
            'due_day' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function paymentAccount(): BelongsTo
    {
        return $this->belongsTo(FinanceAccount::class, 'payment_account_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(FinanceInvoice::class, 'card_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(FinanceTransaction::class, 'card_id');
    }
}
