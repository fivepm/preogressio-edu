<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

#[Fillable([
    'name',
    'slug',
    'description',
    'thumbnail',
    'package_id',
    'starts_at',
    'ends_at',
    'price',
    'discount_amount',
    'status',
])]
class TryoutAkbar extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const REGISTRATION_CLOSE_MINUTES_BEFORE_END = 105;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'price' => 'integer',
            'discount_amount' => 'integer',
        ];
    }

    /**
     * @param  Builder<TryoutAkbar>  $query
     * @return Builder<TryoutAkbar>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    /**
     * @return BelongsTo<TryoutPackage, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(TryoutPackage::class, 'package_id');
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'tryout_akbar_id');
    }

    /**
     * @return HasMany<Entitlement, $this>
     */
    public function entitlements(): HasMany
    {
        return $this->hasMany(Entitlement::class, 'tryout_akbar_id');
    }

    public function effectivePrice(): int
    {
        return max(0, (int) $this->price - (int) ($this->discount_amount ?? 0));
    }

    public function hasDiscount(): bool
    {
        return (int) $this->price > 0 && (int) ($this->discount_amount ?? 0) > 0;
    }

    public function discountPercentage(): int
    {
        if (! $this->hasDiscount()) {
            return 0;
        }

        $capped = min((int) $this->discount_amount, (int) $this->price);

        return (int) round(($capped / (int) $this->price) * 100);
    }

    public function isFree(): bool
    {
        return $this->effectivePrice() === 0;
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    /**
     * Batas akhir pendaftaran: 105 menit sebelum jadwal selesai.
     */
    public function registrationClosesAt(): Carbon
    {
        return $this->ends_at->copy()->subMinutes(self::REGISTRATION_CLOSE_MINUTES_BEFORE_END);
    }

    public function isRegistrationOpen(?Carbon $now = null): bool
    {
        if (! $this->isPublished()) {
            return false;
        }

        $now ??= now();

        return $now->lt($this->registrationClosesAt());
    }

    public function hasNotStarted(?Carbon $now = null): bool
    {
        $now ??= now();

        return $now->lt($this->starts_at);
    }

    public function isOngoing(?Carbon $now = null): bool
    {
        $now ??= now();

        return $now->gte($this->starts_at) && $now->lt($this->ends_at);
    }

    public function hasEnded(?Carbon $now = null): bool
    {
        $now ??= now();

        return $now->gte($this->ends_at);
    }

    public function isResultsUnlocked(?Carbon $now = null): bool
    {
        return $this->hasEnded($now);
    }

    public function remainingSecondsUntilEnd(?Carbon $now = null): int
    {
        $now ??= now();

        return max(0, (int) $now->diffInSeconds($this->ends_at, false));
    }

    public function remainingMinutesUntilEnd(?Carbon $now = null): int
    {
        return (int) floor($this->remainingSecondsUntilEnd($now) / 60);
    }

    public function formattedOriginalPrice(): string
    {
        return 'Rp '.number_format((int) $this->price, 0, ',', '.');
    }

    public function formattedPrice(): string
    {
        if ($this->isFree()) {
            return 'Gratis';
        }

        return 'Rp '.number_format($this->effectivePrice(), 0, ',', '.');
    }

    public function scheduleStatusLabel(?Carbon $now = null): string
    {
        if (! $this->isPublished()) {
            return 'Draft';
        }

        if ($this->hasEnded($now)) {
            return 'Selesai';
        }

        if ($this->isOngoing($now)) {
            return 'Sedang Berlangsung';
        }

        return 'Akan Datang';
    }
}
