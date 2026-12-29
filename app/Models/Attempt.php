<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

#[Fillable([
    'user_id',
    'package_id',
    'number',
    'status',
    'active_lock_key',
    'started_at',
    'deadline_at',
    'finished_at',
    'active_question_id',
    'last_activity_at',
    'score_twk',
    'score_tiu',
    'score_tkp',
    'score_total',
    'passed',
    'snapshot',
])]
class Attempt extends Model
{
    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_FINISHED = 'finished';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'started_at' => 'datetime',
            'deadline_at' => 'datetime',
            'finished_at' => 'datetime',
            'active_question_id' => 'integer',
            'last_activity_at' => 'datetime',
            'score_twk' => 'integer',
            'score_tiu' => 'integer',
            'score_tkp' => 'integer',
            'score_total' => 'integer',
            'passed' => 'boolean',
            'snapshot' => 'array',
        ];
    }

    public static function activeLockKeyFor(int $userId, int $packageId): string
    {
        return "{$userId}:{$packageId}";
    }

    /**
     * @param  Builder<Attempt>  $query
     * @return Builder<Attempt>
     */
    public function scopeInProgress(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_IN_PROGRESS);
    }

    /**
     * @param  Builder<Attempt>  $query
     * @return Builder<Attempt>
     */
    public function scopeFinished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_FINISHED);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<TryoutPackage, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(TryoutPackage::class, 'package_id');
    }

    /**
     * @return HasMany<AttemptAnswer, $this>
     */
    public function answers(): HasMany
    {
        return $this->hasMany(AttemptAnswer::class)->orderBy('position');
    }

    /**
     * @return HasMany<AttemptMediaReference, $this>
     */
    public function mediaReferences(): HasMany
    {
        return $this->hasMany(AttemptMediaReference::class);
    }

    public function isInProgress(): bool
    {
        return $this->status === self::STATUS_IN_PROGRESS;
    }

    public function isFinished(): bool
    {
        return $this->status === self::STATUS_FINISHED;
    }

    public function remainingSeconds(?Carbon $now = null): int
    {
        if ($this->isFinished() || $this->deadline_at === null) {
            return 0;
        }

        $now ??= now();
        $diff = (int) $now->diffInSeconds($this->deadline_at, false);

        return max(0, $diff);
    }

    public function isPastGraceDeadline(?Carbon $now = null): bool
    {
        if ($this->deadline_at === null) {
            return false;
        }

        $now ??= now();
        $grace = (int) config('progressio.exam.deadline_grace_seconds', 5);

        return $now->gt($this->deadline_at->copy()->addSeconds($grace));
    }

    /**
     * @return array<string, mixed>
     */
    public function snapshotPackage(): array
    {
        $snapshot = is_array($this->snapshot) ? $this->snapshot : [];

        return is_array($snapshot['package'] ?? null) ? $snapshot['package'] : [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function snapshotQuestions(): array
    {
        $snapshot = is_array($this->snapshot) ? $this->snapshot : [];

        return is_array($snapshot['questions'] ?? null) ? $snapshot['questions'] : [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function snapshotQuestionByPosition(int $position): ?array
    {
        foreach ($this->snapshotQuestions() as $question) {
            if ((int) ($question['position'] ?? 0) === $position) {
                return $question;
            }
        }

        return null;
    }
}
