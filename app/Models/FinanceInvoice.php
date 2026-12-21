<?php

namespace App\Models;

use App\Enums\FinanceInvoiceStatus;
use App\Models\Concerns\BelongsToFinanceUser;
use Database\Factories\FinanceInvoiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'card_id',
    'closing_date',
    'due_date',
    'status',
    'total_cents',
    'paid_cents',
])]
class FinanceInvoice extends Model
{
    /** @use HasFactory<FinanceInvoiceFactory> */
    use BelongsToFinanceUser, HasFactory;

    protected function casts(): array
    {
        return [
            'closing_date' => 'date',
            'due_date' => 'date',
            'status' => FinanceInvoiceStatus::class,
            'total_cents' => 'integer',
            'paid_cents' => 'integer',
        ];
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(FinanceCard::class, 'card_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(FinanceTransaction::class, 'invoice_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(FinanceInvoicePayment::class, 'invoice_id');
    }

    public function pendingCents(): int
    {
        return max(0, $this->total_cents - $this->paid_cents);
    }
}
