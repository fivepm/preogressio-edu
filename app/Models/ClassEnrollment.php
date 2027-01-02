<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'offline_class_id',
    'user_id',
    'source',
    'order_id',
    'starts_at',
    'ends_at',
    'revoked_at',
    'note',
])]
class ClassEnrollment extends Model
{
    public const SOURCE_ORDER = 'order';

    public const SOURCE_ADMIN = 'admin';

    public const SOURCE_FREE = 'free';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<ClassEnrollment>  $query
     * @return Builder<ClassEnrollment>
     */
    public function scopeActive(Builder $query): Builder
    {
        $now = now();

        return $query
            ->whereNull('revoked_at')
            ->where('starts_at', '<=', $now)
            ->where('ends_at', '>', $now);
    }

    /**
     * @return BelongsTo<OfflineClass, $this>
     */
    public function offlineClass(): BelongsTo
    {
        return $this->belongsTo(OfflineClass::class, 'offline_class_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function isActive(): bool
    {
        if ($this->revoked_at !== null) {
            return false;
        }

        if ($this->starts_at !== null && $this->starts_at->isFuture()) {
            return false;
        }

        return $this->ends_at !== null && $this->ends_at->isFuture();
    }
}
