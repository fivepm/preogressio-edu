<x-auth.layout
    title="Transaksi & Hak Akses"
    description="Panel admin untuk memantau transaksi pembayaran, webhook, dan hak akses peserta."
    max-width="max-w-5xl"
>
    <x-slot:headerActions>
        <form method="POST" action="{{ route('admin.logout') }}" data-loading-form>
            @csrf
            <x-auth.button variant="secondary" :full-width="false" loading-text="Keluar...">
                Keluar Admin
            </x-auth.button>
        </form>
    </x-slot:headerActions>

    <div class="space-y-6">
        <x-admin.nav active="transactions" />

        @if (session('status'))
            <x-auth.alert type="success">
                {{ session('status') }}
            </x-auth.alert>
        @endif

        @if (session('error'))
            <x-auth.alert type="error">
                {{ session('error') }}
            </x-auth.alert>
        @endif

        <x-auth.card
            title="Filter Transaksi"
            subtitle="Cari berdasarkan kode order, referensi Paycraft, atau email/nama peserta."
        >
            <form method="GET" action="{{ route('admin.transactions.index') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                <x-auth.input
                    name="q"
                    label="Pencarian"
                    placeholder="Kode order / email"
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
        </x-auth.card>

        <x-auth.card title="Daftar Transaksi">
            @if ($orders->isEmpty())
                <p class="rounded-xl border border-line bg-mist px-4 py-6 text-center text-sm text-slate-body">
                    Tidak ada transaksi yang sesuai filter.
                </p>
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
                                    <span class="font-display text-sm font-bold text-heading">
                                        {{ $order->ref_client }}
                                    </span>
                                    <span class="inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-semibold {{ $badgeClass }}">
                                        {{ $order->statusLabel() }}
                                    </span>
                                    @if ($order->payment)
                                        <span class="text-xs font-medium text-slate-muted">
                                            {{ $order->payment->methodLabel() }}
                                        </span>
                                    @endif
                                </div>
                                <p class="text-sm text-navy-ink">
                                    {{ $order->user->name }} ({{ $order->user->email }}) | {{ $order->package->name }}
                                </p>
                                <p class="text-xs text-slate-muted tabular-nums">
                                    Total: Rp {{ number_format($order->grand_total, 0, ',', '.') }} | {{ $order->created_at->copy()->timezone(config('progressio.display_timezone', 'Asia/Jakarta'))->translatedFormat('d M Y, H:i') }} WIB
                                </p>
                            </div>

                            <a
                                href="{{ route('admin.transactions.show', $order) }}"
                                class="inline-flex min-h-10 shrink-0 items-center justify-center rounded-lg border border-line px-4 py-2 text-sm font-semibold text-heading transition-colors hover:bg-mist"
                            >
                                Detail & Webhook
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-auth.card>

        <x-auth.card
            title="Beri Hak Akses Manual"
            subtitle="Berikan akses paket secara langsung kepada peserta. Semua tindakan dicatat di audit log."
        >
            <form method="POST" action="{{ route('admin.entitlements.grant') }}" data-loading-form class="space-y-4">
                @csrf

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <x-auth.input
                        name="email"
                        label="Email peserta"
                        type="email"
                        placeholder="peserta@contoh.id"
                        required
                    />

                    <x-auth.select name="package_id" label="Paket" required>
                        <option value="">Pilih paket</option>
                        @foreach ($packages as $package)
                            <option value="{{ $package->id }}" @selected((string) old('package_id') === (string) $package->id)>
                                {{ $package->name }}
                            </option>
                        @endforeach
                    </x-auth.select>

                    <x-auth.input
                        name="access_days"
                        label="Masa aktif khusus (hari)"
                        type="number"
                        min="1"
                        placeholder="Ikuti pengaturan paket"
                    />
                </div>

                <x-auth.input
                    name="note"
                    label="Catatan audit (opsional)"
                    placeholder="Contoh: Kompensasi atau pembayaran manual"
                />

                <div class="sm:w-fit">
                    <x-auth.button :full-width="false" loading-text="Memberikan akses...">
                        Berikan Akses Paket
                    </x-auth.button>
                </div>
            </form>
        </x-auth.card>

        <x-auth.card title="Hak Akses Terbaru">
            @if ($recentEntitlements->isEmpty())
                <p class="text-sm text-slate-body">Belum ada hak akses peserta yang tercatat.</p>
            @else
                <div class="space-y-3">
                    @foreach ($recentEntitlements as $entitlement)
                        <div class="flex flex-col gap-3 rounded-xl border border-line bg-surface p-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-semibold text-heading">
                                        {{ $entitlement->user->email }}
                                    </span>
                                    <span class="rounded-md border border-line bg-mist px-2 py-0.5 text-xs font-semibold text-navy-ink">
                                        {{ $entitlement->package->name }}
                                    </span>
                                    <span class="text-xs text-slate-muted">
                                        Sumber: {{ $entitlement->source }}
                                    </span>
                                    @if ($entitlement->isActive())
                                        <span class="rounded-md border border-status-success-border bg-status-success-bg px-2 py-0.5 text-xs font-semibold text-status-success-fg">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="rounded-md border border-status-error-border bg-status-error-bg px-2 py-0.5 text-xs font-semibold text-status-error-fg">
                                            {{ $entitlement->revoked_at ? 'Dicabut' : 'Berakhir' }}
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs text-slate-muted">
                                    Mulai: {{ $entitlement->starts_at->copy()->timezone(config('progressio.display_timezone', 'Asia/Jakarta'))->translatedFormat('d M Y, H:i') }} WIB
                                    | Berakhir: {{ $entitlement->ends_at ? $entitlement->ends_at->copy()->timezone(config('progressio.display_timezone', 'Asia/Jakarta'))->translatedFormat('d M Y, H:i').' WIB' : 'Selamanya' }}
                                </p>
                            </div>

                            @if ($entitlement->revoked_at === null)
                                <form method="POST" action="{{ route('admin.entitlements.revoke', $entitlement) }}" data-loading-form>
                                    @csrf
                                    @method('PATCH')
                                    <x-auth.button variant="danger" :full-width="false" loading-text="Mencabut...">
                                        Cabut Akses
                                    </x-auth.button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </x-auth.card>
    </div>
</x-auth.layout>
