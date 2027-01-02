<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'package_id',
    'source',
    'order_id',
    'bundle_id',
    'tryout_akbar_id',
    'offline_class_id',
    'starts_at',
    'ends_at',
    'revoked_at',
])]
class Entitlement extends Model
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
     * @param  Builder<Entitlement>  $query
     * @return Builder<Entitlement>
     */
    public function scopeActive(Builder $query): Builder
    {
        $now = now();

        return $query
            ->whereNull('revoked_at')
            ->where('starts_at', '<=', $now)
            ->where(function (Builder $q) use ($now) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>', $now);
            });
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
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<Bundle, $this>
     */
    public function bundle(): BelongsTo
    {
        return $this->belongsTo(Bundle::class, 'bundle_id');
    }

    /**
     * @return BelongsTo<TryoutAkbar, $this>
     */
    public function tryoutAkbar(): BelongsTo
    {
        return $this->belongsTo(TryoutAkbar::class, 'tryout_akbar_id');
    }

    /**
     * @return BelongsTo<OfflineClass, $this>
     */
    public function offlineClass(): BelongsTo
    {
        return $this->belongsTo(OfflineClass::class, 'offline_class_id');
    }

    public function isActive(): bool
    {
        if ($this->revoked_at !== null) {
            return false;
        }

        if ($this->starts_at !== null && $this->starts_at->isFuture()) {
            return false;
        }

        return $this->ends_at === null || $this->ends_at->isFuture();
    }
}
