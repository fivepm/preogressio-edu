<?php

namespace App\Services;

use App\Models\Order;
use App\Models\PromoCode;
use App\Models\TryoutPackage;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PromoCodeService
{
    /**
     * Menjalankan validasi kuota promo (dengan lock baris DB + Cache::lock) dan callback pembuatan order secara atomik.
     *
     * @template T
     *
     * @param  callable(array{promo: PromoCode, discount: int, final_amount: int}): T  $callback
     * @return T
     */
    public function withValidatedPromoLock(
        string $rawCode,
        User $user,
        string $scope,
        int $baseAmount,
        callable $callback,
        ?TryoutPackage $package = null,
    ): mixed {
        $normalized = strtoupper(trim($rawCode));
        $lockKey = 'promo:apply:'.sha1($normalized);

        return Cache::lock($lockKey, 10)->block(5, function () use ($rawCode, $user, $scope, $baseAmount, $callback, $package) {
            return DB::transaction(function () use ($rawCode, $user, $scope, $baseAmount, $callback, $package) {
                $result = $this->validateAndCalculate(
                    rawCode: $rawCode,
                    user: $user,
                    scope: $scope,
                    baseAmount: $baseAmount,
                    package: $package,
                    lockForUpdate: true,
                );

                return $callback($result);
            });
        });
    }
    /**
     * @return array{promo: PromoCode, discount: int, final_amount: int}
     */
    public function validateAndCalculate(
        string $rawCode,
        User $user,
        string $scope,
        int $baseAmount,
        ?TryoutPackage $package = null,
        bool $lockForUpdate = false,
    ): array {
        $code = strtoupper(trim($rawCode));
        if ($code === '') {
            throw ValidationException::withMessages([
                'promo_code' => 'Masukkan kode promo terlebih dahulu.',
            ]);
        }

        $query = PromoCode::query()
            ->with('targetPackage:id,name')
            ->where('code', $code);

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        $promo = $query->first();

        if (! $promo) {
            throw ValidationException::withMessages([
                'promo_code' => 'Kode promo tidak ditemukan.',
            ]);
        }

        if (! $promo->is_active) {
            throw ValidationException::withMessages([
                'promo_code' => 'Kode promo sudah tidak aktif.',
            ]);
        }

        $now = now();
        if ($promo->starts_at !== null && $now->lt($promo->starts_at)) {
            throw ValidationException::withMessages([
                'promo_code' => 'Kode promo belum memasuki masa berlaku.',
            ]);
        }

        if ($promo->ends_at !== null && $now->gt($promo->ends_at)) {
            throw ValidationException::withMessages([
                'promo_code' => 'Kode promo sudah melewati masa berlaku.',
            ]);
        }

        if ($promo->target_scope !== PromoCode::SCOPE_ALL && $promo->target_scope !== $scope) {
            $expectedLabel = PromoCode::SCOPES[$scope] ?? $scope;
            throw ValidationException::withMessages([
                'promo_code' => "Kode promo ini tidak berlaku untuk {$expectedLabel} (khusus untuk {$promo->scopeLabel()}).",
            ]);
        }

        if (
            $promo->target_scope === PromoCode::SCOPE_TRYOUT_PACKAGE
            && $promo->target_package_id !== null
            && $package?->id !== $promo->target_package_id
        ) {
            $targetName = $promo->targetPackage?->name ?? 'paket tertentu';
            throw ValidationException::withMessages([
                'promo_code' => "Kode promo ini hanya berlaku untuk paket {$targetName}.",
            ]);
        }

        if ($promo->min_purchase > 0 && $baseAmount < $promo->min_purchase) {
            $minFormatted = 'Rp '.number_format($promo->min_purchase, 0, ',', '.');
            throw ValidationException::withMessages([
                'promo_code' => "Minimal pembelian untuk kode promo ini adalah {$minFormatted}.",
            ]);
        }

        $countedStatuses = [
            Order::STATUS_PAID,
            Order::STATUS_PENDING,
            Order::STATUS_NEEDS_REVIEW,
        ];

        if ($promo->usage_limit !== null) {
            $totalUsed = Order::query()
                ->where('promo_code_id', $promo->id)
                ->whereIn('status', $countedStatuses)
                ->count();

            if ($totalUsed >= $promo->usage_limit) {
                throw ValidationException::withMessages([
                    'promo_code' => 'Kuota pemakaian kode promo ini sudah habis.',
                ]);
            }
        }

        if ($promo->per_user_limit !== null) {
            $userUsed = Order::query()
                ->where('promo_code_id', $promo->id)
                ->where('user_id', $user->id)
                ->whereIn('status', $countedStatuses)
                ->count();

            if ($userUsed >= $promo->per_user_limit) {
                throw ValidationException::withMessages([
                    'promo_code' => 'Kamu sudah mencapai batas pemakaian untuk kode promo ini.',
                ]);
            }
        }

        $discount = $promo->calculateDiscountFor($baseAmount);

        return [
            'promo' => $promo,
            'discount' => $discount,
            'final_amount' => max(0, $baseAmount - $discount),
        ];
    }
}
