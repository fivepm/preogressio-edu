<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code',
    'name',
    'target_scope',
    'target_package_id',
    'discount_type',
    'discount_value',
    'max_discount',
    'min_purchase',
    'usage_limit',
    'per_user_limit',
    'starts_at',
    'ends_at',
    'is_active',
])]
class PromoCode extends Model
{
    public const SCOPE_ALL = 'all';

    public const SCOPE_TRYOUT_PACKAGE = 'tryout_package';

    public const SCOPE_BUNDLE = 'bundle';

    public const SCOPE_TRYOUT_AKBAR = 'tryout_akbar';

    public const SCOPE_CLASS_PROGRAM = 'class_program';

    /**
     * @var array<string, string>
     */
    public const SCOPES = [
        self::SCOPE_TRYOUT_PACKAGE => 'Paket Try Out',
        self::SCOPE_ALL => 'Semua Produk',
        self::SCOPE_BUNDLE => 'Bundling Paket',
        self::SCOPE_TRYOUT_AKBAR => 'Try Out Akbar',
        self::SCOPE_CLASS_PROGRAM => 'Kelas & Video Belajar',
    ];

    public const TYPE_NOMINAL = 'nominal';

    public const TYPE_PERCENT = 'percent';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'discount_value' => 'integer',
            'max_discount' => 'integer',
            'min_purchase' => 'integer',
            'usage_limit' => 'integer',
            'per_user_limit' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<TryoutPackage, $this>
     */
    public function targetPackage(): BelongsTo
    {
        return $this->belongsTo(TryoutPackage::class, 'target_package_id');
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'promo_code_id');
    }

    public function scopeLabel(): string
    {
        return self::SCOPES[$this->target_scope] ?? $this->target_scope;
    }

    public function discountLabel(): string
    {
        if ($this->discount_type === self::TYPE_PERCENT) {
            $label = "{$this->discount_value}%";
            if ($this->max_discount !== null) {
                $label .= ' (maks. Rp '.number_format($this->max_discount, 0, ',', '.').')';
            }

            return $label;
        }

        return 'Rp '.number_format($this->discount_value, 0, ',', '.');
    }

    public function calculateDiscountFor(int $baseAmount): int
    {
        if ($baseAmount <= 0) {
            return 0;
        }

        if ($this->discount_type === self::TYPE_PERCENT) {
            $raw = (int) floor(($baseAmount * $this->discount_value) / 100);
            if ($this->max_discount !== null) {
                $raw = min($raw, $this->max_discount);
            }

            return min($baseAmount, max(0, $raw));
        }

        return min($baseAmount, max(0, $this->discount_value));
    }
}
