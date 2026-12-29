<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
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
     * Membuat atau menggunakan ulang order pending untuk paket dan metode yang sama.
     * Harga selalu diambil dari database ($package->price).
     */
    public function createOrReuseOrder(
        User $user,
        TryoutPackage $package,
        string $method,
        ?string $bankCode = null,
    ): Order {
        if (! $package->isPublished()) {
            throw ValidationException::withMessages([
                'package' => 'Paket belum tersedia untuk dibeli.',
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

        $existingOrder = $this->findReusablePendingOrder(
            $user,
            $package,
            $normalizedMethod,
            $normalizedBankCode,
        );

        if ($existingOrder !== null) {
            return $existingOrder;
        }

        $amount = $package->price;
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
            $refClient,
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
                'package_id' => $package->id,
                'ref_client' => $refClient,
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

    private function findReusablePendingOrder(
        User $user,
        TryoutPackage $package,
        string $method,
        ?string $bankCode,
    ): ?Order {
        return Order::query()
            ->with(['package', 'payment'])
            ->where('user_id', $user->id)
            ->where('package_id', $package->id)
            ->where('status', Order::STATUS_PENDING)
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
