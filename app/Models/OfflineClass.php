<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'slug',
    'description',
    'location',
    'schedule',
    'quota',
    'price',
    'starts_at',
    'ends_at',
    'group_url',
    'status',
])]
class OfflineClass extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quota' => 'integer',
            'price' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<OfflineClass>  $query
     * @return Builder<OfflineClass>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    /**
     * @return BelongsToMany<TryoutPackage, $this>
     */
    public function packages(): BelongsToMany
    {
        return $this->belongsToMany(TryoutPackage::class, 'offline_class_package', 'offline_class_id', 'package_id')
            ->withPivot('position')
            ->withTimestamps()
            ->orderBy('offline_class_package.position');
    }

    /**
     * @return BelongsToMany<Video, $this>
     */
    public function videos(): BelongsToMany
    {
        return $this->belongsToMany(Video::class, 'video_offline_class', 'offline_class_id', 'video_id')
            ->withPivot('sort_order')
            ->withTimestamps()
            ->orderBy('video_offline_class.sort_order')
            ->orderBy('videos.sort_order')
            ->orderBy('videos.id');
    }

    /**
     * @return HasMany<ClassEnrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(ClassEnrollment::class, 'offline_class_id');
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'offline_class_id');
    }

    /**
     * @return HasMany<Entitlement, $this>
     */
    public function entitlements(): HasMany
    {
        return $this->hasMany(Entitlement::class, 'offline_class_id');
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function isFree(): bool
    {
        return (int) $this->price === 0;
    }

    public function hasEnded(): bool
    {
        return $this->ends_at !== null && $this->ends_at->isPast();
    }

    public function formattedPrice(): string
    {
        if ($this->isFree()) {
            return 'Gratis';
        }

        return 'Rp '.number_format((int) $this->price, 0, ',', '.');
    }

    /**
     * Menghitung jumlah kursi terpakai: pendaftar aktif (belum dicabut) + order pending yang belum kedaluwarsa.
     */
    public function occupiedSeatsCount(?int $excludeOrderId = null): int
    {
        $enrolledCount = $this->enrollments()
            ->whereNull('revoked_at')
            ->count();

        $pendingQuery = $this->orders()
            ->where('status', Order::STATUS_PENDING)
            ->where(function (Builder $q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });

        if ($excludeOrderId !== null) {
            $pendingQuery->whereKeyNot($excludeOrderId);
        }

        return $enrolledCount + $pendingQuery->count();
    }

    public function remainingSeats(?int $excludeOrderId = null): int
    {
        return max(0, (int) $this->quota - $this->occupiedSeatsCount($excludeOrderId));
    }
}
