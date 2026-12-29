<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'slug',
    'description',
    'type',
    'price',
    'access_days',
    'status',
])]
class TryoutPackage extends Model
{
    public const TYPE_CPNS = 'cpns';

    public const TYPE_KEDINASAN = 'kedinasan';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'access_days' => 'integer',
        ];
    }

    /**
     * @param  Builder<TryoutPackage>  $query
     * @return Builder<TryoutPackage>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'package_id');
    }

    /**
     * @return HasMany<Entitlement, $this>
     */
    public function entitlements(): HasMany
    {
        return $this->hasMany(Entitlement::class, 'package_id');
    }

    public function isFree(): bool
    {
        return $this->price === 0;
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_KEDINASAN => 'Sekolah Kedinasan',
            default => 'CPNS',
        };
    }

    public function accessLabel(): string
    {
        if ($this->access_days === null) {
            return 'Akses selamanya';
        }

        return "{$this->access_days} hari";
    }

    public function formattedPrice(): string
    {
        if ($this->isFree()) {
            return 'Gratis';
        }

        return 'Rp '.number_format($this->price, 0, ',', '.');
    }
}
