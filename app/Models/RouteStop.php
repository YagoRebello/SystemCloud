<?php

namespace App\Models;

use App\Enums\VisitStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'route_plan_id',
    'customer_id',
    'position',
    'status',
    'leg_distance_meters',
    'leg_duration_seconds',
])]
class RouteStop extends Model
{
    protected function casts(): array
    {
        return [
            'status' => VisitStatus::class,
            'position' => 'integer',
            'leg_distance_meters' => 'integer',
            'leg_duration_seconds' => 'integer',
        ];
    }

    public function routePlan(): BelongsTo
    {
        return $this->belongsTo(RoutePlan::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
