<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Entitlement;
use App\Models\TryoutPackage;
use App\Models\User;
use App\Services\EntitlementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EntitlementManagementController extends Controller
{
    public function __construct(
        private readonly EntitlementService $entitlementService,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $packageId = $request->integer('package_id') ?: null;
        $state = trim((string) $request->query('state', ''));

        $entitlements = Entitlement::query()
            ->with(['user', 'package', 'order'])
            ->when($packageId !== null, fn ($q) => $q->where('package_id', $packageId))
            ->when($state === 'active', function ($q): void {
                $q->whereNull('revoked_at')
                    ->where(function ($sub): void {
                        $sub->whereNull('ends_at')->orWhere('ends_at', '>', now());
                    });
            })
            ->when($state === 'revoked', fn ($q) => $q->whereNotNull('revoked_at'))
            ->when($state === 'expired', function ($q): void {
                $q->whereNull('revoked_at')
                    ->whereNotNull('ends_at')
                    ->where('ends_at', '<=', now());
            })
            ->when($search !== '', function ($q) use ($search): void {
                $q->whereHas('user', fn ($uq) => $uq
                    ->where('email', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%"));
            })
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $packages = TryoutPackage::query()->orderBy('name')->get();

        return view('admin.entitlements.index', [
            'entitlements' => $entitlements,
            'packages' => $packages,
            'filters' => [
                'q' => $search,
                'package_id' => $packageId,
                'state' => $state,
            ],
        ]);
    }

    public function grant(Request $request): RedirectResponse
    {
        $rawDays = $request->input('access_days');
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
            'access_days' => ($rawDays === '' || $rawDays === null) ? null : $rawDays,
            'note' => trim((string) $request->input('note')) ?: null,
        ]);

        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'package_id' => ['required', 'integer', 'exists:tryout_packages,id'],
            'access_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'email.required' => 'Email peserta wajib diisi.',
            'email.exists' => 'Email peserta tidak ditemukan.',
            'package_id.required' => 'Paket wajib dipilih.',
            'package_id.exists' => 'Paket tidak ditemukan.',
        ]);

        $user = User::query()->where('email', $validated['email'])->firstOrFail();
        $package = TryoutPackage::query()->findOrFail($validated['package_id']);

        $this->entitlementService->grantByAdmin(
            user: $user,
            package: $package,
            accessDays: $validated['access_days'],
            adminIdentifier: (string) config('progressio.admin.username', 'admin'),
            note: $validated['note'],
        );

        return redirect()
            ->route('admin.entitlements.index')
            ->with('status', "Akses paket {$package->name} berhasil diberikan kepada {$user->email}.");
    }

    public function revoke(Request $request, Entitlement $entitlement): RedirectResponse
    {
        $note = trim((string) $request->input('note', '')) ?: null;

        $this->entitlementService->revokeByAdmin(
            entitlement: $entitlement,
            adminIdentifier: (string) config('progressio.admin.username', 'admin'),
            note: $note,
        );

        if ($request->input('redirect_to') === 'transaction' && $entitlement->order_id !== null) {
            return redirect()
                ->route('admin.transactions.show', $entitlement->order_id)
                ->with('status', 'Hak akses peserta berhasil dicabut.');
        }

        return redirect()
            ->route('admin.entitlements.index')
            ->with('status', 'Hak akses peserta berhasil dicabut.');
    }
}
