<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Models\Payment;
use App\Models\TryoutPackage;
use App\Services\CheckoutService;
use App\Services\EntitlementService;
use App\Services\ExamAttemptService;
use App\Services\ExamScoringService;
use App\Services\PackageCompositionService;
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
        private readonly ExamAttemptService $examAttemptService,
        private readonly ExamScoringService $examScoringService,
        private readonly PackageCompositionService $compositionService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $activePackageIds = $user->entitlements()
            ->active()
            ->pluck('package_id')
            ->all();

        $packages = TryoutPackage::query()
            ->published()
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

        // Izinkan peserta membuka detail jika paket terbit, atau jika peserta punya akses/pengerjaan.
        if (! $package->isPublished() && $activeEntitlement === null && $activeAttempt === null && $finishedAttempts->isEmpty()) {
            abort(404);
        }

        $packageSummary = $this->compositionService->summary($package);
        $packageReady = (bool) $packageSummary['can_publish'];

        $enabledMethods = config('paycraft.enabled_methods', [Payment::METHOD_QRIS]);
        $vaEnabled = in_array(Payment::METHOD_VA, $enabledMethods, true);
        $qrisEnabled = in_array(Payment::METHOD_QRIS, $enabledMethods, true);

        $paymentMethods = ['va' => [], 'qris' => null];
        $paymentMethodsError = null;

        if ($activeEntitlement === null && $activeAttempt === null && ! $package->isFree() && $package->isPublished()) {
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
        ], [
            'method.required' => 'Pilih metode pembayaran terlebih dahulu.',
            'method.in' => 'Metode pembayaran yang dipilih saat ini tidak tersedia.',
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
