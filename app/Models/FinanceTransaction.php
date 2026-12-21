<?php

namespace App\Models;

use App\Enums\FinanceIncomeSource;
use App\Enums\FinancePaymentMethod;
use App\Enums\FinanceTransactionType;
use App\Models\Concerns\BelongsToFinanceUser;
use Database\Factories\FinanceTransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'user_id',
    'category_id',
    'account_id',
    'card_id',
    'invoice_id',
    'recurrence_id',
    'salary_plan_id',
    'salary_part_id',
    'transfer_id',
    'invoice_payment_id',
    'type',
    'description',
    'amount_cents',
    'occurred_on',
    'payment_method',
    'income_source',
    'notes',
    'installment_group',
    'installment_number',
    'installment_count',
    'period_year',
    'period_month',
])]
class FinanceTransaction extends Model
{
    /** @use HasFactory<FinanceTransactionFactory> */
    use BelongsToFinanceUser, HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'type' => FinanceTransactionType::class,
            'amount_cents' => 'integer',
            'occurred_on' => 'date',
            'payment_method' => FinancePaymentMethod::class,
            'income_source' => FinanceIncomeSource::class,
            'installment_number' => 'integer',
            'installment_count' => 'integer',
            'period_year' => 'integer',
            'period_month' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FinanceCategory::class, 'category_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(FinanceAccount::class, 'account_id');
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(FinanceCard::class, 'card_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(FinanceInvoice::class, 'invoice_id');
    }

    public function recurrence(): BelongsTo
    {
        return $this->belongsTo(FinanceRecurrence::class, 'recurrence_id');
    }

    public function reimbursement(): HasOne
    {
        return $this->hasOne(FinanceReimbursement::class, 'transaction_id');
    }

    public function isInstallment(): bool
    {
        return $this->installment_group !== null;
    }
}
