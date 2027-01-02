<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Models\Bundle;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PromoCode;
use App\Services\CheckoutService;
use App\Services\EntitlementService;
use App\Services\Paycraft\PaycraftException;
use App\Services\PromoCodeService;
use App\Services\VideoAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BundleCatalogController extends Controller
{
    public function __construct(
        private readonly CheckoutService $checkoutService,
        private readonly EntitlementService $entitlementService,
        private readonly PromoCodeService $promoCodeService,
        private readonly VideoAccessService $videoAccessService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $activePackageIds = $user->entitlements()
            ->active()
            ->pluck('package_id')
            ->unique()
            ->all();

        $bundles = Bundle::query()
            ->openForSale()
            ->with(['packages:id,name,slug,type'])
            ->orderBy('price')
            ->orderBy('name')
            ->get();

        return view('bundles.index', [
            'bundles' => $bundles,
            'activePackageIds' => $activePackageIds,
        ]);
    }

    public function show(Request $request, Bundle $bundle): View
    {
        $user = $request->user();
        $bundle->load(['packages']);

        $packageIds = $bundle->packages->pluck('id')->all();

        $activeEntitlementsByPackage = $user->entitlements()
            ->whereIn('package_id', $packageIds)
            ->active()
            ->orderByDesc('id')
            ->get()
            ->unique('package_id')
            ->keyBy('package_id');

        $hasBundleEntitlement = $user->hasActiveBundleEntitlement($bundle);

        if (! $bundle->isOpenForSale() && ! $hasBundleEntitlement && $activeEntitlementsByPackage->isEmpty()) {
            abort(404);
        }

        $attemptsByPackage = Attempt::query()
            ->where('user_id', $user->id)
            ->whereIn('package_id', $packageIds)
            ->orderBy('number')
            ->get()
            ->groupBy('package_id');

        $ownedPackages = $bundle->packages
            ->filter(fn ($pkg) => $activeEntitlementsByPackage->has($pkg->id))
            ->values();

        $allOwned = $bundle->packages->isNotEmpty()
            && $ownedPackages->count() === $bundle->packages->count();

        $packageProgress = $bundle->packages->map(function ($pkg) use ($activeEntitlementsByPackage, $attemptsByPackage): array {
            $entitlement = $activeEntitlementsByPackage->get($pkg->id);
            $attempts = $attemptsByPackage->get($pkg->id, collect());
            $activeAttempt = $attempts->first(fn (Attempt $a) => $a->isInProgress());
            $finishedAttempts = $attempts->filter(fn (Attempt $a) => $a->isFinished())->values();
            $firstFinished = $finishedAttempts->first();
            $latestFinished = $finishedAttempts->last();

            $status = 'locked';
            if ($entitlement !== null) {
                if ($activeAttempt !== null) {
                    $status = 'in_progress';
                } elseif ($finishedAttempts->isNotEmpty()) {
                    $status = 'completed';
                } else {
                    $status = 'ready';
                }
            }

            return [
                'package' => $pkg,
                'entitlement' => $entitlement,
                'status' => $status,
                'active_attempt' => $activeAttempt,
                'first_finished' => $firstFinished,
                'latest_finished' => $latestFinished,
                'finished_count' => $finishedAttempts->count(),
            ];
        });

        $completedCount = $packageProgress->where('status', 'completed')->count();
        $totalPackages = $packageProgress->count();

        $enabledMethods = config('paycraft.enabled_methods', [Payment::METHOD_QRIS]);
        $vaEnabled = in_array(Payment::METHOD_VA, $enabledMethods, true);
        $qrisEnabled = in_array(Payment::METHOD_QRIS, $enabledMethods, true);

        $paymentMethods = ['va' => [], 'qris' => null];
        $paymentMethodsError = null;

        if (! $allOwned && ! $bundle->isFree() && $bundle->isOpenForSale()) {
            try {
                $fetched = $this->checkoutService->getPaymentMethods();
                $paymentMethods = [
                    'va' => $vaEnabled ? $fetched['va'] : [],
                    'qris' => $qrisEnabled ? ($fetched['qris'] ?? ['name' => 'QRIS', 'admin_fee' => null]) : null,
                ];
            } catch (PaycraftException) {
                if ($qrisEnabled && ! $vaEnabled) {
                    $paymentMethods['qris'] = ['name' => 'QRIS', 'admin_fee' => null];
                } else {
                    $paymentMethodsError = 'Daftar metode pembayaran sedang tidak dapat dimuat. Coba beberapa saat lagi.';
                }
            }
        }

        $accessibleVideos = $this->videoAccessService->accessibleVideosForBundle($user, $bundle);
        $videoProgressMap = $this->videoAccessService->progressMapForUser($user, $accessibleVideos);

        return view('bundles.show', [
            'bundle' => $bundle,
            'packageProgress' => $packageProgress,
            'ownedPackages' => $ownedPackages,
            'allOwned' => $allOwned,
            'hasBundleEntitlement' => $hasBundleEntitlement,
            'completedCount' => $completedCount,
            'totalPackages' => $totalPackages,
            'paymentMethods' => $paymentMethods,
            'paymentMethodsError' => $paymentMethodsError,
            'accessibleVideos' => $accessibleVideos,
            'videoProgressMap' => $videoProgressMap,
        ]);
    }

    public function checkPromo(Request $request, Bundle $bundle): JsonResponse
    {
        abort_unless($bundle->isOpenForSale(), 404);

        $user = $request->user();
        $code = (string) $request->input('promo_code', '');

        try {
            $result = $this->promoCodeService->validateAndCalculate(
                rawCode: $code,
                user: $user,
                scope: PromoCode::SCOPE_BUNDLE,
                baseAmount: $bundle->effectivePrice(),
            );
        } catch (ValidationException $e) {
            return response()->json([
                'valid' => false,
                'message' => collect($e->errors())->flatten()->first() ?: 'Kode promo tidak valid.',
            ], 422);
        }

        return response()->json([
            'valid' => true,
            'code' => $result['promo']->code,
            'name' => $result['promo']->name,
            'discount' => $result['discount'],
            'final_amount' => $result['final_amount'],
            'formatted_discount' => '-Rp '.number_format($result['discount'], 0, ',', '.'),
            'formatted_final_amount' => $result['final_amount'] === 0
                ? 'Gratis'
                : 'Rp '.number_format($result['final_amount'], 0, ',', '.'),
            'message' => "Promo {$result['promo']->code} diterapkan ({$result['promo']->name}).",
        ]);
    }

    public function checkout(Request $request, Bundle $bundle): RedirectResponse
    {
        abort_unless($bundle->isOpenForSale(), 404);

        $user = $request->user();
        $bundle->load('packages:id');

        if ($bundle->isFree()) {
            $this->entitlementService->grantFromFreeBundle($user, $bundle);

            return redirect()
                ->route('bundles.show', $bundle)
                ->with('status', "Akses gratis untuk paket belajar {$bundle->name} berhasil diaktifkan.");
        }

        $enabledMethods = config('paycraft.enabled_methods', [Payment::METHOD_QRIS]);
        if (count($enabledMethods) === 1 && ! $request->filled('method')) {
            $request->merge(['method' => $enabledMethods[0]]);
        }

        $validated = $request->validate([
            'method' => ['required', Rule::in($enabledMethods)],
            'bank_code' => [
                Rule::requiredIf(fn () => $request->input('method') === Payment::METHOD_VA),
                'nullable',
                'string',
                'max:30',
            ],
            'promo_code' => ['nullable', 'string', 'max:50'],
        ], [
            'method.required' => 'Pilih metode pembayaran terlebih dahulu.',
            'method.in' => 'Metode pembayaran yang dipilih saat ini tidak tersedia.',
            'bank_code.required' => 'Pilih bank Virtual Account terlebih dahulu.',
        ]);

        $promo = null;
        $promoDiscount = 0;
        $rawPromoCode = trim((string) ($validated['promo_code'] ?? ''));

        if ($rawPromoCode !== '') {
            $preview = $this->promoCodeService->validateAndCalculate(
                rawCode: $rawPromoCode,
                user: $user,
                scope: PromoCode::SCOPE_BUNDLE,
                baseAmount: $bundle->effectivePrice(),
            );
            $promo = $preview['promo'];
            $promoDiscount = $preview['discount'];

            if ($preview['final_amount'] === 0) {
                $this->promoCodeService->withValidatedPromoLock(
                    rawCode: $rawPromoCode,
                    user: $user,
                    scope: PromoCode::SCOPE_BUNDLE,
                    baseAmount: $bundle->effectivePrice(),
                    callback: function (array $lockedResult) use ($user, $bundle): void {
                        $order = Order::query()->create([
                            'user_id' => $user->id,
                            'item_type' => Order::ITEM_TYPE_BUNDLE,
                            'package_id' => null,
                            'bundle_id' => $bundle->id,
                            'promo_code_id' => $lockedResult['promo']->id,
                            'promo_code' => $lockedResult['promo']->code,
                            'ref_client' => 'PRG-BND-PRM-'.$user->id.'-'.$bundle->id.'-'.now()->format('ymdHis').'-'.strtoupper(Str::random(4)),
                            'original_amount' => $bundle->effectivePrice(),
                            'promo_discount' => $lockedResult['discount'],
                            'amount' => 0,
                            'admin_fee' => 0,
                            'grand_total' => 0,
                            'status' => Order::STATUS_PAID,
                            'paid_at' => now(),
                        ]);

                        $this->entitlementService->grantAllFromOrder($order);
                    },
                );

                return redirect()
                    ->route('bundles.show', $bundle)
                    ->with('status', "Promo {$promo->code} berhasil diterapkan! Semua paket di dalam {$bundle->name} sekarang aktif.");
            }
        }

        try {
            $order = $this->checkoutService->createOrReuseBundleOrder(
                user: $user,
                bundle: $bundle,
                method: $validated['method'],
                bankCode: $validated['bank_code'] ?? null,
                promo: $promo,
                promoDiscount: $promoDiscount,
            );
        } catch (PaycraftException) {
            return redirect()
                ->route('bundles.show', $bundle)
                ->with('error', 'Gagal membuat tagihan pembayaran ke Paycraft. Silakan coba lagi beberapa saat.');
        }

        return redirect()->route('orders.show', $order);
    }
}
