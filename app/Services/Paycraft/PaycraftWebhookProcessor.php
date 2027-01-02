<?php

namespace App\Services\Paycraft;

use App\Models\OfflineClass;
use App\Models\Order;
use App\Models\Payment;
use App\Models\WebhookLog;
use App\Services\EntitlementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaycraftWebhookProcessor
{
    public function __construct(
        private readonly PaycraftWebhookVerifier $verifier,
        private readonly PaycraftClient $paycraft,
        private readonly EntitlementService $entitlementService,
    ) {}

    /**
     * @return array{http_status: int, status: string, message: string}
     */
    public function handle(Request $request, string $channel): array
    {
        $rawBody = (string) $request->getContent();
        $parsed = $this->verifier->parsePayload($rawBody);
        $headerSignature = $this->verifier->extractSignatureHeader($request);

        // Simpan payload mentah terlebih dahulu sebelum validasi atau pemrosesan apa pun.
        $log = WebhookLog::query()->create([
            'channel' => $channel,
            'ref' => $parsed['ref'],
            'ref_client' => $parsed['ref_client'],
            'signature_valid' => false,
            'headers' => $this->sanitizeHeaders($request->headers->all()),
            'payload' => $rawBody,
            'status' => WebhookLog::STATUS_RECEIVED,
        ]);

        if (! $this->verifier->verify($rawBody, $headerSignature)) {
            $reason = $this->verifier->configuredHeaderName() === null
                ? 'Nama header tanda tangan webhook belum dikonfigurasi.'
                : 'Tanda tangan webhook tidak valid.';

            $log->update([
                'signature_valid' => false,
                'status' => WebhookLog::STATUS_REJECTED,
                'note' => $reason,
                'processed_at' => now(),
            ]);

            return [
                'http_status' => 401,
                'status' => 'rejected',
                'message' => $reason,
            ];
        }

        $log->update(['signature_valid' => true]);

        $order = $this->findOrder($parsed['ref'], $parsed['ref_client']);
        if ($order === null || $order->payment === null) {
            $log->update([
                'status' => WebhookLog::STATUS_IGNORED,
                'note' => 'Order atau payment tidak ditemukan.',
                'processed_at' => now(),
            ]);

            return [
                'http_status' => 200,
                'status' => 'ignored',
                'message' => 'Referensi order tidak dikenal.',
            ];
        }

        // Cocokkan ref_client dari payload jika disertakan
        if ($parsed['ref_client'] !== null && $parsed['ref_client'] !== $order->ref_client) {
            return $this->markNeedsReview($order, $log, 'ref_client pada payload webhook tidak cocok dengan order.');
        }

        // Cocokkan nominal dari payload jika disertakan
        if (! $this->amountsMatch($order, $parsed['amount'], $parsed['grand_total'])) {
            return $this->markNeedsReview($order, $log, 'Nominal pada payload webhook tidak cocok dengan order.');
        }

        // Jangan percaya payload mentah: cek ulang status langsung ke Paycraft.
        $payment = $order->payment;
        if (! is_string($payment->ref) || $payment->ref === '') {
            return $this->markNeedsReview($order, $log, 'Payment tidak memiliki referensi Paycraft untuk verifikasi ulang.');
        }

        if ($channel === Payment::METHOD_QRIS && ! $this->paycraft->hasQrisStatusEndpoint()) {
            return $this->markNeedsReview($order, $log, 'Endpoint cek status QRIS belum dikonfigurasi; memerlukan tinjauan admin.');
        }

        try {
            $verified = $channel === Payment::METHOD_VA
                ? $this->paycraft->getVaPayment($payment->ref)
                : $this->paycraft->getQrisPayment($payment->ref);
        } catch (PaycraftException $exception) {
            return $this->markNeedsReview(
                $order,
                $log,
                'Gagal verifikasi ulang status ke Paycraft: '.$exception->getMessage(),
            );
        }

        return $this->applyVerifiedProviderState($order, $verified, $log);
    }

    /**
     * Memproses status terverifikasi dari Paycraft secara idempoten dengan lockForUpdate.
     *
     * @param  array<string, mixed>  $verified
     * @return array{http_status: int, status: string, message: string}
     */
    public function applyVerifiedProviderState(Order $order, array $verified, ?WebhookLog $log = null): array
    {
        $payment = $order->payment()->first();
        if ($payment === null) {
            if ($log !== null) {
                return $this->markNeedsReview($order, $log, 'Data payment tidak ditemukan.');
            }

            return ['http_status' => 200, 'status' => 'ignored', 'message' => 'Data payment tidak ditemukan.'];
        }

        $verifiedRef = $verified['ref'] ?? null;
        if (! is_string($verifiedRef) || $verifiedRef === '' || $verifiedRef !== $payment->ref) {
            return $this->markNeedsReview($order, $log, 'Referensi dari API Paycraft tidak cocok dengan payment.');
        }

        $verifiedRefClient = $verified['ref_client'] ?? null;
        if (is_string($verifiedRefClient) && $verifiedRefClient !== '' && $verifiedRefClient !== $order->ref_client) {
            return $this->markNeedsReview($order, $log, 'ref_client dari API Paycraft tidak cocok dengan order.');
        }

        if (! $this->amountsMatch($order, $verified['amount'] ?? null, $verified['grand_total'] ?? null)) {
            return $this->markNeedsReview($order, $log, 'Nominal dari API Paycraft tidak cocok dengan order.');
        }

        $providerStatus = strtolower((string) ($verified['status'] ?? ''));
        $paidStatuses = config('paycraft.paid_statuses', ['paid', 'completed']);
        $totalReceived = $verified['total_received'] ?? null;

        if (in_array($providerStatus, $paidStatuses, true) && $totalReceived !== null && $totalReceived <= 0) {
            return $this->markNeedsReview(
                $order,
                $log,
                'Status Paycraft menunjukkan lunas tetapi total_received bernilai 0; akses tidak dibuka otomatis.',
            );
        }

        $resultStatus = DB::transaction(function () use ($order, $verified, $providerStatus, $paidStatuses): string {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $lockedPayment = $lockedOrder->payment()->lockForUpdate()->first();

            if ($lockedPayment !== null) {
                $lockedPayment->update([
                    'provider_status' => $providerStatus !== '' ? $providerStatus : $lockedPayment->provider_status,
                    'raw_response' => $verified['raw'] ?? $lockedPayment->raw_response,
                ]);
            }

            if (in_array($providerStatus, $paidStatuses, true)) {
                // Khusus Try Out Akbar: pembayaran yang masuk setelah batas pendaftaran ditutup ditandai needs_review.
                if ($lockedOrder->isAkbarOrder() && ! $lockedOrder->isPaid()) {
                    $akbar = $lockedOrder->tryoutAkbar()->first();
                    if ($akbar !== null && now()->gte($akbar->registrationClosesAt())) {
                        $lockedOrder->update([
                            'status' => Order::STATUS_NEEDS_REVIEW,
                        ]);

                        return 'late_akbar_needs_review';
                    }
                }

                // Khusus Kelas Offline: pembayaran terlambat saat kuota sudah penuh ditandai needs_review.
                if ($lockedOrder->isClassOrder() && ! $lockedOrder->isPaid()) {
                    $offlineClass = OfflineClass::query()
                        ->whereKey($lockedOrder->offline_class_id)
                        ->lockForUpdate()
                        ->first();

                    if ($offlineClass !== null && $offlineClass->occupiedSeatsCount(excludeOrderId: $lockedOrder->id) >= $offlineClass->quota) {
                        $lockedOrder->update([
                            'status' => Order::STATUS_NEEDS_REVIEW,
                        ]);

                        return 'late_class_quota_full_needs_review';
                    }
                }

                // Pembayaran sukses yang datang terlambat (setelah expired) tetap diproses untuk paket reguler/bundling.
                if (! $lockedOrder->isPaid()) {
                    $lockedOrder->update([
                        'status' => Order::STATUS_PAID,
                        'paid_at' => $lockedOrder->paid_at ?? now(),
                    ]);
                }

                $this->entitlementService->grantFromOrder($lockedOrder);

                return 'paid';
            }

            if ($lockedOrder->isPaid()) {
                return 'already_paid';
            }

            if (in_array($providerStatus, ['expired', 'cancelled', 'canceled'], true) && $lockedOrder->isPending()) {
                $lockedOrder->update(['status' => Order::STATUS_EXPIRED]);

                return 'expired';
            }

            if ($providerStatus === 'failed' && $lockedOrder->isPending()) {
                $lockedOrder->update(['status' => Order::STATUS_FAILED]);

                return 'failed';
            }

            return 'unchanged';
        });

        if ($resultStatus === 'late_akbar_needs_review') {
            if ($log !== null) {
                $log->update([
                    'status' => WebhookLog::STATUS_NEEDS_REVIEW,
                    'note' => 'Pembayaran Try Out Akbar diterima setelah pendaftaran ditutup; ditandai needs_review.',
                    'processed_at' => now(),
                ]);
            }

            return [
                'http_status' => 202,
                'status' => 'needs_review',
                'message' => 'Pembayaran Try Out Akbar diterima setelah pendaftaran ditutup; ditandai needs_review.',
            ];
        }

        if ($resultStatus === 'late_class_quota_full_needs_review') {
            if ($log !== null) {
                $log->update([
                    'status' => WebhookLog::STATUS_NEEDS_REVIEW,
                    'note' => 'Pembayaran Kelas Offline diterima terlambat saat kuota sudah penuh; ditandai needs_review.',
                    'processed_at' => now(),
                ]);
            }

            return [
                'http_status' => 202,
                'status' => 'needs_review',
                'message' => 'Pembayaran Kelas Offline diterima saat kuota penuh; ditandai needs_review.',
            ];
        }

        if ($log !== null) {
            $log->update([
                'status' => WebhookLog::STATUS_PROCESSED,
                'note' => "Status terverifikasi: {$providerStatus} (hasil: {$resultStatus}).",
                'processed_at' => now(),
            ]);
        }

        return [
            'http_status' => 200,
            'status' => $resultStatus,
            'message' => 'Webhook diproses.',
        ];
    }

    /**
     * @return array{http_status: int, status: string, message: string}
     */
    private function markNeedsReview(Order $order, ?WebhookLog $log, string $reason): array
    {
        DB::transaction(function () use ($order): void {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! $lockedOrder->isPaid()) {
                $lockedOrder->update(['status' => Order::STATUS_NEEDS_REVIEW]);
            }
        });

        if ($log !== null) {
            $log->update([
                'status' => WebhookLog::STATUS_NEEDS_REVIEW,
                'note' => $reason,
                'processed_at' => now(),
            ]);
        }

        return [
            'http_status' => 202,
            'status' => 'needs_review',
            'message' => $reason,
        ];
    }

    private function findOrder(?string $ref, ?string $refClient): ?Order
    {
        if ($ref !== null) {
            $payment = Payment::query()->with('order.payment')->where('ref', $ref)->first();
            if ($payment?->order !== null) {
                return $payment->order;
            }
        }

        if ($refClient !== null) {
            return Order::query()->with('payment')->where('ref_client', $refClient)->first();
        }

        return null;
    }

    private function amountsMatch(Order $order, ?int $amount, ?int $grandTotal): bool
    {
        if ($amount !== null && $amount !== $order->amount) {
            return false;
        }

        if ($grandTotal !== null && $grandTotal !== $order->grand_total) {
            return false;
        }

        return true;
    }

    /**
     * @param  array<string, list<string|null>>  $headers
     * @return array<string, list<string|null>>
     */
    private function sanitizeHeaders(array $headers): array
    {
        $redacted = [];
        foreach ($headers as $key => $values) {
            $lower = strtolower($key);
            if (in_array($lower, ['authorization', 'cookie', 'x-api-key'], true)) {
                $redacted[$key] = ['[REDACTED]'];

                continue;
            }
            $redacted[$key] = $values;
        }

        return $redacted;
    }
}
