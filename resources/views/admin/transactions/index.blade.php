<x-admin.layout
    title="Transaksi"
    subtitle="Pantau transaksi pembayaran, status Paycraft, dan riwayat webhook."
    description="Panel admin untuk memantau transaksi pembayaran dan webhook."
    active="transactions"
>
    <div class="rounded-2xl border border-line bg-card p-4 sm:p-5">
        <form method="GET" action="{{ route('admin.transactions.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <x-auth.input
                name="q"
                label="Pencarian"
                placeholder="Kode order / ref / email"
                :value="$filters['q']"
            />

            <x-auth.select name="status" label="Status">
                <option value="">Semua status</option>
                <option value="pending" @selected($filters['status'] === 'pending')>Menunggu Pembayaran</option>
                <option value="paid" @selected($filters['status'] === 'paid')>Lunas</option>
                <option value="needs_review" @selected($filters['status'] === 'needs_review')>Perlu Tinjauan</option>
                <option value="expired" @selected($filters['status'] === 'expired')>Kedaluwarsa</option>
                <option value="cancelled" @selected($filters['status'] === 'cancelled')>Dibatalkan</option>
                <option value="failed" @selected($filters['status'] === 'failed')>Gagal</option>
            </x-auth.select>

            <x-auth.select name="method" label="Metode">
                <option value="">Semua metode</option>
                <option value="va" @selected($filters['method'] === 'va')>Virtual Account</option>
                <option value="qris" @selected($filters['method'] === 'qris')>QRIS</option>
            </x-auth.select>

            <div class="flex items-end gap-2">
                <x-auth.button :full-width="false" loading-text="Mencari...">
                    Terapkan
                </x-auth.button>
                <a
                    href="{{ route('admin.transactions.index') }}"
                    class="inline-flex min-h-11 items-center rounded-lg border border-line px-3.5 text-sm font-semibold text-heading hover:bg-mist"
                >
                    Reset
                </a>
            </div>
        </form>
    </div>

    @if ($orders->isEmpty())
        <div class="rounded-2xl border border-line bg-card px-6 py-12 text-center">
            <p class="font-display text-base font-bold text-heading">Tidak ada transaksi ditemukan</p>
            <p class="mt-1 text-sm text-slate-body">Coba ubah filter pencarian atau status transaksi.</p>
        </div>
    @else
        <div tabindex="0" role="region" aria-label="Daftar transaksi" class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Kode Order</th>
                        <th scope="col">Peserta</th>
                        <th scope="col">Paket</th>
                        <th scope="col">Metode</th>
                        <th scope="col">Total</th>
                        <th scope="col">Status</th>
                        <th scope="col">Waktu</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($orders as $order)
                        @php
                            $badgeClass = match ($order->status) {
                                \App\Models\Order::STATUS_PAID => 'border-status-success-border bg-status-success-bg text-status-success-fg',
                                \App\Models\Order::STATUS_EXPIRED, \App\Models\Order::STATUS_FAILED, \App\Models\Order::STATUS_CANCELLED => 'border-status-error-border bg-status-error-bg text-status-error-fg',
                                default => 'border-line bg-mist text-navy-ink',
                            };
                        @endphp
                        <tr>
                            <td class="whitespace-nowrap">
                                <span class="font-mono text-xs font-bold text-heading">{{ $order->ref_client }}</span>
                                @if ($order->payment?->ref)
                                    <p class="mt-0.5 font-mono text-[11px] text-slate-muted">{{ $order->payment->ref }}</p>
                                @endif
                            </td>
                            <td>
                                <p class="font-semibold text-navy-ink">{{ $order->user->name }}</p>
                                <p class="text-xs text-slate-muted">{{ $order->user->email }}</p>
                            </td>
                            <td class="text-navy-ink">
                                {{ $order->itemName() }}
                                <p class="text-[11px] text-slate-muted">{{ $order->itemTypeLabel() }}</p>
                            </td>
                            <td class="whitespace-nowrap text-xs font-medium text-slate-body">
                                {{ $order->payment?->methodLabel() ?? '-' }}
                            </td>
                            <td class="whitespace-nowrap font-semibold text-navy-ink tabular-nums">
                                Rp {{ number_format($order->grand_total, 0, ',', '.') }}
                            </td>
                            <td class="whitespace-nowrap">
                                <span class="inline-flex items-center rounded-md border px-2.5 py-0.5 text-xs font-semibold {{ $badgeClass }}">
                                    {{ $order->statusLabel() }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap text-xs text-slate-muted tabular-nums">
                                {{ $order->created_at->copy()->timezone(config('progressio.display_timezone', 'Asia/Jakarta'))->translatedFormat('d M Y, H:i') }} WIB
                            </td>
                            <td class="whitespace-nowrap text-right">
                                <a
                                    href="{{ route('admin.transactions.show', $order) }}"
                                    class="inline-flex min-h-9 items-center justify-center rounded-lg border border-line px-3 py-1.5 text-xs font-semibold text-heading transition-colors hover:bg-mist"
                                >
                                    Detail &amp; Webhook
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($orders->hasPages())
            <div>
                {{ $orders->links() }}
            </div>
        @endif
    @endif
</x-admin.layout>
