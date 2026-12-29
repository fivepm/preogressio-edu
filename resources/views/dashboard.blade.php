<x-user.layout
    title="Dashboard Peserta"
    description="Halaman akun peserta Progressio Edu Solutions."
    active="dashboard"
    max-width="max-w-4xl"
>
    <x-auth.card
        title="Halo, {{ $user->name }}"
        subtitle="Selamat datang di portal peserta Progressio Edu Solutions."
    >
        @if (session('status'))
            <x-auth.alert type="success" class="mb-5">
                {{ session('status') }}
            </x-auth.alert>
        @endif

        <div class="space-y-3 rounded-xl border border-line bg-mist p-4 text-sm text-slate-body">
            <div class="flex flex-col gap-1 sm:flex-row sm:justify-between">
                <span class="text-slate-muted">Email</span>
                <span class="font-semibold text-navy-ink">{{ $user->email }}</span>
            </div>
            <div class="flex flex-col gap-1 border-t border-line pt-3 sm:flex-row sm:justify-between">
                <span class="text-slate-muted">Nomor WhatsApp</span>
                <span class="font-semibold text-navy-ink tabular-nums">{{ $user->phone }}</span>
            </div>
        </div>

        <div class="mt-5 flex flex-wrap gap-3">
            <a
                href="{{ route('packages.index') }}"
                class="inline-flex min-h-11 items-center justify-center rounded-lg bg-navy px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
            >
                Lihat Katalog Paket
            </a>
            <a
                href="{{ route('orders.index') }}"
                class="inline-flex min-h-11 items-center justify-center rounded-lg border border-line px-5 py-2.5 text-sm font-semibold text-heading transition-colors hover:bg-mist"
            >
                Riwayat Transaksi
            </a>
        </div>

        @if (isset($activeEntitlements) && $activeEntitlements->isNotEmpty())
            <div class="mt-6 space-y-3 border-t border-line pt-5">
                <h2 class="font-display text-base font-bold text-heading">
                    Paket Aktif Kamu
                </h2>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @foreach ($activeEntitlements as $entitlement)
                        <a
                            href="{{ route('packages.show', $entitlement->package) }}"
                            class="group flex items-center gap-3.5 rounded-xl border border-line bg-surface p-3 text-sm transition-colors hover:border-navy hover:bg-mist dark:hover:border-yellow"
                        >
                            @if ($entitlement->package->thumbnailUrl())
                                <img
                                    src="{{ $entitlement->package->thumbnailUrl() }}"
                                    alt="{{ $entitlement->package->name }}"
                                    class="aspect-video w-20 shrink-0 rounded-lg border border-line object-cover"
                                    loading="lazy"
                                >
                            @else
                                <div class="flex aspect-video w-20 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-[#0D5EA6] to-navy text-[10px] font-bold text-yellow">
                                    {{ $entitlement->package->typeLabel() }}
                                </div>
                            @endif

                            <div class="min-w-0 flex-1">
                                <p class="truncate font-semibold text-navy-ink group-hover:text-heading">
                                    {{ $entitlement->package->name }}
                                </p>
                                <p class="mt-0.5 text-xs text-slate-muted">
                                    @if ($entitlement->ends_at)
                                        Aktif hingga {{ $entitlement->ends_at->copy()->timezone(config('progressio.display_timezone', 'Asia/Jakarta'))->translatedFormat('d M Y, H:i') }} WIB
                                    @else
                                        Akses selamanya
                                    @endif
                                </p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </x-auth.card>
</x-user.layout>
