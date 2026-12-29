<x-auth.layout
    title="Dashboard Peserta"
    description="Halaman akun peserta Progressio Edu Solutions."
    max-width="max-w-2xl"
>
    <x-slot:headerActions>
        <a
            href="{{ route('packages.index') }}"
            class="inline-flex min-h-11 items-center rounded-lg border border-line px-3.5 text-sm font-semibold text-heading transition-colors hover:bg-mist"
        >
            Katalog Paket
        </a>
        <a
            href="{{ route('orders.index') }}"
            class="inline-flex min-h-11 items-center rounded-lg border border-line px-3.5 text-sm font-semibold text-heading transition-colors hover:bg-mist"
        >
            Transaksi
        </a>
        <form method="POST" action="{{ route('logout') }}" data-loading-form>
            @csrf
            <x-auth.button variant="secondary" :full-width="false" loading-text="Keluar...">
                Keluar
            </x-auth.button>
        </form>
    </x-slot:headerActions>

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
                <div class="space-y-2.5">
                    @foreach ($activeEntitlements as $entitlement)
                        <a
                            href="{{ route('packages.show', $entitlement->package) }}"
                            class="flex flex-col gap-1 rounded-xl border border-line bg-mist px-4 py-3 text-sm transition-colors hover:border-navy dark:hover:border-yellow sm:flex-row sm:items-center sm:justify-between"
                        >
                            <span class="font-semibold text-navy-ink">
                                {{ $entitlement->package->name }}
                            </span>
                            <span class="text-xs text-slate-muted">
                                @if ($entitlement->ends_at)
                                    Aktif hingga {{ $entitlement->ends_at->copy()->timezone(config('progressio.display_timezone', 'Asia/Jakarta'))->translatedFormat('d M Y, H:i') }} WIB
                                @else
                                    Akses selamanya
                                @endif
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('logout') }}" data-loading-form class="mt-6 sm:w-fit">
            @csrf
            <x-auth.button variant="secondary" :full-width="false" loading-text="Keluar...">
                Keluar dari Akun
            </x-auth.button>
        </form>
    </x-auth.card>
</x-auth.layout>
