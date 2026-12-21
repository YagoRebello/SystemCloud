<?php

namespace App\Models;

use App\Enums\FinanceReimbursementKind;
use App\Enums\FinanceReimbursementStatus;
use App\Models\Concerns\BelongsToFinanceUser;
use Database\Factories\FinanceReimbursementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'user_id',
    'transaction_id',
    'kind',
    'expense_cents',
    'expected_cents',
    'received_cents',
    'expected_on',
    'received_on',
    'status',
    'notes',
    'attachment_path',
])]
class FinanceReimbursement extends Model
{
    /** @use HasFactory<FinanceReimbursementFactory> */
    use BelongsToFinanceUser, HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'kind' => FinanceReimbursementKind::class,
            'status' => FinanceReimbursementStatus::class,
            'expense_cents' => 'integer',
            'expected_cents' => 'integer',
            'received_cents' => 'integer',
            'expected_on' => 'date',
            'received_on' => 'date',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(FinanceTransaction::class, 'transaction_id');
    }

    public function pendingCents(): int
    {
        return max(0, $this->expected_cents - $this->received_cents);
    }
}
