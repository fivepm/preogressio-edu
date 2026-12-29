<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Entitlement;
use App\Models\Order;
use App\Models\TryoutPackage;
use App\Models\User;
use App\Models\WebhookLog;
use App\Services\EntitlementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TransactionManagementController extends Controller
{
    public function __construct(
        private readonly EntitlementService $entitlementService,
    ) {}

    public function index(Request $request): View
    {
        $status = trim((string) $request->query('status', ''));
        $method = trim((string) $request->query('method', ''));
        $search = trim((string) $request->query('q', ''));

        $orders = Order::query()
            ->with(['user', 'package', 'payment', 'entitlement'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($method !== '', fn ($q) => $q->whereHas('payment', fn ($pq) => $pq->where('method', $method)))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('ref_client', 'like', "%{$search}%")
                        ->orWhereHas('payment', fn ($pq) => $pq->where('ref', 'like', "%{$search}%"))
                        ->orWhereHas('user', fn ($uq) => $uq
                            ->where('email', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%"));
                });
            })
            ->latest('id')
            ->limit(100)
            ->get();

        $packages = TryoutPackage::query()->orderBy('name')->get();
        $recentEntitlements = Entitlement::query()
            ->with(['user', 'package'])
            ->latest('id')
            ->limit(30)
            ->get();

        return view('admin.transactions.index', [
            'orders' => $orders,
            'packages' => $packages,
            'recentEntitlements' => $recentEntitlements,
            'filters' => [
                'status' => $status,
                'method' => $method,
                'q' => $search,
            ],
        ]);
    }

    public function show(Order $order): View
    {
        $order->load(['user', 'package', 'payment', 'entitlement']);

        $webhookLogs = WebhookLog::query()
            ->where(function ($q) use ($order) {
                $q->where('ref_client', $order->ref_client);
                if ($order->payment?->ref) {
                    $q->orWhere('ref', $order->payment->ref);
                }
            })
            ->latest('id')
            ->get();

        $auditLogs = AuditLog::query()
            ->where(function ($q) use ($order) {
                $q->where(function ($sub) use ($order) {
                    $sub->where('target_type', 'order')->where('target_id', $order->id);
                });
                if ($order->entitlement !== null) {
                    $q->orWhere(function ($sub) use ($order) {
                        $sub->where('target_type', 'entitlement')->where('target_id', $order->entitlement->id);
                    });
                }
            })
            ->latest('id')
            ->get();

        return view('admin.transactions.show', [
            'order' => $order,
            'webhookLogs' => $webhookLogs,
            'auditLogs' => $auditLogs,
        ]);
    }

    public function approveReview(Request $request, Order $order): RedirectResponse
    {
        $note = trim((string) $request->input('note', '')) ?: null;
        $adminIdentifier = (string) config('progressio.admin.username', 'admin');

        $approved = DB::transaction(function () use ($order, $adminIdentifier, $note): bool {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $lockedOrder->isNeedsReview()) {
                return false;
            }

            $lockedOrder->update([
                'status' => Order::STATUS_PAID,
                'paid_at' => $lockedOrder->paid_at ?? now(),
            ]);

            $entitlement = $this->entitlementService->grantFromOrder($lockedOrder);

            AuditLog::record(
                actorType: 'admin',
                actorIdentifier: $adminIdentifier,
                action: 'order.review_approved',
                targetType: 'order',
                targetId: $lockedOrder->id,
                metadata: [
                    'ref_client' => $lockedOrder->ref_client,
                    'entitlement_id' => $entitlement->id,
                    'note' => $note,
                ],
            );

            return true;
        });

        if (! $approved) {
            return redirect()
                ->route('admin.transactions.show', $order)
                ->with('error', 'Order tidak berada pada status perlu tinjauan.');
        }

        return redirect()
            ->route('admin.transactions.show', $order)
            ->with('status', "Order {$order->ref_client} disetujui dan akses peserta telah dibuka.");
    }

    public function grantEntitlement(Request $request): RedirectResponse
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
            ->route('admin.transactions.index')
            ->with('status', "Akses paket {$package->name} berhasil diberikan kepada {$user->email}.");
    }

    public function revokeEntitlement(Request $request, Entitlement $entitlement): RedirectResponse
    {
        $note = trim((string) $request->input('note', '')) ?: null;

        $this->entitlementService->revokeByAdmin(
            entitlement: $entitlement,
            adminIdentifier: (string) config('progressio.admin.username', 'admin'),
            note: $note,
        );

        $redirectTo = $entitlement->order_id !== null
            ? route('admin.transactions.show', $entitlement->order_id)
            : route('admin.transactions.index');

        return redirect($redirectTo)
            ->with('status', 'Hak akses peserta berhasil dicabut.');
    }
}
