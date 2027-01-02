<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Paycraft\PaycraftClient;
use App\Services\Paycraft\PaycraftException;
use App\Services\Paycraft\PaycraftWebhookProcessor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = $request->user()
            ->orders()
            ->with(['package', 'bundle', 'tryoutAkbar', 'payment'])
            ->latest('id')
            ->get();

        return view('orders.index', [
            'orders' => $orders,
        ]);
    }

    public function show(
        Request $request,
        Order $order,
        PaycraftClient $paycraft,
        PaycraftWebhookProcessor $processor,
    ): View {
        abort_if($order->user_id !== $request->user()->id, 403);

        $order->load(['package', 'bundle', 'tryoutAkbar', 'payment', 'entitlement', 'entitlements']);

        if ($order->isPending() && $order->expires_at !== null && $order->expires_at->isPast()) {
            $this->expireIfOverdue($order, $paycraft, $processor);
            $order->refresh()->load(['package', 'bundle', 'tryoutAkbar', 'payment', 'entitlement', 'entitlements']);
        }

        return view('orders.show', [
            'order' => $order,
        ]);
    }

    public function status(
        Request $request,
        Order $order,
        PaycraftClient $paycraft,
        PaycraftWebhookProcessor $processor,
    ): JsonResponse {
        abort_if($order->user_id !== $request->user()->id, 403);

        $order->load(['payment', 'entitlement']);

        if ($order->isPending()) {
            if ($order->expires_at !== null && $order->expires_at->isPast()) {
                $this->expireIfOverdue($order, $paycraft, $processor);
                $order->refresh()->load('entitlement');
            } elseif ($order->payment !== null && is_string($order->payment->ref) && $order->payment->ref !== '') {
                $isManualSync = $request->boolean('sync');
                $cacheKey = $isManualSync
                    ? "order.sync.manual.{$order->id}"
                    : "order.sync.auto.{$order->id}";
                $cooldownSeconds = $isManualSync ? 3 : 10;

                if (Cache::add($cacheKey, true, $cooldownSeconds)) {
                    $this->syncStatusWithPaycraft($order, $paycraft, $processor);
                    $order->refresh()->load('entitlement');
                }
            }
        }

        $displayTz = (string) config('progressio.display_timezone', 'Asia/Jakarta');

        return response()->json([
            'status' => $order->status,
            'status_label' => $order->statusLabel(),
            'is_pending' => $order->isPending(),
            'is_paid' => $order->isPaid(),
            'paid_at' => $order->paid_at?->copy()->timezone($displayTz)->toIso8601String(),
            'expires_at' => $order->expires_at?->copy()->timezone($displayTz)->toIso8601String(),
            'has_entitlement' => $order->entitlements()->active()->exists(),
            'checked_at' => now()->timezone($displayTz)->format('H:i:s').' WIB',
        ]);
    }

    private function expireIfOverdue(
        Order $order,
        PaycraftClient $paycraft,
        PaycraftWebhookProcessor $processor,
    ): void {
        if ($order->payment !== null && is_string($order->payment->ref) && $order->payment->ref !== '') {
            $this->syncStatusWithPaycraft($order, $paycraft, $processor);
            $order->refresh();
        }

        if (! $order->isPending()) {
            return;
        }

        DB::transaction(function () use ($order): void {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! $lockedOrder->isPending()) {
                return;
            }

            if ($lockedOrder->expires_at !== null && $lockedOrder->expires_at->isPast()) {
                $lockedOrder->update([
                    'status' => Order::STATUS_EXPIRED,
                ]);
            }
        });
    }

    private function syncStatusWithPaycraft(
        Order $order,
        PaycraftClient $paycraft,
        PaycraftWebhookProcessor $processor,
    ): void {
        $payment = $order->payment;
        if ($payment === null || ! is_string($payment->ref) || $payment->ref === '') {
            return;
        }

        try {
            if ($payment->method === Payment::METHOD_VA) {
                $verified = $paycraft->getVaPayment($payment->ref);
            } elseif ($payment->method === Payment::METHOD_QRIS && $paycraft->hasQrisStatusEndpoint()) {
                $verified = $paycraft->getQrisPayment($payment->ref);
            } else {
                return;
            }

            $processor->applyVerifiedProviderState($order, $verified);
        } catch (PaycraftException) {
            // Biarkan polling tetap berjalan jika Paycraft sedang tidak dapat dihubungi.
        }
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
                'status' => Order::STATUS_EXPIRED,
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
            ->with('status', 'Pembelian dibatalkan dan status pesanan menjadi kedaluwarsa. Kamu dapat membuat pesanan baru dari halaman paket.');
    }
}
