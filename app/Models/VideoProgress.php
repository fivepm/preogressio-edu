<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'video_id',
    'last_position_seconds',
    'max_position_seconds',
    'duration_seconds',
    'completed_at',
    'last_watched_at',
])]
class VideoProgress extends Model
{
    protected $table = 'video_progress';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_position_seconds' => 'integer',
            'max_position_seconds' => 'integer',
            'duration_seconds' => 'integer',
            'completed_at' => 'datetime',
            'last_watched_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Video, $this>
     */
    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }

    public function progressPercent(): int
    {
        if ($this->isCompleted()) {
            return 100;
        }

        $duration = max(0, (int) $this->duration_seconds);
        if ($duration === 0) {
            return 0;
        }

        return min(100, (int) round(($this->max_position_seconds / $duration) * 100));
    }
}
