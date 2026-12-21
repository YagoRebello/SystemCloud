<?php

namespace App\Models;

use App\Enums\FinanceReserveMovementType;
use App\Models\Concerns\BelongsToFinanceUser;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'reserve_id',
    'account_id',
    'type',
    'amount_cents',
    'occurred_on',
    'notes',
])]
class FinanceReserveMovement extends Model
{
    use BelongsToFinanceUser;

    protected function casts(): array
    {
        return [
            'type' => FinanceReserveMovementType::class,
            'amount_cents' => 'integer',
            'occurred_on' => 'date',
        ];
    }

    public function reserve(): BelongsTo
    {
        return $this->belongsTo(FinanceReserve::class, 'reserve_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(FinanceAccount::class, 'account_id');
    }
}
