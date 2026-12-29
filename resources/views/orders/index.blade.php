<x-auth.layout
    title="Riwayat Transaksi"
    description="Daftar transaksi pembelian paket try out milik akun kamu."
    max-width="max-w-4xl"
>
    <x-slot:headerActions>
        <a
            href="{{ route('packages.index') }}"
            class="inline-flex min-h-11 items-center rounded-lg border border-line px-3.5 text-sm font-semibold text-heading transition-colors hover:bg-mist"
        >
            Katalog Paket
        </a>
        <a
            href="{{ route('dashboard') }}"
            class="inline-flex min-h-11 items-center rounded-lg border border-line px-3.5 text-sm font-semibold text-heading transition-colors hover:bg-mist"
        >
            Dashboard
        </a>
    </x-slot:headerActions>

    <div class="space-y-6">
        <div class="space-y-1">
            <h1 class="font-display text-2xl font-bold text-heading sm:text-3xl">
                Riwayat Transaksi
            </h1>
            <p class="text-sm text-slate-body">
                Pantau status pembayaran dan detail tagihan paket try out kamu.
            </p>
        </div>

        <x-auth.card title="Daftar Order">
            @if ($orders->isEmpty())
                <div class="space-y-4 rounded-xl border border-line bg-mist px-4 py-8 text-center">
                    <p class="text-sm text-slate-body">
                        Kamu belum memiliki transaksi pembayaran.
                    </p>
                    <a
                        href="{{ route('packages.index') }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg bg-navy px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                    >
                        Jelajahi Katalog Paket
                    </a>
                </div>
            @else
                <div class="space-y-3">
                    @foreach ($orders as $order)
                        @php
                            $badgeClass = match ($order->status) {
                                \App\Models\Order::STATUS_PAID => 'border-status-success-border bg-status-success-bg text-status-success-fg',
                                \App\Models\Order::STATUS_EXPIRED, \App\Models\Order::STATUS_FAILED, \App\Models\Order::STATUS_CANCELLED => 'border-status-error-border bg-status-error-bg text-status-error-fg',
                                default => 'border-line bg-mist text-navy-ink',
                            };
                        @endphp
                        <div class="flex flex-col gap-3 rounded-xl border border-line bg-surface p-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="font-display text-base font-bold text-heading">
                                        {{ $order->package->name }}
                                    </h2>
                                    <span class="inline-flex items-center rounded-md border px-2.5 py-0.5 text-xs font-semibold {{ $badgeClass }}">
                                        {{ $order->statusLabel() }}
                                    </span>
                                </div>
                                <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-muted">
                                    <span>Kode: <code class="text-navy-ink">{{ $order->ref_client }}</code></span>
                                    @if ($order->payment)
                                        <span>Metode: <strong class="text-navy-ink">{{ $order->payment->methodLabel() }}</strong></span>
                                    @endif
                                    <span>Total: <strong class="text-navy-ink tabular-nums">Rp {{ number_format($order->grand_total, 0, ',', '.') }}</strong></span>
                                    <span>{{ $order->created_at->copy()->timezone(config('progressio.display_timezone', 'Asia/Jakarta'))->translatedFormat('d M Y, H:i') }} WIB</span>
                                </div>
                            </div>

                            <a
                                href="{{ route('orders.show', $order) }}"
                                class="inline-flex min-h-10 shrink-0 items-center justify-center rounded-lg border border-line px-4 py-2 text-sm font-semibold text-heading transition-colors hover:bg-mist"
                            >
                                Lihat Detail
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-auth.card>
    </div>
</x-auth.layout>
