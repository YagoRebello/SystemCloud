<?php

namespace App\Models;

use App\Enums\GeocodeRunStatus;
use App\Enums\GeocodeStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GeocodeRun extends Model
{
    protected $fillable = [
        'user_id',
        'status',
        'total',
        'processed',
        'located',
        'failed',
        'insufficient',
        'reprocess_failed',
        'meta',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => GeocodeRunStatus::class,
            'reprocess_failed' => 'boolean',
            'meta' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function recordProcessed(?GeocodeStatus $resultStatus): void
    {
        $this->increment('processed');

        match ($resultStatus) {
            GeocodeStatus::Located => $this->increment('located'),
            GeocodeStatus::Failed => $this->increment('failed'),
            GeocodeStatus::Insufficient => $this->increment('insufficient'),
            default => null,
        };

        $this->refresh();

        if ($this->status === GeocodeRunStatus::Running && $this->processed >= $this->total && $this->total > 0) {
            $this->update([
                'status' => GeocodeRunStatus::Completed,
                'finished_at' => now(),
            ]);
        }
    }

    public function markFailed(string $message): void
    {
        $this->update([
            'status' => GeocodeRunStatus::Failed,
            'finished_at' => now(),
            'meta' => array_merge($this->meta ?? [], ['error' => $message]),
        ]);
    }

    public function progressPercent(): int
    {
        if ($this->total === 0) {
            return 100;
        }

        return (int) min(100, round(($this->processed / $this->total) * 100));
    }

    public static function activeRun(): ?self
    {
        return self::query()
            ->where('status', GeocodeRunStatus::Running)
            ->latest('id')
            ->first();
    }
}