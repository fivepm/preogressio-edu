<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'user_id',
    'item_type',
    'package_id',
    'bundle_id',
    'tryout_akbar_id',
    'offline_class_id',
    'promo_code_id',
    'promo_code',
    'ref_client',
    'original_amount',
    'promo_discount',
    'amount',
    'admin_fee',
    'grand_total',
    'status',
    'expires_at',
    'paid_at',
])]
class Order extends Model
{
    public const ITEM_TYPE_PACKAGE = 'package';

    public const ITEM_TYPE_BUNDLE = 'bundle';

    public const ITEM_TYPE_AKBAR = 'akbar';

    public const ITEM_TYPE_CLASS = 'class';

    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_NEEDS_REVIEW = 'needs_review';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'original_amount' => 'integer',
            'promo_discount' => 'integer',
            'amount' => 'integer',
            'admin_fee' => 'integer',
            'grand_total' => 'integer',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<PromoCode, $this>
     */
    public function promo(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class, 'promo_code_id');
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

    /**
     * @return HasOne<Payment, $this>
     */
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    /**
     * @return HasOne<Entitlement, $this>
     */
    public function entitlement(): HasOne
    {
        return $this->hasOne(Entitlement::class);
    }

    /**
     * @return HasMany<Entitlement, $this>
     */
    public function entitlements(): HasMany
    {
        return $this->hasMany(Entitlement::class);
    }

    public function resolvedItemType(): string
    {
        if (filled($this->item_type)) {
            return (string) $this->item_type;
        }

        if ($this->offline_class_id !== null) {
            return self::ITEM_TYPE_CLASS;
        }

        if ($this->tryout_akbar_id !== null) {
            return self::ITEM_TYPE_AKBAR;
        }

        if ($this->bundle_id !== null) {
            return self::ITEM_TYPE_BUNDLE;
        }

        return self::ITEM_TYPE_PACKAGE;
    }

    public function isPackageOrder(): bool
    {
        return $this->resolvedItemType() === self::ITEM_TYPE_PACKAGE;
    }

    public function isBundleOrder(): bool
    {
        return $this->resolvedItemType() === self::ITEM_TYPE_BUNDLE;
    }

    public function isAkbarOrder(): bool
    {
        return $this->resolvedItemType() === self::ITEM_TYPE_AKBAR;
    }

    public function isClassOrder(): bool
    {
        return $this->resolvedItemType() === self::ITEM_TYPE_CLASS;
    }

    public function itemName(): string
    {
        return match ($this->resolvedItemType()) {
            self::ITEM_TYPE_BUNDLE => $this->bundle?->name ?? 'Paket Belajar',
            self::ITEM_TYPE_AKBAR => $this->tryoutAkbar?->name ?? 'Try Out Akbar',
            self::ITEM_TYPE_CLASS => $this->offlineClass?->name ?? 'Kelas Offline',
            default => $this->package?->name ?? 'Paket Try Out',
        };
    }

    public function itemTypeLabel(): string
    {
        return match ($this->resolvedItemType()) {
            self::ITEM_TYPE_BUNDLE => 'Paket Belajar',
            self::ITEM_TYPE_AKBAR => 'Try Out Akbar',
            self::ITEM_TYPE_CLASS => 'Kelas Offline',
            default => 'Paket Try Out',
        };
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function isExpired(): bool
    {
        return $this->status === self::STATUS_EXPIRED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function isNeedsReview(): bool
    {
        return $this->status === self::STATUS_NEEDS_REVIEW;
    }

    public function isStillPayable(): bool
    {
        if (! $this->isPending()) {
            return false;
        }

        return $this->expires_at === null || $this->expires_at->isFuture();
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PAID => 'Lunas',
            self::STATUS_EXPIRED => 'Kedaluwarsa',
            self::STATUS_FAILED => 'Gagal',
            self::STATUS_CANCELLED => 'Dibatalkan',
            self::STATUS_NEEDS_REVIEW => 'Perlu Tinjauan',
            default => 'Menunggu Pembayaran',
        };
    }
}
