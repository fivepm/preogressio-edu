<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Paycraft\PaycraftClient;
use App\Services\Paycraft\PaycraftException;
use App\Services\Paycraft\PaycraftWebhookProcessor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpirePendingOrdersCommand extends Command
{
    protected $signature = 'orders:expire-pending';

    protected $description = 'Periksa ulang order pending yang melewati batas bayar lalu tandai kedaluwarsa jika belum dibayar.';

    public function handle(PaycraftClient $paycraft, PaycraftWebhookProcessor $processor): int
    {
        $overdueOrders = Order::query()
            ->with('payment')
            ->where('status', Order::STATUS_PENDING)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->get();

        $expiredCount = 0;
        $settledCount = 0;

        foreach ($overdueOrders as $order) {
            $payment = $order->payment;

            if ($payment !== null && is_string($payment->ref) && $payment->ref !== '') {
                $verified = $this->recheckProvider($paycraft, $payment);
                if ($verified !== null) {
                    $result = $processor->applyVerifiedProviderState($order, $verified);
                    if ($result['status'] === 'paid') {
                        $settledCount++;

                        continue;
                    }
                }
            }

            $markedExpired = DB::transaction(function () use ($order): bool {
                /** @var Order $locked */
                $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
                if (! $locked->isPending()) {
                    return false;
                }

                $locked->update([
                    'status' => Order::STATUS_EXPIRED,
                ]);

                AuditLog::record(
                    actorType: 'system',
                    actorIdentifier: 'orders:expire-pending',
                    action: 'order.expired',
                    targetType: 'order',
                    targetId: $locked->id,
                    metadata: ['ref_client' => $locked->ref_client],
                );

                return true;
            });

            if ($markedExpired) {
                $expiredCount++;
            }
        }

        $this->info("Selesai: {$expiredCount} order ditandai kedaluwarsa, {$settledCount} order dilunasi dari cek ulang.");

        return self::SUCCESS;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function recheckProvider(PaycraftClient $paycraft, Payment $payment): ?array
    {
        try {
            if ($payment->method === Payment::METHOD_VA) {
                return $paycraft->getVaPayment((string) $payment->ref);
            }

            if ($payment->method === Payment::METHOD_QRIS && $paycraft->hasQrisStatusEndpoint()) {
                return $paycraft->getQrisPayment((string) $payment->ref);
            }
        } catch (PaycraftException) {
            return null;
        }

        return null;
    }
}
