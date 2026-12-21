<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFinanceUser;
use Database\Factories\FinanceTransferFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'user_id',
    'from_account_id',
    'to_account_id',
    'amount_cents',
    'occurred_on',
    'description',
    'notes',
])]
class FinanceTransfer extends Model
{
    /** @use HasFactory<FinanceTransferFactory> */
    use BelongsToFinanceUser, HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'occurred_on' => 'date',
        ];
    }

    public function fromAccount(): BelongsTo
    {
        return $this->belongsTo(FinanceAccount::class, 'from_account_id');
    }

    public function toAccount(): BelongsTo
    {
        return $this->belongsTo(FinanceAccount::class, 'to_account_id');
    }
}
