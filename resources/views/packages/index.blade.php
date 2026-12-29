<x-user.layout
    title="Katalog Paket Try Out"
    description="Pilih paket try out SKD CPNS atau Sekolah Kedinasan yang tersedia."
    active="packages"
    max-width="max-w-6xl"
>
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
            <x-auth.card title="{{ ! empty($hasOwnedPackages) ? 'Semua Paket Sudah Dimiliki' : 'Belum Ada Paket Tersedia' }}">
                @if (! empty($hasOwnedPackages))
                    <p class="text-sm text-slate-body">
                        Semua paket try out yang tersedia saat ini sudah kamu miliki. Buka halaman Paket Try Out Saya untuk mulai berlatih.
                    </p>
                    <div class="mt-5">
                        <a
                            href="{{ route('packages.mine') }}"
                            class="inline-flex min-h-11 items-center justify-center rounded-lg bg-navy px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                        >
                            Buka Paket Try Out Saya
                        </a>
                    </div>
                @else
                    <p class="text-sm text-slate-body">
                        Paket try out sedang disiapkan oleh tim Progressio. Silakan cek kembali dalam waktu dekat.
                    </p>
                @endif
            </x-auth.card>
        @else
            <div class="grid grid-cols-1 gap-3.5 md:grid-cols-2 md:gap-6 lg:grid-cols-3">
                @foreach ($packages as $package)
                    @php($thumbnailUrl = $package->thumbnailUrl())
                    <article class="group flex flex-row items-center gap-3 overflow-hidden rounded-2xl border border-line bg-card p-3 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md md:flex-col md:items-stretch md:gap-0 md:p-0">
                        {{-- Thumbnail Foto Paket --}}
                        <div class="relative aspect-video w-24 shrink-0 overflow-hidden rounded-xl border border-line bg-navy sm:w-28 md:w-full md:rounded-none md:border-x-0 md:border-t-0 md:border-b">
                            @if ($thumbnailUrl)
                                <img
                                    src="{{ $thumbnailUrl }}"
                                    alt="{{ $package->name }}"
                                    class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]"
                                    loading="lazy"
                                >
                            @else
                                <div class="flex h-full w-full flex-col justify-between bg-gradient-to-br from-[#0D5EA6] via-navy to-navy-dark p-2 text-white md:p-4">
                                    <div class="hidden items-center justify-between md:flex">
                                        <span class="rounded-md bg-white/15 px-2.5 py-0.5 text-[11px] font-bold tracking-wide text-white">
                                            Progressio CAT
                                        </span>
                                        <span class="h-2 w-10 rounded-full bg-yellow"></span>
                                    </div>
                                    <div class="my-auto md:my-0">
                                        <p class="line-clamp-2 font-display text-[10px] font-bold leading-tight text-white md:text-base md:leading-snug">
                                            {{ $package->name }}
                                        </p>
                                        <p class="mt-0.5 hidden text-[11px] text-white/80 tabular-nums md:block">
                                            110 Soal SKD · 100 Menit
                                        </p>
                                    </div>
                                </div>
                            @endif

                            {{-- Overlay Badge Gratis (Desktop) --}}
                            @if ($package->isFree())
                                <div class="absolute top-3 left-3 hidden md:flex">
                                    <span class="inline-flex items-center rounded-md bg-yellow px-2.5 py-0.5 text-[11px] font-bold text-navy shadow-xs">
                                        Gratis
                                    </span>
                                </div>
                            @endif
                        </div>

                        {{-- Konten Detail Paket --}}
                        <div class="flex min-w-0 flex-1 flex-col justify-between md:p-5">
                            <div class="space-y-1 md:space-y-2.5">
                                @if ($package->isFree())
                                    <div class="flex flex-wrap items-center gap-1.5 md:hidden">
                                        <span class="inline-flex items-center rounded bg-yellow px-1.5 py-0.5 text-[10px] font-bold text-navy">
                                            Gratis
                                        </span>
                                    </div>
                                @endif

                                <h2 class="line-clamp-2 font-display text-sm font-bold leading-snug text-heading md:line-clamp-none md:text-lg">
                                    {{ $package->name }}
                                </h2>

                                @if ($package->description)
                                    <p class="hidden line-clamp-3 text-sm leading-relaxed text-slate-body md:block">
                                        {{ $package->description }}
                                    </p>
                                @endif

                                {{-- Ringkasan Harga & Masa Aktif (Mobile) --}}
                                @if ($package->hasDiscount())
                                    <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-0.5 pt-0.5 md:hidden">
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-xs text-slate-muted line-through tabular-nums">
                                                {{ $package->formattedOriginalPrice() }}
                                            </span>
                                            <span class="rounded-md bg-status-error-bg px-2 py-0.5 text-xs font-extrabold text-status-error-fg tabular-nums">
                                                -{{ $package->discountPercentage() }}%
                                            </span>
                                        </div>
                                        <span class="font-display text-sm font-bold text-heading tabular-nums">
                                            {{ $package->formattedPrice() }}
                                        </span>
                                    </div>
                                @else
                                    <div class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5 pt-0.5 md:hidden">
                                        <span class="font-display text-sm font-bold text-heading tabular-nums">
                                            {{ $package->formattedPrice() }}
                                        </span>
                                        @if ($package->access_days !== null)
                                            <span class="text-[11px] text-slate-muted">
                                                · {{ $package->accessLabel() }}
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            {{-- Footer Harga & Tombol (Desktop) --}}
                            <div class="mt-5 hidden space-y-4 border-t border-line pt-4 md:block">
                                @if ($package->hasDiscount())
                                    <div class="space-y-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-2">
                                                <span class="text-xs text-slate-muted line-through tabular-nums">
                                                    {{ $package->formattedOriginalPrice() }}
                                                </span>
                                                <span class="rounded-md bg-status-error-bg px-2.5 py-1 text-sm font-extrabold text-status-error-fg tabular-nums">
                                                    -{{ $package->discountPercentage() }}%
                                                </span>
                                            </div>
                                            <span class="font-display text-xl font-bold text-heading tabular-nums">
                                                {{ $package->formattedPrice() }}
                                            </span>
                                        </div>
                                        @if ($package->access_days !== null)
                                            <p class="text-right text-xs font-medium text-slate-muted">
                                                {{ $package->accessLabel() }}
                                            </p>
                                        @endif
                                    </div>
                                @else
                                    <div class="flex items-baseline justify-between gap-2">
                                        <span class="font-display text-xl font-bold text-heading tabular-nums">
                                            {{ $package->formattedPrice() }}
                                        </span>
                                        @if ($package->access_days !== null)
                                            <span class="text-xs font-medium text-slate-muted">
                                                {{ $package->accessLabel() }}
                                            </span>
                                        @endif
                                    </div>
                                @endif

                                <a
                                    href="{{ route('packages.show', $package) }}"
                                    class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-navy px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                                >
                                    Selengkapnya
                                </a>
                            </div>
                        </div>

                        {{-- Tombol Ikon Kanan (Mobile) --}}
                        <a
                            href="{{ route('packages.show', $package) }}"
                            aria-label="Selengkapnya: {{ $package->name }}"
                            class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-navy text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:text-navy dark:hover:bg-gold-deep md:hidden"
                        >
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m9 6 6 6-6 6"/>
                            </svg>
                        </a>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</x-user.layout>
