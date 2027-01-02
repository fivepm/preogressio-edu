<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PromoCode;
use App\Models\TryoutPackage;
use App\Services\CheckoutService;
use App\Services\EntitlementService;
use App\Services\ExamAttemptService;
use App\Services\ExamScoringService;
use App\Services\PackageCompositionService;
use App\Services\Paycraft\PaycraftException;
use App\Services\PromoCodeService;
use App\Services\VideoAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PackageCatalogController extends Controller
{
    public function __construct(
        private readonly CheckoutService $checkoutService,
        private readonly EntitlementService $entitlementService,
        private readonly ExamAttemptService $examAttemptService,
        private readonly ExamScoringService $examScoringService,
        private readonly PackageCompositionService $compositionService,
        private readonly PromoCodeService $promoCodeService,
        private readonly VideoAccessService $videoAccessService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $activePackageIds = $user->entitlements()
            ->active()
            ->pluck('package_id')
            ->all();

        $packages = TryoutPackage::query()
            ->openForSale()
            ->when($activePackageIds !== [], fn ($q) => $q->whereNotIn('id', $activePackageIds))
            ->orderBy('price')
            ->orderBy('name')
            ->get();

        return view('packages.index', [
            'packages' => $packages,
            'hasOwnedPackages' => $activePackageIds !== [],
        ]);
    }

    public function myPackages(Request $request): View
    {
        $user = $request->user();

        $entitlements = $user->entitlements()
            ->active()
            ->with('package')
            ->latest('id')
            ->get()
            ->filter(fn ($entitlement) => $entitlement->package !== null)
            ->unique('package_id')
            ->values();

        return view('packages.mine', [
            'entitlements' => $entitlements,
        ]);
    }

    public function show(Request $request, TryoutPackage $package): View
    {
        $user = $request->user();

        $activeAttempt = $this->examAttemptService->findActiveAttempt($user, $package);
        if ($activeAttempt !== null && $activeAttempt->isPastGraceDeadline()) {
            $this->examScoringService->finalize($activeAttempt);
            $activeAttempt = null;
        }

        $activeEntitlement = $user->entitlements()
            ->where('package_id', $package->id)
            ->active()
            ->latest('id')
            ->first();

        $finishedAttempts = Attempt::query()
            ->where('user_id', $user->id)
            ->where('package_id', $package->id)
            ->finished()
            ->orderByDesc('number')
            ->get();

        // Izinkan peserta membuka detail jika paket masih dibuka untuk pembelian, atau jika peserta sudah punya akses/pengerjaan.
        if (! $package->isOpenForSale() && $activeEntitlement === null && $activeAttempt === null && $finishedAttempts->isEmpty()) {
            abort(404);
        }

        $packageSummary = $this->compositionService->summary($package);
        $packageReady = (bool) $packageSummary['can_publish'];

        $enabledMethods = config('paycraft.enabled_methods', [Payment::METHOD_QRIS]);
        $vaEnabled = in_array(Payment::METHOD_VA, $enabledMethods, true);
        $qrisEnabled = in_array(Payment::METHOD_QRIS, $enabledMethods, true);

        $paymentMethods = ['va' => [], 'qris' => null];
        $paymentMethodsError = null;

        if ($activeEntitlement === null && $activeAttempt === null && ! $package->isFree() && $package->isOpenForSale()) {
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

        $accessibleVideos = $this->videoAccessService->accessibleVideosForPackage($user, $package);
        $videoProgressMap = $this->videoAccessService->progressMapForUser($user, $accessibleVideos);

        return view('packages.show', [
            'package' => $package,
            'activeEntitlement' => $activeEntitlement,
            'activeAttempt' => $activeAttempt,
            'finishedAttempts' => $finishedAttempts,
            'firstFinishedAttempt' => $finishedAttempts->last(),
            'latestFinishedAttempt' => $finishedAttempts->first(),
            'packageReady' => $packageReady,
            'durationMinutes' => (int) config('progressio.exam.duration_minutes', 100),
            'paymentMethods' => $paymentMethods,
            'paymentMethodsError' => $paymentMethodsError,
            'accessibleVideos' => $accessibleVideos,
            'videoProgressMap' => $videoProgressMap,
        ]);
    }

    public function checkPromo(Request $request, TryoutPackage $package): JsonResponse
    {
        abort_unless($package->isOpenForSale(), 404);

        $user = $request->user();
        $code = (string) $request->input('promo_code', '');

        try {
            $result = $this->promoCodeService->validateAndCalculate(
                rawCode: $code,
                user: $user,
                scope: PromoCode::SCOPE_TRYOUT_PACKAGE,
                baseAmount: $package->effectivePrice(),
                package: $package,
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

    public function checkout(Request $request, TryoutPackage $package): RedirectResponse
    {
        abort_unless($package->isOpenForSale(), 404);

        $user = $request->user();

        if ($user->hasActiveEntitlement($package)) {
            return redirect()
                ->route('packages.show', $package)
                ->with('error', 'Kamu sudah memiliki akses aktif untuk paket ini.');
        }

        if ($package->isFree()) {
            $this->entitlementService->grantFromFreePackage($user, $package);

            return redirect()
                ->route('packages.show', $package)
                ->with('status', "Akses gratis untuk paket {$package->name} berhasil diaktifkan.");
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
            $promoResult = $this->promoCodeService->validateAndCalculate(
                rawCode: $rawPromoCode,
                user: $user,
                scope: PromoCode::SCOPE_TRYOUT_PACKAGE,
                baseAmount: $package->effectivePrice(),
                package: $package,
            );
            $promo = $promoResult['promo'];
            $promoDiscount = $promoResult['discount'];

            if ($promoResult['final_amount'] === 0) {
                $this->promoCodeService->withValidatedPromoLock(
                    rawCode: $rawPromoCode,
                    user: $user,
                    scope: PromoCode::SCOPE_TRYOUT_PACKAGE,
                    baseAmount: $package->effectivePrice(),
                    package: $package,
                    callback: function (array $lockedResult) use ($user, $package): void {
                        $order = Order::query()->create([
                            'user_id' => $user->id,
                            'item_type' => Order::ITEM_TYPE_PACKAGE,
                            'package_id' => $package->id,
                            'promo_code_id' => $lockedResult['promo']->id,
                            'promo_code' => $lockedResult['promo']->code,
                            'ref_client' => 'PRG-PRM-'.$user->id.'-'.$package->id.'-'.now()->format('ymdHis').'-'.strtoupper(Str::random(4)),
                            'original_amount' => $package->effectivePrice(),
                            'promo_discount' => $lockedResult['discount'],
                            'amount' => 0,
                            'admin_fee' => 0,
                            'grand_total' => 0,
                            'status' => Order::STATUS_PAID,
                            'paid_at' => now(),
                        ]);

                        $this->entitlementService->grantFromOrder($order);
                    },
                );

                return redirect()
                    ->route('packages.show', $package)
                    ->with('status', "Promo {$promo->code} berhasil diterapkan! Akses paket {$package->name} sekarang aktif.");
            }
        }

        try {
            $order = $this->checkoutService->createOrReuseOrder(
                user: $user,
                package: $package,
                method: $validated['method'],
                bankCode: $validated['bank_code'] ?? null,
                promo: $promo,
                promoDiscount: $promoDiscount,
            );
        } catch (PaycraftException) {
            return redirect()
                ->route('packages.show', $package)
                ->with('error', 'Gagal membuat tagihan pembayaran ke Paycraft. Silakan coba lagi beberapa saat.');
        }

        return redirect()->route('orders.show', $order);
    }
}
