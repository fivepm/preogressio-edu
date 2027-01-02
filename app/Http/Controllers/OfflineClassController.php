<?php

namespace App\Http\Controllers;

use App\Models\ClassEnrollment;
use App\Models\OfflineClass;
use App\Models\Payment;
use App\Models\PromoCode;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\EntitlementService;
use App\Services\Paycraft\PaycraftException;
use App\Services\PromoCodeService;
use App\Services\VideoAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OfflineClassController extends Controller
{
    public function __construct(
        private readonly CheckoutService $checkoutService,
        private readonly EntitlementService $entitlementService,
        private readonly PromoCodeService $promoCodeService,
        private readonly VideoAccessService $videoAccessService,
    ) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $classes = OfflineClass::query()
            ->published()
            ->withCount(['packages', 'videos'])
            ->orderBy('starts_at')
            ->get();

        $myClassIds = ClassEnrollment::query()
            ->where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->pluck('offline_class_id')
            ->all();

        return view('classes.index', [
            'classes' => $classes,
            'myClassIds' => $myClassIds,
        ]);
    }

    public function mine(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $enrollments = ClassEnrollment::query()
            ->with(['offlineClass.packages:id,name,slug', 'order:id,ref_client,promo_code,grand_total,status'])
            ->where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->orderByDesc('id')
            ->get();

        return view('classes.mine', [
            'enrollments' => $enrollments,
        ]);
    }

    public function show(Request $request, OfflineClass $offlineClass): View
    {
        /** @var User $user */
        $user = $request->user();

        $enrollment = ClassEnrollment::query()
            ->where('offline_class_id', $offlineClass->id)
            ->where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->first();

        $hasActiveAccess = $enrollment !== null && $enrollment->isActive();

        if (! $offlineClass->isPublished() && $enrollment === null) {
            abort(404);
        }

        $offlineClass->load(['packages']);

        $accessibleVideos = $this->videoAccessService->accessibleVideosForOfflineClass($user, $offlineClass);
        $videoProgressMap = $this->videoAccessService->progressMapForUser($user, $accessibleVideos);

        $enabledMethods = config('paycraft.enabled_methods', [Payment::METHOD_QRIS]);
        $vaEnabled = in_array(Payment::METHOD_VA, $enabledMethods, true);
        $qrisEnabled = in_array(Payment::METHOD_QRIS, $enabledMethods, true);

        $paymentMethods = ['va' => [], 'qris' => null];
        $paymentMethodsError = null;

        if ($enrollment === null && ! $offlineClass->isFree() && $offlineClass->isPublished() && ! $offlineClass->hasEnded()) {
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
                    $paymentMethodsError = 'Daftar metode pembayaran sedang tidak dapat dimuat.';
                }
            }
        }

        return view('classes.show', [
            'offlineClass' => $offlineClass,
            'enrollment' => $enrollment,
            'hasActiveAccess' => $hasActiveAccess,
            'occupiedSeats' => $offlineClass->occupiedSeatsCount(),
            'remainingSeats' => $offlineClass->remainingSeats(),
            'accessibleVideos' => $accessibleVideos,
            'videoProgressMap' => $videoProgressMap,
            'paymentMethods' => $paymentMethods,
            'paymentMethodsError' => $paymentMethodsError,
        ]);
    }

    public function checkPromo(Request $request, OfflineClass $offlineClass): JsonResponse
    {
        abort_unless($offlineClass->isPublished() && ! $offlineClass->hasEnded(), 404);

        /** @var User $user */
        $user = $request->user();
        $code = (string) $request->input('promo_code', '');

        try {
            $result = $this->promoCodeService->validateAndCalculate(
                rawCode: $code,
                user: $user,
                scope: PromoCode::SCOPE_CLASS_PROGRAM,
                baseAmount: (int) $offlineClass->price,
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

    public function checkout(Request $request, OfflineClass $offlineClass): RedirectResponse
    {
        abort_unless($offlineClass->isPublished(), 404);

        /** @var User $user */
        $user = $request->user();

        $enabledMethods = config('paycraft.enabled_methods', [Payment::METHOD_QRIS]);
        $rawPromoCode = trim((string) $request->input('promo_code', ''));

        if ($offlineClass->isFree()) {
            try {
                $order = $this->checkoutService->createFreeOrZeroOfflineClassOrder($user, $offlineClass);
                $this->entitlementService->grantAllFromOrder($order);
            } catch (ValidationException $e) {
                return back()->withErrors($e->errors());
            }

            return redirect()
                ->route('classes.show', $offlineClass)
                ->with('status', 'Pendaftaran kelas berhasil! Akses paket try out dan video kelas telah aktif.');
        }

        $validated = $request->validate([
            'method' => ['nullable', 'string', Rule::in($enabledMethods)],
            'bank_code' => ['nullable', 'string', 'max:20'],
            'promo_code' => ['nullable', 'string', 'max:40'],
        ]);

        $method = (string) ($validated['method'] ?? ($enabledMethods[0] ?? Payment::METHOD_QRIS));
        $bankCode = $validated['bank_code'] ?? null;

        try {
            if ($rawPromoCode !== '') {
                $result = $this->promoCodeService->withValidatedPromoLock(
                    rawCode: $rawPromoCode,
                    user: $user,
                    scope: PromoCode::SCOPE_CLASS_PROGRAM,
                    baseAmount: (int) $offlineClass->price,
                    callback: function (array $promoResult) use ($user, $offlineClass, $method, $bankCode): array {
                        /** @var PromoCode $promo */
                        $promo = $promoResult['promo'];
                        $discount = (int) $promoResult['discount'];
                        $finalAmount = (int) $promoResult['final_amount'];

                        if ($finalAmount === 0) {
                            $order = $this->checkoutService->createFreeOrZeroOfflineClassOrder(
                                user: $user,
                                offlineClass: $offlineClass,
                                promo: $promo,
                                promoDiscount: $discount,
                            );
                            $this->entitlementService->grantAllFromOrder($order);

                            return ['free' => true, 'order' => $order];
                        }

                        $order = $this->checkoutService->createOrReuseOfflineClassOrder(
                            user: $user,
                            offlineClass: $offlineClass,
                            method: $method,
                            bankCode: $bankCode,
                            promo: $promo,
                            promoDiscount: $discount,
                        );

                        return ['free' => false, 'order' => $order];
                    },
                );
            } else {
                $order = $this->checkoutService->createOrReuseOfflineClassOrder(
                    user: $user,
                    offlineClass: $offlineClass,
                    method: $method,
                    bankCode: $bankCode,
                );
                $result = ['free' => false, 'order' => $order];
            }
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        } catch (PaycraftException $e) {
            return back()->with('error', 'Gagal membuat tagihan pembayaran: '.$e->getMessage());
        }

        if ($result['free']) {
            return redirect()
                ->route('classes.show', $offlineClass)
                ->with('status', 'Voucher 100% berhasil diterapkan! Pendaftaran kelas dan akses paket/video telah aktif.');
        }

        return redirect()->route('orders.show', $result['order']);
    }
}
