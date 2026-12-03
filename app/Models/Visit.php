<?php

namespace App\Models;

use App\Enums\VisitStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'customer_id',
    'user_id',
    'visited_at',
    'status',
    'attended_by',
    'notes',
    'skip_reason',
    'exhaust_shares',
    'catalyst_shares',
])]
class Visit extends Model
{
    protected function casts(): array
    {
        return [
            'visited_at' => 'datetime',
            'status' => VisitStatus::class,
            'exhaust_shares' => 'array',
            'catalyst_shares' => 'array',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
