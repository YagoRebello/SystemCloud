<?php

namespace App\Models;

use Database\Factories\ExpenseReportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExpenseReport extends Model
{
    /** @use HasFactory<ExpenseReportFactory> */
    use HasFactory;
    protected $fillable = [
        'user_id',
        'collaborator',
        'company',
        'job_title',
        'period_from',
        'period_to',
        'initial_advance',
        'advance_b',
        'difference_to_receive',
        'car',
        'license_plate',
        'rate_per_km',
        'expense_reason',
        'grid',
        'computed_totals',
    ];

    protected function casts(): array
    {
        return [
            'period_from' => 'date',
            'period_to' => 'date',
            'initial_advance' => 'decimal:2',
            'advance_b' => 'decimal:2',
            'difference_to_receive' => 'decimal:2',
            'rate_per_km' => 'decimal:2',
            'grid' => 'array',
            'computed_totals' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}