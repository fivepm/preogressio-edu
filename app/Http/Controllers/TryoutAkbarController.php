<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PromoCode;
use App\Models\TryoutAkbar;
use App\Services\CheckoutService;
use App\Services\EntitlementService;
use App\Services\ExamAttemptService;
use App\Services\ExamScoringService;
use App\Services\Paycraft\PaycraftException;
use App\Services\PromoCodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TryoutAkbarController extends Controller
{
    public function __construct(
        private readonly CheckoutService $checkoutService,
        private readonly EntitlementService $entitlementService,
        private readonly ExamAttemptService $examAttemptService,
        private readonly ExamScoringService $examScoringService,
        private readonly PromoCodeService $promoCodeService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $registeredAkbarIds = $user->entitlements()
            ->whereNotNull('tryout_akbar_id')
            ->active()
            ->pluck('tryout_akbar_id')
            ->unique()
            ->all();

        $akbars = TryoutAkbar::query()
            ->published()
            ->with('package:id,name,slug,type')
            ->withCount([
                'entitlements as registrants_count' => fn ($q) => $q->whereNull('revoked_at'),
            ])
            ->orderByDesc('starts_at')
            ->get();

        return view('akbars.index', [
            'akbars' => $akbars,
            'registeredAkbarIds' => $registeredAkbarIds,
        ]);
    }

    public function show(Request $request, TryoutAkbar $akbar): View
    {
        $user = $request->user();
        $akbar->load('package');

        $isRegistered = $user->hasActiveAkbarEntitlement($akbar);
        if (! $akbar->isPublished() && ! $isRegistered) {
            abort(404);
        }

        $package = $akbar->package;
        $activeAttempt = $package ? $this->examAttemptService->findActiveAttempt($user, $package) : null;
        if ($activeAttempt !== null && $activeAttempt->isPastGraceDeadline()) {
            $this->examScoringService->finalize($activeAttempt);
            $activeAttempt = null;
        }

        $finishedAttempt = $package
            ? Attempt::query()
                ->where('user_id', $user->id)
                ->where('package_id', $package->id)
                ->finished()
                ->orderBy('number')
                ->first()
            : null;

        $durationMinutes = (int) config('progressio.exam.duration_minutes', 100);
        $remainingMinutes = $akbar->remainingMinutesUntilEnd();
        $isShortTimeWarning = $isRegistered
            && $akbar->isOngoing()
            && $activeAttempt === null
            && $finishedAttempt === null
            && $akbar->remainingSecondsUntilEnd() < ($durationMinutes * 60);

        $enabledMethods = config('paycraft.enabled_methods', [Payment::METHOD_QRIS]);
        $vaEnabled = in_array(Payment::METHOD_VA, $enabledMethods, true);
        $qrisEnabled = in_array(Payment::METHOD_QRIS, $enabledMethods, true);

        $paymentMethods = ['va' => [], 'qris' => null];
        $paymentMethodsError = null;

        if (! $isRegistered && $akbar->isRegistrationOpen() && ! $akbar->isFree()) {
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

        return view('akbars.show', [
            'akbar' => $akbar,
            'isRegistered' => $isRegistered,
            'activeAttempt' => $activeAttempt,
            'finishedAttempt' => $finishedAttempt,
            'durationMinutes' => $durationMinutes,
            'remainingMinutes' => $remainingMinutes,
            'isShortTimeWarning' => $isShortTimeWarning,
            'resultsUnlocked' => $akbar->isResultsUnlocked(),
            'paymentMethods' => $paymentMethods,
            'paymentMethodsError' => $paymentMethodsError,
        ]);
    }

    public function checkPromo(Request $request, TryoutAkbar $akbar): JsonResponse
    {
        if (! $akbar->isRegistrationOpen()) {
            return response()->json([
                'valid' => false,
                'message' => 'Pendaftaran Try Out Akbar ini sudah ditutup.',
            ], 422);
        }

        $user = $request->user();
        $code = (string) $request->input('promo_code', '');

        try {
            $result = $this->promoCodeService->validateAndCalculate(
                rawCode: $code,
                user: $user,
                scope: PromoCode::SCOPE_TRYOUT_AKBAR,
                baseAmount: $akbar->effectivePrice(),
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

    public function checkout(Request $request, TryoutAkbar $akbar): RedirectResponse
    {
        if (! $akbar->isPublished()) {
            abort(404);
        }

        if (! $akbar->isRegistrationOpen()) {
            return redirect()
                ->route('akbar.show', $akbar)
                ->with('error', 'Pendaftaran Try Out Akbar ini sudah ditutup (105 menit sebelum jadwal selesai).');
        }

        $user = $request->user();
        if ($user->hasActiveAkbarEntitlement($akbar)) {
            return redirect()
                ->route('akbar.show', $akbar)
                ->with('error', 'Kamu sudah terdaftar pada Try Out Akbar ini.');
        }

        if ($akbar->isFree()) {
            $this->entitlementService->grantFromFreeAkbar($user, $akbar);

            return redirect()
                ->route('akbar.show', $akbar)
                ->with('status', "Pendaftaran gratis untuk {$akbar->name} berhasil!");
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
                scope: PromoCode::SCOPE_TRYOUT_AKBAR,
                baseAmount: $akbar->effectivePrice(),
            );
            $promo = $preview['promo'];
            $promoDiscount = $preview['discount'];

            if ($preview['final_amount'] === 0) {
                $this->promoCodeService->withValidatedPromoLock(
                    rawCode: $rawPromoCode,
                    user: $user,
                    scope: PromoCode::SCOPE_TRYOUT_AKBAR,
                    baseAmount: $akbar->effectivePrice(),
                    callback: function (array $lockedResult) use ($user, $akbar): void {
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
                            'promo_code_id' => $lockedResult['promo']->id,
                            'promo_code' => $lockedResult['promo']->code,
                            'ref_client' => 'PRG-AKB-PRM-'.$user->id.'-'.$akbar->id.'-'.now()->format('ymdHis').'-'.strtoupper(Str::random(4)),
                            'original_amount' => $akbar->effectivePrice(),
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
                    ->route('akbar.show', $akbar)
                    ->with('status', "Promo {$promo->code} berhasil diterapkan! Pendaftaran {$akbar->name} sekarang aktif.");
            }
        }

        try {
            $order = $this->checkoutService->createOrReuseAkbarOrder(
                user: $user,
                akbar: $akbar,
                method: $validated['method'],
                bankCode: $validated['bank_code'] ?? null,
                promo: $promo,
                promoDiscount: $promoDiscount,
            );
        } catch (PaycraftException) {
            return redirect()
                ->route('akbar.show', $akbar)
                ->with('error', 'Gagal membuat tagihan pembayaran ke Paycraft. Silakan coba lagi beberapa saat.');
        }

        return redirect()->route('orders.show', $order);
    }
}
