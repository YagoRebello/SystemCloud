<?php

namespace App\Models;

use App\Enums\FinanceIncomeSource;
use App\Enums\FinancePaymentMethod;
use App\Enums\FinanceRecurrenceFrequency;
use App\Enums\FinanceRecurrenceKind;
use App\Models\Concerns\BelongsToFinanceUser;
use Database\Factories\FinanceRecurrenceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'user_id',
    'category_id',
    'account_id',
    'card_id',
    'kind',
    'name',
    'amount_cents',
    'due_day',
    'frequency',
    'payment_method',
    'income_source',
    'starts_on',
    'ends_on',
    'is_active',
])]
class FinanceRecurrence extends Model
{
    /** @use HasFactory<FinanceRecurrenceFactory> */
    use BelongsToFinanceUser, HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'kind' => FinanceRecurrenceKind::class,
            'amount_cents' => 'integer',
            'due_day' => 'integer',
            'frequency' => FinanceRecurrenceFrequency::class,
            'payment_method' => FinancePaymentMethod::class,
            'income_source' => FinanceIncomeSource::class,
            'starts_on' => 'date',
            'ends_on' => 'date',
            'is_active' => 'boolean',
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
}
