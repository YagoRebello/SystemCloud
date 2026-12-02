<?php

namespace App\Models;

use App\Enums\RoutePlanStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'name',
    'status',
    'origin_latitude',
    'origin_longitude',
    'estimated_distance_meters',
    'estimated_duration_seconds',
    'geometry',
    'current_stop',
])]
class RoutePlan extends Model
{
    protected function casts(): array
    {
        return [
            'status' => RoutePlanStatus::class,
            'origin_latitude' => 'float',
            'origin_longitude' => 'float',
            'geometry' => 'array',
            'current_stop' => 'integer',
            'estimated_distance_meters' => 'integer',
            'estimated_duration_seconds' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function stops(): HasMany
    {
        return $this->hasMany(RouteStop::class)->orderBy('position');
    }

    public function currentStopModel(): ?RouteStop
    {
        return $this->stops->firstWhere('position', $this->current_stop)
            ?? $this->stops->firstWhere('status', \App\Enums\VisitStatus::Pending);
    }

    public function hasOrigin(): bool
    {
        return $this->origin_latitude !== null && $this->origin_longitude !== null;
    }
}
