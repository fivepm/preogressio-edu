<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\TryoutPackage;
use App\Services\CheckoutService;
use App\Services\EntitlementService;
use App\Services\Paycraft\PaycraftException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PackageCatalogController extends Controller
{
    public function __construct(
        private readonly CheckoutService $checkoutService,
        private readonly EntitlementService $entitlementService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $packages = TryoutPackage::query()
            ->published()
            ->orderBy('price')
            ->orderBy('name')
            ->get();

        $activePackageIds = $user->entitlements()
            ->active()
            ->pluck('package_id')
            ->all();

        return view('packages.index', [
            'packages' => $packages,
            'activePackageIds' => $activePackageIds,
        ]);
    }

    public function show(Request $request, TryoutPackage $package): View
    {
        abort_unless($package->isPublished(), 404);

        $user = $request->user();
        $activeEntitlement = $user->entitlements()
            ->where('package_id', $package->id)
            ->active()
            ->latest('id')
            ->first();

        $paymentMethods = ['va' => [], 'qris' => null];
        $paymentMethodsError = null;

        if ($activeEntitlement === null && ! $package->isFree()) {
            try {
                $paymentMethods = $this->checkoutService->getPaymentMethods();
            } catch (PaycraftException) {
                $paymentMethodsError = 'Daftar metode pembayaran sedang tidak dapat dimuat. Coba beberapa saat lagi.';
            }
        }

        return view('packages.show', [
            'package' => $package,
            'activeEntitlement' => $activeEntitlement,
            'paymentMethods' => $paymentMethods,
            'paymentMethodsError' => $paymentMethodsError,
        ]);
    }

    public function checkout(Request $request, TryoutPackage $package): RedirectResponse
    {
        abort_unless($package->isPublished(), 404);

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

        $validated = $request->validate([
            'method' => ['required', Rule::in([Payment::METHOD_VA, Payment::METHOD_QRIS])],
            'bank_code' => [
                Rule::requiredIf(fn () => $request->input('method') === Payment::METHOD_VA),
                'nullable',
                'string',
                'max:30',
            ],
        ], [
            'method.required' => 'Pilih metode pembayaran terlebih dahulu.',
            'method.in' => 'Metode pembayaran harus Virtual Account atau QRIS.',
            'bank_code.required' => 'Pilih bank Virtual Account terlebih dahulu.',
        ]);

        try {
            $order = $this->checkoutService->createOrReuseOrder(
                user: $user,
                package: $package,
                method: $validated['method'],
                bankCode: $validated['bank_code'] ?? null,
            );
        } catch (PaycraftException) {
            return redirect()
                ->route('packages.show', $package)
                ->with('error', 'Gagal membuat tagihan pembayaran ke Paycraft. Silakan coba lagi beberapa saat.');
        }

        return redirect()->route('orders.show', $order);
    }
}
