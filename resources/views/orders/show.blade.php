<x-user.layout
    title="Detail Pembayaran"
    description="Instruksi pembayaran dan pembaruan status transaksi."
    active="orders"
    max-width="max-w-3xl"
>
    @php
        $displayTz = config('progressio.display_timezone', 'Asia/Jakarta');
        $payment = $order->payment;
        $statusBadgeClass = match ($order->status) {
            \App\Models\Order::STATUS_PAID => 'border-status-success-border bg-status-success-bg text-status-success-fg',
            \App\Models\Order::STATUS_EXPIRED, \App\Models\Order::STATUS_FAILED, \App\Models\Order::STATUS_CANCELLED => 'border-status-error-border bg-status-error-bg text-status-error-fg',
            default => 'border-line bg-mist text-navy-ink',
        };
        $qrisData = $payment?->qris_data;
        $isQrisImage = is_string($qrisData) && (
            str_starts_with($qrisData, 'data:image/')
            || str_starts_with($qrisData, 'https://')
            || str_starts_with($qrisData, 'http://')
        );
        $qrisSvg = null;
        if (! $isQrisImage && is_string($qrisData) && trim($qrisData) !== '') {
            try {
                $qrisSvg = \App\Support\QrCodeSvg::render(trim($qrisData));
            } catch (\Throwable) {
                $qrisSvg = null;
            }
        }
        $itemReturnUrl = match (true) {
            $order->isBundleOrder() && $order->bundle !== null => route('bundles.show', $order->bundle),
            $order->isAkbarOrder() && $order->tryoutAkbar !== null && \Illuminate\Support\Facades\Route::has('akbar.show') => route('akbar.show', $order->tryoutAkbar),
            $order->package !== null => route('packages.show', $order->package),
            default => route('packages.index'),
        };
    @endphp

    <div
        class="space-y-6"
        @if ($order->isPending())
            data-payment-poll-url="{{ route('orders.status', $order) }}"
            data-payment-poll-interval="5000"
        @endif
    >
        <x-auth.card
            title="Pembayaran {{ $order->itemName() }}"
            subtitle="Kode order: {{ $order->ref_client }}"
        >
            @if (session('status'))
                <x-auth.alert type="success" class="mb-5">
                    {{ session('status') }}
                </x-auth.alert>
            @endif

            @if (session('error'))
                <x-auth.alert type="error" class="mb-5">
                    {{ session('error') }}
                </x-auth.alert>
            @endif

            <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line bg-mist p-4">
                <div class="space-y-0.5">
                    <p class="text-xs text-slate-muted">Status Transaksi</p>
                    <span
                        data-payment-status-badge
                        class="inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-semibold {{ $statusBadgeClass }}"
                    >
                        {{ $order->statusLabel() }}
                    </span>
                </div>

                @if ($order->expires_at && $order->isPending())
                    <div class="text-left sm:text-right">
                        <p class="text-xs text-slate-muted">Batas Pembayaran</p>
                        <p class="text-sm font-semibold text-navy-ink tabular-nums">
                            {{ $order->expires_at->copy()->timezone($displayTz)->translatedFormat('d M Y, H:i') }} WIB
                        </p>
                    </div>
                @elseif ($order->paid_at && $order->isPaid())
                    <div class="text-left sm:text-right">
                        <p class="text-xs text-slate-muted">Dibayar Pada</p>
                        <p class="text-sm font-semibold text-navy-ink tabular-nums">
                            {{ $order->paid_at->copy()->timezone($displayTz)->translatedFormat('d M Y, H:i') }} WIB
                        </p>
                    </div>
                @endif
            </div>

            @if ($order->isPaid())
                <x-auth.alert type="success" class="mb-5">
                    Pembayaran telah diterima dan akses paket kamu sudah aktif.
                </x-auth.alert>
            @elseif ($order->isNeedsReview())
                <x-auth.alert type="info" class="mb-5">
                    Pembayaran kamu sedang ditinjau oleh admin. Akses akan dibuka setelah verifikasi selesai.
                </x-auth.alert>
            @elseif ($order->isExpired())
                <div class="mb-5 space-y-3 rounded-xl border border-status-error-border bg-status-error-bg p-4 text-sm text-status-error-fg">
                    <p class="font-medium">
                        Pesanan ini sudah kedaluwarsa (batas waktu berakhir atau dibatalkan). Kamu dapat membuat pesanan baru dari halaman paket.
                    </p>
                    <div>
                        <a
                            href="{{ $itemReturnUrl }}"
                            class="inline-flex min-h-10 items-center justify-center rounded-lg bg-navy px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                        >
                            Kembali ke Halaman {{ $order->itemTypeLabel() }}
                        </a>
                    </div>
                </div>
            @elseif ($order->isCancelled())
                <div class="mb-5 space-y-3 rounded-xl border border-status-error-border bg-status-error-bg p-4 text-sm text-status-error-fg">
                    <p class="font-medium">
                        Pembelian ini telah dibatalkan. Kamu dapat memilih metode pembayaran lain untuk membeli item ini kembali.
                    </p>
                    <div>
                        <a
                            href="{{ $itemReturnUrl }}"
                            class="inline-flex min-h-10 items-center justify-center rounded-lg bg-navy px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                        >
                            Kembali ke Halaman {{ $order->itemTypeLabel() }}
                        </a>
                    </div>
                </div>
            @endif

            @if ($payment && $order->isPending())
                @if ($payment->method === \App\Models\Payment::METHOD_VA)
                    <div class="mb-5 space-y-3 rounded-xl border border-line bg-surface p-4 sm:p-5">
                        <p class="text-xs font-semibold text-slate-muted">
                            {{ $payment->methodLabel() }}
                        </p>

                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-xs text-slate-muted">Nomor Virtual Account</p>
                                <p
                                    id="va-number-value"
                                    class="mt-0.5 font-display text-xl font-bold tracking-wide text-heading tabular-nums sm:text-2xl"
                                >
                                    {{ $payment->va_number ?: 'Menunggu nomor VA' }}
                                </p>
                            </div>

                            @if ($payment->va_number)
                                <button
                                    type="button"
                                    data-copy-text="{{ $payment->va_number }}"
                                    class="inline-flex min-h-11 items-center justify-center rounded-lg border border-line bg-mist px-4 py-2 text-sm font-semibold text-heading transition-colors hover:bg-ice"
                                >
                                    Salin Nomor VA
                                </button>
                            @endif
                        </div>
                    </div>
                @elseif ($payment->method === \App\Models\Payment::METHOD_QRIS)
                    <div class="mb-5 space-y-4 rounded-xl border border-line bg-surface p-4 text-center sm:p-6">
                        <div class="space-y-1">
                            <p class="text-xs font-semibold text-slate-muted">
                                Pembayaran QRIS
                            </p>
                            <p class="text-sm text-slate-body">
                                Scan kode QRIS di bawah ini menggunakan aplikasi mobile banking atau e-wallet kamu.
                            </p>
                        </div>

                        @if ($isQrisImage)
                            <div class="mx-auto w-fit rounded-xl border border-line bg-white p-3.5 shadow-sm">
                                <img
                                    src="{{ $qrisData }}"
                                    alt="Kode QRIS untuk pembayaran {{ $order->ref_client }}"
                                    class="h-60 w-60 object-contain sm:h-64 sm:w-64"
                                >
                            </div>
                        @elseif ($qrisSvg)
                            <div class="mx-auto w-fit rounded-xl border border-line bg-white p-3.5 shadow-sm">
                                <div class="h-60 w-60 sm:h-64 sm:w-64" data-qris-svg>
                                    {!! $qrisSvg !!}
                                </div>
                            </div>
                        @elseif ($qrisData)
                            <div class="mx-auto max-w-md space-y-2 rounded-xl border border-line bg-mist p-4 text-left">
                                <p class="text-xs font-semibold text-heading">Data QRIS</p>
                                <p class="break-all font-mono text-xs text-slate-body">{{ $qrisData }}</p>
                            </div>
                        @endif

                        @if ($isQrisImage || $qrisSvg)
                            <div class="pt-1">
                                <button
                                    type="button"
                                    data-download-qris
                                    data-qris-brand="{{ config('landing.brand.name', 'Progressio Edu Solutions') }}"
                                    data-qris-package="{{ $order->itemName() }}"
                                    data-qris-total="Rp {{ number_format($order->grand_total, 0, ',', '.') }}"
                                    data-qris-ref="{{ $order->ref_client }}"
                                    data-qris-expires="{{ $order->expires_at ? $order->expires_at->copy()->timezone($displayTz)->translatedFormat('d M Y, H:i').' WIB' : '-' }}"
                                    data-qris-filename="qris-{{ strtolower($order->ref_client) }}.png"
                                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-navy px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2"/>
                                    </svg>
                                    <span>Unduh Gambar QRIS</span>
                                </button>
                            </div>
                        @endif
                    </div>
                @endif
            @endif

            <div class="space-y-2.5 rounded-xl border border-line bg-mist p-4 text-sm">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-slate-muted">Harga Paket</span>
                    <span class="font-semibold text-navy-ink tabular-nums">
                        Rp {{ number_format($order->original_amount ?? ($order->amount + $order->promo_discount), 0, ',', '.') }}
                    </span>
                </div>
                @if ($order->promo_discount > 0)
                    <div class="flex items-center justify-between gap-2 text-status-success-fg">
                        <span>Diskon Promo{{ $order->promo_code ? " ({$order->promo_code})" : '' }}</span>
                        <span class="font-semibold tabular-nums">
                            -Rp {{ number_format($order->promo_discount, 0, ',', '.') }}
                        </span>
                    </div>
                @endif
                <div class="flex items-center justify-between gap-2">
                    <span class="text-slate-muted">Biaya Admin</span>
                    <span class="font-semibold text-navy-ink tabular-nums">
                        Rp {{ number_format($order->admin_fee, 0, ',', '.') }}
                    </span>
                </div>
                <div class="flex items-center justify-between gap-2 border-t border-line pt-2.5">
                    <span class="font-semibold text-heading">Total Pembayaran</span>
                    <span class="font-display text-lg font-bold text-heading tabular-nums">
                        Rp {{ number_format($order->grand_total, 0, ',', '.') }}
                    </span>
                </div>
            </div>

            @if ($order->isPending())
                <div class="mt-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p data-payment-poll-note class="text-xs text-slate-muted">
                        Status pembayaran diperbarui otomatis setiap beberapa detik.
                    </p>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <button
                            type="button"
                            data-payment-poll-refresh
                            class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line px-4 py-2 text-sm font-semibold text-heading transition-colors hover:bg-mist"
                        >
                            Periksa Status Sekarang
                        </button>

                        <form
                            method="POST"
                            action="{{ route('orders.cancel', $order) }}"
                            onsubmit="return window.confirm('Batalkan pembelian ini? Kamu bisa membuat pesanan baru dengan metode pembayaran lain.');"
                            data-loading-form
                        >
                            @csrf
                            <x-auth.button variant="danger" :full-width="false" loading-text="Membatalkan...">
                                Batalkan Pembelian
                            </x-auth.button>
                        </form>
                    </div>
                </div>
            @endif
        </x-auth.card>
    </div>
</x-user.layout>
