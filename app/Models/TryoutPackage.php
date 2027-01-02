<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'name',
    'slug',
    'description',
    'thumbnail',
    'instructions',
    'group_url',
    'type',
    'passing_twk',
    'passing_tiu',
    'passing_tkp',
    'price',
    'discount_amount',
    'access_days',
    'status',
    'is_open_for_sale',
    'is_akbar_only',
])]
class TryoutPackage extends Model
{
    public const TYPE_CPNS = 'cpns';

    public const TYPE_KEDINASAN = 'kedinasan';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const DEFAULT_PASSING_GRADES = [
        self::TYPE_CPNS => [
            'passing_twk' => 65,
            'passing_tiu' => 80,
            'passing_tkp' => 166,
        ],
        self::TYPE_KEDINASAN => [
            'passing_twk' => 65,
            'passing_tiu' => 80,
            'passing_tkp' => 156,
        ],
    ];

    protected static function booted(): void
    {
        static::creating(function (self $package): void {
            $defaults = self::defaultPassingGrades((string) ($package->type ?: self::TYPE_CPNS));

            if ($package->passing_twk === null) {
                $package->passing_twk = $defaults['passing_twk'];
            }
            if ($package->passing_tiu === null) {
                $package->passing_tiu = $defaults['passing_tiu'];
            }
            if ($package->passing_tkp === null) {
                $package->passing_tkp = $defaults['passing_tkp'];
            }
        });

        static::saving(function (self $package): void {
            if ($package->status !== self::STATUS_PUBLISHED) {
                $package->is_open_for_sale = false;
            }
        });
    }

    /**
     * @return array{passing_twk: int, passing_tiu: int, passing_tkp: int}
     */
    public static function defaultPassingGrades(string $type): array
    {
        return self::DEFAULT_PASSING_GRADES[$type] ?? self::DEFAULT_PASSING_GRADES[self::TYPE_CPNS];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'passing_twk' => 'integer',
            'passing_tiu' => 'integer',
            'passing_tkp' => 'integer',
            'price' => 'integer',
            'discount_amount' => 'integer',
            'access_days' => 'integer',
            'is_open_for_sale' => 'boolean',
            'is_akbar_only' => 'boolean',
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
     * Paket terbit yang masih dibuka untuk pembelian/pendaftaran peserta baru.
     *
     * @param  Builder<TryoutPackage>  $query
     * @return Builder<TryoutPackage>
     */
    public function scopeOpenForSale(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED)
            ->where('is_open_for_sale', true)
            ->where('is_akbar_only', false);
    }

    /**
     * @param  Builder<TryoutPackage>  $query
     * @return Builder<TryoutPackage>
     */
    public function scopeRegular(Builder $query): Builder
    {
        return $query->where('is_akbar_only', false);
    }

    /**
     * @return HasOne<TryoutAkbar, $this>
     */
    public function tryoutAkbar(): HasOne
    {
        return $this->hasOne(TryoutAkbar::class, 'package_id');
    }

    /**
     * @return BelongsToMany<Bundle, $this>
     */
    public function bundles(): BelongsToMany
    {
        return $this->belongsToMany(Bundle::class, 'bundle_package', 'package_id', 'bundle_id')
            ->withPivot('position')
            ->withTimestamps();
    }

    /**
     * @return BelongsToMany<OfflineClass, $this>
     */
    public function offlineClasses(): BelongsToMany
    {
        return $this->belongsToMany(OfflineClass::class, 'offline_class_package', 'package_id', 'offline_class_id')
            ->withPivot('position')
            ->withTimestamps();
    }

    /**
     * @return BelongsToMany<Video, $this>
     */
    public function videos(): BelongsToMany
    {
        return $this->belongsToMany(Video::class, 'video_package', 'package_id', 'video_id')
            ->withPivot('sort_order')
            ->withTimestamps()
            ->orderBy('video_package.sort_order')
            ->orderBy('videos.sort_order')
            ->orderBy('videos.id');
    }

    /**
     * @return BelongsToMany<Question, $this>
     */
    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(Question::class, 'package_question', 'package_id', 'question_id')
            ->withPivot('position')
            ->withTimestamps()
            ->orderBy('package_question.position');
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

    /**
     * @return HasMany<Attempt, $this>
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(Attempt::class, 'package_id');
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
        return $this->isPublished() && (bool) ($this->is_open_for_sale ?? true) && ! $this->isAkbarOnly();
    }

    public function isAkbarOnly(): bool
    {
        return (bool) ($this->is_akbar_only ?? false);
    }

    public function isClosedForSale(): bool
    {
        return $this->isPublished() && ! $this->isOpenForSale();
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
        if (! filled($this->thumbnail)) {
            return null;
        }

        return route('packages.thumbnail', [
            'package' => $this,
            'v' => $this->updated_at?->timestamp ?? 1,
        ]);
    }
}
