<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToFinanceUser
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeForUser(Builder $query, User $user): Builder
    {
        return $query->where($this->getTable().'.user_id', $user->id);
    }

    public function belongsToUser(User $user): bool
    {
        return (int) $this->user_id === (int) $user->id;
    }
}
