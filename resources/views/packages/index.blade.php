<x-auth.layout
    title="Katalog Paket Try Out"
    description="Pilih paket try out SKD CPNS atau Sekolah Kedinasan yang tersedia."
    max-width="max-w-5xl"
>
    <x-slot:headerActions>
        <a
            href="{{ route('dashboard') }}"
            class="inline-flex min-h-11 items-center rounded-lg border border-line px-3.5 text-sm font-semibold text-heading transition-colors hover:bg-mist"
        >
            Dashboard
        </a>
        <a
            href="{{ route('orders.index') }}"
            class="inline-flex min-h-11 items-center rounded-lg border border-line px-3.5 text-sm font-semibold text-heading transition-colors hover:bg-mist"
        >
            Transaksi
        </a>
    </x-slot:headerActions>

    <div class="space-y-6">
        <div class="space-y-1">
            <h1 class="font-display text-2xl font-bold text-heading sm:text-3xl">
                Katalog Paket Try Out
            </h1>
            <p class="text-sm text-slate-body">
                Pilih paket latihan SKD yang sesuai dengan target seleksi kamu.
            </p>
        </div>

        @if ($packages->isEmpty())
            <x-auth.card title="Belum Ada Paket Tersedia">
                <p class="text-sm text-slate-body">
                    Paket try out sedang disiapkan oleh tim Progressio. Silakan cek kembali dalam waktu dekat.
                </p>
            </x-auth.card>
        @else
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($packages as $package)
                    @php($hasAccess = in_array($package->id, $activePackageIds, true))
                    <article class="flex flex-col justify-between rounded-2xl border border-line bg-card p-5 shadow-sm transition-colors">
                        <div class="space-y-3">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center rounded-md border border-line bg-mist px-2.5 py-0.5 text-xs font-semibold text-navy-ink">
                                    {{ $package->typeLabel() }}
                                </span>
                                @if ($hasAccess)
                                    <span class="inline-flex items-center rounded-md border border-status-success-border bg-status-success-bg px-2.5 py-0.5 text-xs font-semibold text-status-success-fg">
                                        Akses Aktif
                                    </span>
                                @elseif ($package->isFree())
                                    <span class="inline-flex items-center rounded-md border border-line bg-ice px-2.5 py-0.5 text-xs font-semibold text-heading">
                                        Gratis
                                    </span>
                                @endif
                            </div>

                            <h2 class="font-display text-lg font-bold text-heading">
                                {{ $package->name }}
                            </h2>

                            @if ($package->description)
                                <p class="text-sm leading-relaxed text-slate-body">
                                    {{ $package->description }}
                                </p>
                            @endif
                        </div>

                        <div class="mt-5 space-y-4 border-t border-line pt-4">
                            <div class="flex items-baseline justify-between gap-2">
                                <span class="font-display text-xl font-bold text-heading tabular-nums">
                                    {{ $package->formattedPrice() }}
                                </span>
                                <span class="text-xs font-medium text-slate-muted">
                                    {{ $package->accessLabel() }}
                                </span>
                            </div>

                            <a
                                href="{{ route('packages.show', $package) }}"
                                class="inline-flex min-h-11 w-full items-center justify-center rounded-lg px-4 py-2.5 text-sm font-semibold transition-colors {{ $hasAccess ? 'border border-line bg-transparent text-heading hover:bg-mist' : 'bg-navy text-white hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep' }}"
                            >
                                {{ $hasAccess ? 'Lihat Detail Paket' : ($package->isFree() ? 'Ambil Akses Gratis' : 'Pilih Paket') }}
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</x-auth.layout>
