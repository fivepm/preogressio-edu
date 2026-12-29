<x-auth.layout
    title="Detail Transaksi {{ $order->ref_client }}"
    description="Detail order, log webhook Paycraft, status hak akses, dan audit log."
    max-width="max-w-5xl"
>
    <x-slot:headerActions>
        <a
            href="{{ route('admin.transactions.index') }}"
            class="inline-flex min-h-11 items-center rounded-lg border border-line px-4 text-sm font-semibold text-heading transition-colors hover:bg-mist"
        >
            Kembali ke Transaksi
        </a>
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
            title="Order {{ $order->ref_client }}"
            subtitle="Status: {{ $order->statusLabel() }}"
        >
            <div class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                <div class="space-y-2 rounded-xl border border-line bg-mist p-4">
                    <p><span class="text-slate-muted">Peserta:</span> <strong class="text-navy-ink">{{ $order->user->name }}</strong> ({{ $order->user->email }})</p>
                    <p><span class="text-slate-muted">Paket:</span> <strong class="text-navy-ink">{{ $order->package->name }}</strong></p>
                    <p class="tabular-nums"><span class="text-slate-muted">Harga / Admin / Total:</span> <strong class="text-navy-ink">Rp {{ number_format($order->amount, 0, ',', '.') }} / Rp {{ number_format($order->admin_fee, 0, ',', '.') }} / Rp {{ number_format($order->grand_total, 0, ',', '.') }}</strong></p>
                </div>

                <div class="space-y-2 rounded-xl border border-line bg-mist p-4">
                    <p><span class="text-slate-muted">Metode:</span> <strong class="text-navy-ink">{{ $order->payment?->methodLabel() ?? '-' }}</strong></p>
                    <p><span class="text-slate-muted">Ref Paycraft:</span> <code class="text-navy-ink">{{ $order->payment?->ref ?? '-' }}</code></p>
                    <p><span class="text-slate-muted">Status Provider:</span> <strong class="text-navy-ink">{{ $order->payment?->provider_status ?? '-' }}</strong></p>
                </div>
            </div>

            @if ($order->isNeedsReview())
                <form
                    method="POST"
                    action="{{ route('admin.transactions.approve-review', $order) }}"
                    data-loading-form
                    class="mt-5 space-y-3 rounded-xl border border-line bg-surface p-4"
                >
                    @csrf
                    <x-auth.input
                        name="note"
                        label="Catatan persetujuan (opsional)"
                        placeholder="Contoh: Terverifikasi cocok dengan mutasi dashboard Paycraft"
                    />
                    <div class="sm:w-fit">
                        <x-auth.button :full-width="false" loading-text="Menyetujui...">
                            Setujui Transaksi & Buka Akses
                        </x-auth.button>
                    </div>
                </form>
            @endif

            @if ($order->entitlement)
                <div class="mt-5 flex flex-col gap-3 rounded-xl border border-line bg-surface p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="text-sm">
                        <p class="font-semibold text-heading">
                            Hak Akses Terkait: {{ $order->entitlement->isActive() ? 'Aktif' : ($order->entitlement->revoked_at ? 'Dicabut' : 'Berakhir') }}
                        </p>
                        <p class="text-xs text-slate-muted">
                            Mulai {{ $order->entitlement->starts_at->copy()->timezone(config('progressio.display_timezone', 'Asia/Jakarta'))->translatedFormat('d M Y, H:i') }} WIB
                            | Berakhir {{ $order->entitlement->ends_at ? $order->entitlement->ends_at->copy()->timezone(config('progressio.display_timezone', 'Asia/Jakarta'))->translatedFormat('d M Y, H:i').' WIB' : 'Selamanya' }}
                        </p>
                    </div>

                    @if ($order->entitlement->revoked_at === null)
                        <form method="POST" action="{{ route('admin.entitlements.revoke', $order->entitlement) }}" data-loading-form>
                            @csrf
                            @method('PATCH')
                            <x-auth.button variant="danger" :full-width="false" loading-text="Mencabut...">
                                Cabut Akses
                            </x-auth.button>
                        </form>
                    @endif
                </div>
            @endif
        </x-auth.card>

        <x-auth.card title="Riwayat Webhook Paycraft">
            @if ($webhookLogs->isEmpty())
                <p class="text-sm text-slate-body">Belum ada webhook yang tercatat untuk transaksi ini.</p>
            @else
                <div class="space-y-3">
                    @foreach ($webhookLogs as $wh)
                        <div class="rounded-xl border border-line bg-surface p-4 text-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-semibold text-heading">
                                    Channel: {{ strtoupper($wh->channel) }} | Status: {{ $wh->status }} | Signature: {{ $wh->signature_valid ? 'Valid' : 'Tidak Valid' }}
                                </span>
                                <span class="text-slate-muted">
                                    {{ $wh->created_at->copy()->timezone(config('progressio.display_timezone', 'Asia/Jakarta'))->translatedFormat('d M Y, H:i:s') }} WIB
                                </span>
                            </div>
                            @if ($wh->note)
                                <p class="mt-1.5 text-slate-body">{{ $wh->note }}</p>
                            @endif
                            <pre class="mt-2 overflow-x-auto rounded-lg border border-line bg-mist p-3 text-[11px] text-navy-ink">{{ $wh->payload }}</pre>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-auth.card>

        <x-auth.card title="Audit Log Terkait">
            @if ($auditLogs->isEmpty())
                <p class="text-sm text-slate-body">Belum ada catatan audit untuk transaksi ini.</p>
            @else
                <div class="space-y-2.5">
                    @foreach ($auditLogs as $log)
                        <div class="rounded-xl border border-line bg-surface p-3 text-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-semibold text-heading">
                                    {{ $log->action }} ({{ $log->actor_type }}: {{ $log->actor_identifier ?? '-' }})
                                </span>
                                <span class="text-slate-muted">
                                    {{ $log->created_at->copy()->timezone(config('progressio.display_timezone', 'Asia/Jakarta'))->translatedFormat('d M Y, H:i:s') }} WIB
                                </span>
                            </div>
                            @if (! empty($log->metadata))
                                <pre class="mt-1.5 overflow-x-auto rounded-lg bg-mist p-2 text-[11px] text-navy-ink">{{ json_encode($log->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </x-auth.card>
    </div>
</x-auth.layout>
