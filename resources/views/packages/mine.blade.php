<x-user.layout
    title="Paket Try Out Saya"
    description="Daftar paket try out SKD yang sudah kamu miliki."
    active="my-packages"
    max-width="max-w-6xl"
>
    <div class="space-y-6">
        <div class="space-y-1">
            <h1 class="font-display text-2xl font-bold text-heading sm:text-3xl">
                Paket Try Out Saya
            </h1>
            <p class="text-sm text-slate-body">
                Akses paket try out yang sudah kamu beli atau dapatkan secara gratis.
            </p>
        </div>

        @if ($entitlements->isEmpty())
            <x-auth.card title="Belum Ada Paket Dimiliki">
                <p class="text-sm text-slate-body">
                    Kamu belum memiliki paket try out aktif. Jelajahi katalog untuk memilih paket yang sesuai.
                </p>
                <div class="mt-5">
                    <a
                        href="{{ route('packages.index') }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg bg-navy px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                    >
                        Lihat Katalog Paket
                    </a>
                </div>
            </x-auth.card>
        @else
            <div class="grid grid-cols-1 gap-3.5 md:grid-cols-2 md:gap-6 lg:grid-cols-3">
                @foreach ($entitlements as $entitlement)
                    @php($package = $entitlement->package)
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

                            {{-- Overlay Badge Jenis (Desktop) --}}
                            <div class="absolute top-3 left-3 hidden flex-wrap items-center gap-1.5 md:flex">
                                <span class="inline-flex items-center rounded-md bg-navy/90 px-2.5 py-0.5 text-[11px] font-bold text-white shadow-xs backdrop-blur-xs">
                                    {{ $package->typeLabel() }}
                                </span>
                            </div>
                        </div>

                        {{-- Konten Detail Paket --}}
                        <div class="flex min-w-0 flex-1 flex-col justify-between md:p-5">
                            <div class="space-y-1 md:space-y-2.5">
                                <div class="flex flex-wrap items-center gap-1.5 md:hidden">
                                    <span class="inline-flex items-center rounded bg-mist px-1.5 py-0.5 text-[10px] font-bold text-heading">
                                        {{ $package->typeLabel() }}
                                    </span>
                                </div>

                                <h2 class="line-clamp-2 font-display text-sm font-bold leading-snug text-heading md:line-clamp-none md:text-lg">
                                    {{ $package->name }}
                                </h2>

                                @if ($package->description)
                                    <p class="hidden line-clamp-3 text-sm leading-relaxed text-slate-body md:block">
                                        {{ $package->description }}
                                    </p>
                                @endif

                                {{-- Masa Berlaku (Mobile) --}}
                                <p class="truncate pt-0.5 text-[11px] font-medium text-slate-muted md:hidden">
                                    @if ($entitlement->ends_at)
                                        s/d {{ $entitlement->ends_at->copy()->timezone(config('progressio.display_timezone', 'Asia/Jakarta'))->translatedFormat('d M Y, H:i') }} WIB
                                    @else
                                        Akses selamanya
                                    @endif
                                </p>
                            </div>

                            {{-- Footer Masa Berlaku & Tombol (Desktop) --}}
                            <div class="mt-5 hidden space-y-4 border-t border-line pt-4 md:block">
                                <p class="text-xs font-medium text-slate-muted">
                                    @if ($entitlement->ends_at)
                                        Berlaku hingga {{ $entitlement->ends_at->copy()->timezone(config('progressio.display_timezone', 'Asia/Jakarta'))->translatedFormat('d M Y, H:i') }} WIB
                                    @else
                                        Akses selamanya
                                    @endif
                                </p>

                                <a
                                    href="{{ route('packages.show', $package) }}"
                                    class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-navy px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                                >
                                    Buka Paket
                                </a>
                            </div>
                        </div>

                        {{-- Tombol Ikon Kanan (Mobile) --}}
                        <a
                            href="{{ route('packages.show', $package) }}"
                            aria-label="Buka Paket: {{ $package->name }}"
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
