<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Route;

#[Fillable([
    'name',
    'slug',
    'description',
    'group_url',
    'thumbnail',
    'price',
    'discount_amount',
    'access_days',
    'status',
    'is_open_for_sale',
])]
class Bundle extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    protected static function booted(): void
    {
        static::saving(function (self $bundle): void {
            if ($bundle->status !== self::STATUS_PUBLISHED) {
                $bundle->is_open_for_sale = false;
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'discount_amount' => 'integer',
            'access_days' => 'integer',
            'is_open_for_sale' => 'boolean',
        ];
    }

    /**
     * @param  Builder<Bundle>  $query
     * @return Builder<Bundle>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    /**
     * @param  Builder<Bundle>  $query
     * @return Builder<Bundle>
     */
    public function scopeOpenForSale(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED)
            ->where('is_open_for_sale', true);
    }

    /**
     * @return BelongsToMany<TryoutPackage, $this>
     */
    public function packages(): BelongsToMany
    {
        return $this->belongsToMany(TryoutPackage::class, 'bundle_package', 'bundle_id', 'package_id')
            ->withPivot('position')
            ->withTimestamps()
            ->orderBy('bundle_package.position');
    }

    /**
     * @return BelongsToMany<Video, $this>
     */
    public function videos(): BelongsToMany
    {
        return $this->belongsToMany(Video::class, 'video_bundle', 'bundle_id', 'video_id')
            ->withPivot('sort_order')
            ->withTimestamps()
            ->orderBy('video_bundle.sort_order')
            ->orderBy('videos.sort_order')
            ->orderBy('videos.id');
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'bundle_id');
    }

    /**
     * @return HasMany<Entitlement, $this>
     */
    public function entitlements(): HasMany
    {
        return $this->hasMany(Entitlement::class, 'bundle_id');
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

    public function isOpenForSale(): bool
    {
        return $this->isPublished() && (bool) ($this->is_open_for_sale ?? true);
    }

    public function accessLabel(): string
    {
        if ($this->access_days === null) {
            return 'Akses selamanya';
        }

        return "{$this->access_days} hari";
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

    public function thumbnailUrl(): ?string
    {
        if (! filled($this->thumbnail) || ! Route::has('bundles.thumbnail')) {
            return null;
        }

        return route('bundles.thumbnail', [
            'bundle' => $this,
            'v' => $this->updated_at?->timestamp ?? 1,
        ]);
    }
}
