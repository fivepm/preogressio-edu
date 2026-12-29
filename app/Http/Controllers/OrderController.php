<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = $request->user()
            ->orders()
            ->with(['package', 'payment'])
            ->latest('id')
            ->get();

        return view('orders.index', [
            'orders' => $orders,
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        abort_if($order->user_id !== $request->user()->id, 403);

        $order->load(['package', 'payment', 'entitlement']);

        return view('orders.show', [
            'order' => $order,
        ]);
    }

    public function status(Request $request, Order $order): JsonResponse
    {
        abort_if($order->user_id !== $request->user()->id, 403);

        $order->load('entitlement');

        return response()->json([
            'status' => $order->status,
            'status_label' => $order->statusLabel(),
            'is_pending' => $order->isPending(),
            'is_paid' => $order->isPaid(),
            'paid_at' => $order->paid_at?->toIso8601String(),
            'expires_at' => $order->expires_at?->toIso8601String(),
            'has_entitlement' => $order->entitlement !== null && $order->entitlement->isActive(),
        ]);
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        abort_if($order->user_id !== $request->user()->id, 403);

        $user = $request->user();

        $cancelled = DB::transaction(function () use ($order, $user): bool {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $lockedOrder->isPending()) {
                return false;
            }

            $lockedOrder->update([
                'status' => Order::STATUS_CANCELLED,
            ]);

            AuditLog::record(
                actorType: 'user',
                actorIdentifier: (string) $user->id,
                action: 'order.cancelled',
                targetType: 'order',
                targetId: $lockedOrder->id,
                metadata: [
                    'ref_client' => $lockedOrder->ref_client,
                ],
            );

            return true;
        });

        if (! $cancelled) {
            return redirect()
                ->route('orders.show', $order)
                ->with('error', 'Pesanan ini tidak dapat dibatalkan karena statusnya sudah berubah.');
        }

        return redirect()
            ->route('orders.show', $order)
            ->with('status', 'Pembelian berhasil dibatalkan. Kamu dapat memilih metode pembayaran lain dari halaman paket.');
    }
}
