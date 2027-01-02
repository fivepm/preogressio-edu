<?php

namespace App\Services;

use App\Models\Bundle;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PromoCode;
use App\Models\TryoutAkbar;
use App\Models\TryoutPackage;
use App\Models\User;
use App\Services\Paycraft\PaycraftClient;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public const PAYMENT_METHODS_CACHE_KEY = 'paycraft.payment_methods.v1';

    public function __construct(
        private readonly PaycraftClient $paycraft,
        private readonly PromoCodeService $promoCodeService,
    ) {}

    /**
     * Mengambil metode pembayaran dari Paycraft dan menyimpannya di cache selama 10 menit.
     *
     * @return array{va: list<array{bank_code: string, name: string, admin_fee: ?int}>, qris: ?array{name: string, admin_fee: ?int}}
     */
    public function getPaymentMethods(): array
    {
        $ttl = (int) config('paycraft.payment_methods_cache_ttl', 600);

        $raw = Cache::remember(
            self::PAYMENT_METHODS_CACHE_KEY,
            $ttl,
            fn (): array => $this->paycraft->getPaymentMethods(),
        );

        return $this->normalizePaymentMethods($raw);
    }

    /**
     * Membuat atau menggunakan ulang order pending untuk paket, metode, dan kode promo yang sama.
     * Harga selalu diambil dari database ($package->effectivePrice()).
     */
    public function createOrReuseOrder(
        User $user,
        TryoutPackage $package,
        string $method,
        ?string $bankCode = null,
        ?PromoCode $promo = null,
        int $promoDiscount = 0,
    ): Order {
        if (! $package->isOpenForSale()) {
            throw ValidationException::withMessages([
                'package' => 'Paket ini sedang tidak dibuka untuk pembelian baru.',
            ]);
        }

        if ($user->hasActiveEntitlement($package)) {
            throw ValidationException::withMessages([
                'package' => 'Kamu sudah memiliki akses aktif untuk paket ini.',
            ]);
        }

        $normalizedMethod = strtolower(trim($method));
        $normalizedBankCode = $normalizedMethod === Payment::METHOD_VA && $bankCode !== null
            ? strtoupper(trim($bankCode))
            : null;

        $originalAmount = $package->effectivePrice();
        $appliedDiscount = $promo !== null ? min($originalAmount, max(0, $promoDiscount)) : 0;
        $amount = max(0, $originalAmount - $appliedDiscount);

        $existingOrder = $this->findReusablePendingOrder(
            $user,
            $package,
            $normalizedMethod,
            $normalizedBankCode,
            $promo?->id,
            $amount,
        );

        if ($existingOrder !== null) {
            return $existingOrder;
        }

        $refClient = $this->generateRefClient($user->id, $package->id, $normalizedMethod);

        if ($normalizedMethod === Payment::METHOD_VA) {
            $callbackVa = config('paycraft.callback_url_va')
                ?: (Route::has('webhooks.paycraft.va') ? route('webhooks.paycraft.va') : null);
            $payload = array_filter([
                'bank_code' => $normalizedBankCode,
                'ref_client' => $refClient,
                'amount' => $amount,
                'note' => "Pembayaran {$package->name}",
                'callback_url' => $callbackVa,
            ], static fn ($value) => $value !== null && $value !== '');

            $provider = $this->paycraft->createVaPayment($payload);
        } else {
            $callbackQris = config('paycraft.callback_url_qris')
                ?: (Route::has('webhooks.paycraft.qris') ? route('webhooks.paycraft.qris') : null);
            $payload = array_filter([
                'ref_client' => $refClient,
                'amount' => $amount,
                'callback_url' => $callbackQris,
            ], static fn ($value) => $value !== null && $value !== '');

            $provider = $this->paycraft->createQrisPayment($payload);
        }

        $adminFee = $provider['admin_fee'] ?? 0;
        $grandTotal = $provider['grand_total'] ?? ($amount + $adminFee);
        $expiresAt = $this->resolveExpiresAt($provider['expired_at'], $normalizedMethod);

        return DB::transaction(function () use (
            $user,
            $package,
            $promo,
            $refClient,
            $originalAmount,
            $appliedDiscount,
            $amount,
            $adminFee,
            $grandTotal,
            $expiresAt,
            $normalizedMethod,
            $normalizedBankCode,
            $provider,
        ): Order {
            if ($promo !== null) {
                $this->promoCodeService->validateAndCalculate(
                    rawCode: $promo->code,
                    user: $user,
                    scope: PromoCode::SCOPE_TRYOUT_PACKAGE,
                    baseAmount: $originalAmount,
                    package: $package,
                    lockForUpdate: true,
                );
            }

            $order = Order::query()->create([
                'user_id' => $user->id,
                'item_type' => Order::ITEM_TYPE_PACKAGE,
                'package_id' => $package->id,
                'promo_code_id' => $promo?->id,
                'promo_code' => $promo?->code,
                'ref_client' => $refClient,
                'original_amount' => $originalAmount,
                'promo_discount' => $appliedDiscount,
                'amount' => $amount,
                'admin_fee' => $adminFee,
                'grand_total' => $grandTotal,
                'status' => Order::STATUS_PENDING,
                'expires_at' => $expiresAt,
            ]);

            $order->payment()->create([
                'method' => $normalizedMethod,
                'bank_code' => $normalizedBankCode,
                'ref' => $provider['ref'],
                'va_number' => $provider['va_number'],
                'qris_data' => $provider['qris_data'],
                'checkout_url' => $provider['checkout_url'],
                'provider_status' => $provider['status'] ?? 'pending',
                'raw_response' => $provider['raw'],
            ]);

            return $order->load(['package', 'payment']);
        });
    }

    /**
     * Membuat atau menggunakan ulang order pending untuk Paket Belajar (Bundling).
     */
    public function createOrReuseBundleOrder(
        User $user,
        Bundle $bundle,
        string $method,
        ?string $bankCode = null,
        ?PromoCode $promo = null,
        int $promoDiscount = 0,
    ): Order {
        if (! $bundle->isOpenForSale()) {
            throw ValidationException::withMessages([
                'bundle' => 'Paket belajar ini sedang tidak dibuka untuk pembelian baru.',
            ]);
        }

        $normalizedMethod = strtolower(trim($method));
        $normalizedBankCode = $normalizedMethod === Payment::METHOD_VA && $bankCode !== null
            ? strtoupper(trim($bankCode))
            : null;

        $originalAmount = $bundle->effectivePrice();
        $appliedDiscount = $promo !== null ? min($originalAmount, max(0, $promoDiscount)) : 0;
        $amount = max(0, $originalAmount - $appliedDiscount);

        $existingOrder = Order::query()
            ->with(['bundle', 'payment'])
            ->where('user_id', $user->id)
            ->where('item_type', Order::ITEM_TYPE_BUNDLE)
            ->where('bundle_id', $bundle->id)
            ->where('status', Order::STATUS_PENDING)
            ->where('amount', $amount)
            ->when(
                $promo === null,
                fn ($q) => $q->whereNull('promo_code_id'),
                fn ($q) => $q->where('promo_code_id', $promo->id),
            )
            ->where(function ($query) {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->whereHas('payment', function ($query) use ($normalizedMethod, $normalizedBankCode) {
                $query->where('method', $normalizedMethod);
                if ($normalizedMethod === Payment::METHOD_VA) {
                    $query->where('bank_code', $normalizedBankCode);
                }
            })
            ->latest('id')
            ->first();

        if ($existingOrder !== null) {
            return $existingOrder;
        }

        $prefix = $normalizedMethod === Payment::METHOD_VA ? 'VA' : 'QR';
        $refClient = "PRG-BND-{$prefix}-{$user->id}-{$bundle->id}-".now()->format('ymdHis').'-'.strtoupper(Str::random(4));

        $provider = $this->createPaycraftInvoice(
            method: $normalizedMethod,
            bankCode: $normalizedBankCode,
            refClient: $refClient,
            amount: $amount,
            note: "Pembayaran {$bundle->name}",
        );

        $adminFee = $provider['admin_fee'] ?? 0;
        $grandTotal = $provider['grand_total'] ?? ($amount + $adminFee);
        $expiresAt = $this->resolveExpiresAt($provider['expired_at'], $normalizedMethod);

        $persist = function () use (
            $user,
            $bundle,
            $promo,
            $refClient,
            $originalAmount,
            $appliedDiscount,
            $amount,
            $adminFee,
            $grandTotal,
            $expiresAt,
            $normalizedMethod,
            $normalizedBankCode,
            $provider,
        ): Order {
            $order = Order::query()->create([
                'user_id' => $user->id,
                'item_type' => Order::ITEM_TYPE_BUNDLE,
                'package_id' => null,
                'bundle_id' => $bundle->id,
                'promo_code_id' => $promo?->id,
                'promo_code' => $promo?->code,
                'ref_client' => $refClient,
                'original_amount' => $originalAmount,
                'promo_discount' => $appliedDiscount,
                'amount' => $amount,
                'admin_fee' => $adminFee,
                'grand_total' => $grandTotal,
                'status' => Order::STATUS_PENDING,
                'expires_at' => $expiresAt,
            ]);

            $order->payment()->create([
                'method' => $normalizedMethod,
                'bank_code' => $normalizedBankCode,
                'ref' => $provider['ref'],
                'va_number' => $provider['va_number'],
                'qris_data' => $provider['qris_data'],
                'checkout_url' => $provider['checkout_url'],
                'provider_status' => $provider['status'] ?? 'pending',
                'raw_response' => $provider['raw'],
            ]);

            return $order->load(['bundle', 'payment']);
        };

        if ($promo !== null) {
            return $this->promoCodeService->withValidatedPromoLock(
                rawCode: $promo->code,
                user: $user,
                scope: PromoCode::SCOPE_BUNDLE,
                baseAmount: $originalAmount,
                callback: fn () => $persist(),
            );
        }

        return DB::transaction($persist);
    }

    /**
     * Membuat atau menggunakan ulang order pending untuk Try Out Akbar.
     * Batas pendaftaran dicek di server (105 menit sebelum jadwal selesai) dan expires_at dipotong agar tidak melewatinya.
     */
    public function createOrReuseAkbarOrder(
        User $user,
        TryoutAkbar $akbar,
        string $method,
        ?string $bankCode = null,
        ?PromoCode $promo = null,
        int $promoDiscount = 0,
    ): Order {
        if (! $akbar->isRegistrationOpen()) {
            throw ValidationException::withMessages([
                'akbar' => 'Pendaftaran Try Out Akbar ini sudah ditutup.',
            ]);
        }

        if ($user->hasActiveAkbarEntitlement($akbar)) {
            throw ValidationException::withMessages([
                'akbar' => 'Kamu sudah terdaftar pada Try Out Akbar ini.',
            ]);
        }

        $normalizedMethod = strtolower(trim($method));
        $normalizedBankCode = $normalizedMethod === Payment::METHOD_VA && $bankCode !== null
            ? strtoupper(trim($bankCode))
            : null;

        $originalAmount = $akbar->effectivePrice();
        $appliedDiscount = $promo !== null ? min($originalAmount, max(0, $promoDiscount)) : 0;
        $amount = max(0, $originalAmount - $appliedDiscount);
        $registrationClosesAt = $akbar->registrationClosesAt();

        $existingOrder = Order::query()
            ->with(['tryoutAkbar', 'payment'])
            ->where('user_id', $user->id)
            ->where('item_type', Order::ITEM_TYPE_AKBAR)
            ->where('tryout_akbar_id', $akbar->id)
            ->where('status', Order::STATUS_PENDING)
            ->where('amount', $amount)
            ->when(
                $promo === null,
                fn ($q) => $q->whereNull('promo_code_id'),
                fn ($q) => $q->where('promo_code_id', $promo->id),
            )
            ->where(function ($query) {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->whereHas('payment', function ($query) use ($normalizedMethod, $normalizedBankCode) {
                $query->where('method', $normalizedMethod);
                if ($normalizedMethod === Payment::METHOD_VA) {
                    $query->where('bank_code', $normalizedBankCode);
                }
            })
            ->latest('id')
            ->first();

        if ($existingOrder !== null) {
            if ($existingOrder->expires_at === null || $existingOrder->expires_at->gt($registrationClosesAt)) {
                $existingOrder->update(['expires_at' => $registrationClosesAt]);
            }

            return $existingOrder;
        }

        $prefix = $normalizedMethod === Payment::METHOD_VA ? 'VA' : 'QR';
        $refClient = "PRG-AKB-{$prefix}-{$user->id}-{$akbar->id}-".now()->format('ymdHis').'-'.strtoupper(Str::random(4));

        $provider = $this->createPaycraftInvoice(
            method: $normalizedMethod,
            bankCode: $normalizedBankCode,
            refClient: $refClient,
            amount: $amount,
            note: "Pendaftaran {$akbar->name}",
        );

        $adminFee = $provider['admin_fee'] ?? 0;
        $grandTotal = $provider['grand_total'] ?? ($amount + $adminFee);
        $expiresAt = $this->resolveExpiresAt($provider['expired_at'], $normalizedMethod);
        if ($expiresAt->gt($registrationClosesAt)) {
            $expiresAt = $registrationClosesAt->copy();
        }

        $persist = function () use (
            $user,
            $akbar,
            $promo,
            $refClient,
            $originalAmount,
            $appliedDiscount,
            $amount,
            $adminFee,
            $grandTotal,
            $expiresAt,
            $normalizedMethod,
            $normalizedBankCode,
            $provider,
        ): Order {
            if (! $akbar->isRegistrationOpen()) {
                throw ValidationException::withMessages([
                    'akbar' => 'Pendaftaran Try Out Akbar ini sudah ditutup.',
                ]);
            }

            $order = Order::query()->create([
                'user_id' => $user->id,
                'item_type' => Order::ITEM_TYPE_AKBAR,
                'package_id' => null,
                'tryout_akbar_id' => $akbar->id,
                'promo_code_id' => $promo?->id,
                'promo_code' => $promo?->code,
                'ref_client' => $refClient,
                'original_amount' => $originalAmount,
                'promo_discount' => $appliedDiscount,
                'amount' => $amount,
                'admin_fee' => $adminFee,
                'grand_total' => $grandTotal,
                'status' => Order::STATUS_PENDING,
                'expires_at' => $expiresAt,
            ]);

            $order->payment()->create([
                'method' => $normalizedMethod,
                'bank_code' => $normalizedBankCode,
                'ref' => $provider['ref'],
                'va_number' => $provider['va_number'],
                'qris_data' => $provider['qris_data'],
                'checkout_url' => $provider['checkout_url'],
                'provider_status' => $provider['status'] ?? 'pending',
                'raw_response' => $provider['raw'],
            ]);

            return $order->load(['tryoutAkbar', 'payment']);
        };

        if ($promo !== null) {
            return $this->promoCodeService->withValidatedPromoLock(
                rawCode: $promo->code,
                user: $user,
                scope: PromoCode::SCOPE_TRYOUT_AKBAR,
                baseAmount: $originalAmount,
                callback: fn () => $persist(),
            );
        }

        return DB::transaction($persist);
    }

    /**
     * @return array<string, mixed>
     */
    protected function createPaycraftInvoice(
        string $method,
        ?string $bankCode,
        string $refClient,
        int $amount,
        string $note,
    ): array {
        if ($method === Payment::METHOD_VA) {
            $callbackVa = config('paycraft.callback_url_va')
                ?: (Route::has('webhooks.paycraft.va') ? route('webhooks.paycraft.va') : null);
            $payload = array_filter([
                'bank_code' => $bankCode,
                'ref_client' => $refClient,
                'amount' => $amount,
                'note' => $note,
                'callback_url' => $callbackVa,
            ], static fn ($value) => $value !== null && $value !== '');

            return $this->paycraft->createVaPayment($payload);
        }

        $callbackQris = config('paycraft.callback_url_qris')
            ?: (Route::has('webhooks.paycraft.qris') ? route('webhooks.paycraft.qris') : null);
        $payload = array_filter([
            'ref_client' => $refClient,
            'amount' => $amount,
            'callback_url' => $callbackQris,
        ], static fn ($value) => $value !== null && $value !== '');

        return $this->paycraft->createQrisPayment($payload);
    }

    private function findReusablePendingOrder(
        User $user,
        TryoutPackage $package,
        string $method,
        ?string $bankCode,
        ?int $promoCodeId,
        int $expectedAmount,
    ): ?Order {
        return Order::query()
            ->with(['package', 'payment'])
            ->where('user_id', $user->id)
            ->where('package_id', $package->id)
            ->where('status', Order::STATUS_PENDING)
            ->where('amount', $expectedAmount)
            ->when(
                $promoCodeId === null,
                fn ($q) => $q->whereNull('promo_code_id'),
                fn ($q) => $q->where('promo_code_id', $promoCodeId),
            )
            ->where(function ($query) {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->whereHas('payment', function ($query) use ($method, $bankCode) {
                $query->where('method', $method);
                if ($method === Payment::METHOD_VA) {
                    $query->where('bank_code', $bankCode);
                }
            })
            ->latest('id')
            ->first();
    }

    private function generateRefClient(int $userId, int $packageId, string $method): string
    {
        $prefix = $method === Payment::METHOD_VA ? 'VA' : 'QR';
        $timestamp = now()->format('ymdHis');
        $random = strtoupper(Str::random(4));

        return "PRG-{$prefix}-{$userId}-{$packageId}-{$timestamp}-{$random}";
    }

    private function resolveExpiresAt(?string $expiredAt, string $method): Carbon
    {
        if ($expiredAt !== null && $expiredAt !== '') {
            try {
                return Carbon::parse($expiredAt)->setTimezone(config('app.timezone', 'UTC'));
            } catch (\Throwable) {
                // Fallback ke durasi bawaan jika format tanggal dari provider tidak valid.
            }
        }

        return $method === Payment::METHOD_VA
            ? now()->addHours(24)
            : now()->addMinutes(30);
    }

    /**
     * @param  array<int|string, mixed>  $raw
     * @return array{va: list<array{bank_code: string, name: string, admin_fee: ?int}>, qris: ?array{name: string, admin_fee: ?int}}
     */
    private function normalizePaymentMethods(array $raw): array
    {
        $vaMethods = [];
        $qrisMethod = null;

        $items = $raw['data'] ?? $raw;
        if (! is_array($items)) {
            return ['va' => [], 'qris' => null];
        }

        if (isset($items['va']) && is_array($items['va'])) {
            foreach ($items['va'] as $bank) {
                if (! is_array($bank)) {
                    continue;
                }
                $code = strtoupper((string) ($bank['bank_code'] ?? $bank['code'] ?? ''));
                if ($code === '') {
                    continue;
                }
                $vaMethods[] = [
                    'bank_code' => $code,
                    'name' => (string) ($bank['name'] ?? "Virtual Account {$code}"),
                    'admin_fee' => isset($bank['admin_fee']) ? (int) $bank['admin_fee'] : (isset($bank['fee']) ? (int) $bank['fee'] : null),
                ];
            }
        }

        if (isset($items['qris'])) {
            if (is_array($items['qris'])) {
                $qrisMethod = [
                    'name' => (string) ($items['qris']['name'] ?? 'QRIS'),
                    'admin_fee' => isset($items['qris']['admin_fee']) ? (int) $items['qris']['admin_fee'] : (isset($items['qris']['fee']) ? (int) $items['qris']['fee'] : null),
                ];
            } elseif ($items['qris'] === true) {
                $qrisMethod = ['name' => 'QRIS', 'admin_fee' => null];
            }
        }

        if ($vaMethods === [] && $qrisMethod === null && array_is_list($items)) {
            foreach ($items as $entry) {
                if (! is_array($entry)) {
                    continue;
                }
                $type = strtolower((string) ($entry['type'] ?? $entry['method'] ?? ''));
                $code = strtoupper((string) ($entry['bank_code'] ?? $entry['code'] ?? ''));
                $fee = isset($entry['admin_fee']) ? (int) $entry['admin_fee'] : (isset($entry['fee']) ? (int) $entry['fee'] : null);

                if ($type === 'qris' || $code === 'QRIS') {
                    $qrisMethod = [
                        'name' => (string) ($entry['name'] ?? 'QRIS'),
                        'admin_fee' => $fee,
                    ];

                    continue;
                }

                if ($code !== '') {
                    $vaMethods[] = [
                        'bank_code' => $code,
                        'name' => (string) ($entry['name'] ?? "Virtual Account {$code}"),
                        'admin_fee' => $fee,
                    ];
                }
            }
        }

        return [
            'va' => $vaMethods,
            'qris' => $qrisMethod,
        ];
    }
}
