<x-user.layout
    title="Dashboard Peserta"
    description="Portal peserta Progressio Edu Solutions dengan info promo terbaru dan rekomendasi paket try out SKD."
    active="dashboard"
    max-width="max-w-6xl"
>
    <div class="space-y-8">
        @if (session('status'))
            <x-auth.alert type="success">
                {{ session('status') }}
            </x-auth.alert>
        @endif

        {{-- Banner Promo / Info dari Admin --}}
        @if ($banners->isNotEmpty())
            @php($bannerCount = $banners->count())
            <section aria-label="Promo dan informasi terbaru" class="relative">
                <div
                    data-dashboard-banner-carousel
                    data-banner-count="{{ $bannerCount }}"
                    data-banner-interval="5000"
                    class="group relative overflow-hidden rounded-2xl border border-line bg-card shadow-sm sm:rounded-3xl"
                >
                    <div
                        data-banner-track
                        class="flex transition-transform duration-500 ease-out will-change-transform"
                    >
                        @foreach ($banners as $index => $banner)
                            @php($linkUrl = $banner->safeLinkUrl())
                            <div
                                data-banner-slide
                                aria-hidden="{{ $index === 0 ? 'false' : 'true' }}"
                                class="w-full shrink-0"
                            >
                                @if ($linkUrl)
                                    <a
                                        href="{{ $linkUrl }}"
                                        @if ($banner->isExternalLink()) target="_blank" rel="noopener noreferrer" @endif
                                        class="block w-full focus:outline-none focus-visible:ring-2 focus-visible:ring-gold"
                                    >
                                        <img
                                            src="{{ $banner->imageUrl() }}"
                                            alt="{{ $banner->title }}"
                                            class="aspect-[16/6] w-full object-cover sm:aspect-[16/5]"
                                            loading="{{ $index === 0 ? 'eager' : 'lazy' }}"
                                        >
                                    </a>
                                @else
                                    <img
                                        src="{{ $banner->imageUrl() }}"
                                        alt="{{ $banner->title }}"
                                        class="aspect-[16/6] w-full object-cover sm:aspect-[16/5]"
                                        loading="{{ $index === 0 ? 'eager' : 'lazy' }}"
                                    >
                                @endif
                            </div>
                        @endforeach
                    </div>

                    @if ($bannerCount > 1)
                        {{-- Tombol Panah Melayang Kiri --}}
                        <button
                            type="button"
                            data-banner-prev
                            aria-label="Banner sebelumnya"
                            class="absolute top-1/2 left-2.5 z-10 inline-flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full border border-white/60 bg-white/90 text-navy shadow-lg backdrop-blur-xs transition-all hover:scale-105 hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-gold sm:left-4 sm:h-11 sm:w-11 dark:border-white/20 dark:bg-navy/85 dark:text-white dark:hover:bg-navy"
                        >
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m15 18-6-6 6-6"/>
                            </svg>
                        </button>

                        {{-- Tombol Panah Melayang Kanan --}}
                        <button
                            type="button"
                            data-banner-next
                            aria-label="Banner berikutnya"
                            class="absolute top-1/2 right-2.5 z-10 inline-flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full border border-white/60 bg-white/90 text-navy shadow-lg backdrop-blur-xs transition-all hover:scale-105 hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-gold sm:right-4 sm:h-11 sm:w-11 dark:border-white/20 dark:bg-navy/85 dark:text-white dark:hover:bg-navy"
                        >
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m9 18 6-6-6-6"/>
                            </svg>
                        </button>

                        {{-- Indikator Titik Slide --}}
                        <div class="absolute bottom-3 left-1/2 z-10 flex -translate-x-1/2 items-center gap-1.5 rounded-full bg-navy/45 px-2.5 py-1.5 backdrop-blur-xs">
                            @foreach ($banners as $index => $banner)
                                <button
                                    type="button"
                                    data-banner-dot="{{ $index }}"
                                    aria-label="Lihat banner {{ $index + 1 }}: {{ $banner->title }}"
                                    aria-current="{{ $index === 0 ? 'true' : 'false' }}"
                                    class="h-2 rounded-full transition-all {{ $index === 0 ? 'w-6 bg-yellow' : 'w-2 bg-white/70 hover:bg-white' }}"
                                ></button>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>
        @endif

        {{-- Rekomendasi Paket Try Out --}}
        <section aria-labelledby="dashboard-recommendations-heading" class="space-y-5">
            <div class="flex items-center justify-between gap-4">
                <h1 id="dashboard-recommendations-heading" class="font-display text-xl font-bold text-heading sm:text-2xl">
                    Rekomendasi Untukmu!
                </h1>

                <a
                    href="{{ route('packages.index') }}"
                    class="inline-flex items-center gap-1.5 text-sm font-semibold text-navy transition-colors hover:text-navy-dark hover:underline dark:text-yellow dark:hover:text-gold-deep"
                >
                    <span>Lainnya</span>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/>
                    </svg>
                </a>
            </div>

            @if ($recommendedPackages->isEmpty())
                <x-auth.card title="{{ $hasOwnedPackages ? 'Semua Paket Sudah Kamu Miliki' : 'Belum Ada Paket Tersedia' }}">
                    @if ($hasOwnedPackages)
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
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($recommendedPackages as $package)
                        @php($thumbnailUrl = $package->thumbnailUrl())
                        <article class="group flex flex-col overflow-hidden rounded-2xl border border-line bg-card shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md">
                            {{-- Thumbnail Paket --}}
                            <div class="relative aspect-video w-full overflow-hidden border-b border-line bg-navy">
                                @if ($thumbnailUrl)
                                    <img
                                        src="{{ $thumbnailUrl }}"
                                        alt="{{ $package->name }}"
                                        class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]"
                                        loading="lazy"
                                    >
                                @else
                                    <div class="flex h-full w-full flex-col justify-between bg-gradient-to-br from-[#0D5EA6] via-navy to-navy-dark p-4 text-white">
                                        <div class="flex items-center justify-between">
                                            <span class="rounded-md bg-white/15 px-2.5 py-0.5 text-[11px] font-bold tracking-wide text-white">
                                                Progressio CAT
                                            </span>
                                            <span class="h-2 w-9 rounded-full bg-yellow"></span>
                                        </div>
                                        <div>
                                            <p class="line-clamp-2 font-display text-sm font-bold leading-snug text-white">
                                                {{ $package->name }}
                                            </p>
                                            <p class="mt-0.5 text-[11px] text-white/80 tabular-nums">
                                                110 Soal SKD · 100 Menit
                                            </p>
                                        </div>
                                    </div>
                                @endif

                                @if ($package->isFree())
                                    <div class="absolute top-3 left-3">
                                        <span class="inline-flex items-center rounded-md bg-yellow px-2.5 py-0.5 text-[11px] font-bold text-navy shadow-xs">
                                            Gratis
                                        </span>
                                    </div>
                                @endif
                            </div>

                            {{-- Detail & Harga Paket --}}
                            <div class="flex flex-1 flex-col p-4">
                                <div class="space-y-2">
                                    <h2 class="line-clamp-2 font-display text-sm font-bold leading-snug text-heading sm:text-base">
                                        {{ $package->name }}
                                    </h2>

                                    @if ($package->description)
                                        <p class="line-clamp-3 text-xs leading-relaxed text-slate-body">
                                            {{ $package->description }}
                                        </p>
                                    @endif
                                </div>

                                <div class="mt-auto space-y-3 pt-4">
                                    <div class="border-t border-line pt-3">
                                        @if ($package->hasDiscount())
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div class="flex items-center gap-1.5">
                                                    <span class="rounded-md bg-status-success-bg px-2 py-0.5 text-xs font-extrabold text-status-success-fg tabular-nums">
                                                        -{{ $package->discountPercentage() }}%
                                                    </span>
                                                    <span class="text-xs text-slate-muted line-through tabular-nums">
                                                        {{ $package->formattedOriginalPrice() }}
                                                    </span>
                                                </div>
                                                <span class="font-display text-base font-bold text-heading tabular-nums">
                                                    {{ $package->formattedPrice() }}
                                                </span>
                                            </div>
                                        @else
                                            <div class="flex items-baseline justify-between gap-2">
                                                <span class="font-display text-base font-bold text-heading tabular-nums">
                                                    {{ $package->formattedPrice() }}
                                                </span>
                                                @if ($package->access_days !== null)
                                                    <span class="text-[11px] font-medium text-slate-muted">
                                                        {{ $package->accessLabel() }}
                                                    </span>
                                                @endif
                                            </div>
                                        @endif
                                    </div>

                                    <a
                                        href="{{ route('packages.show', $package) }}"
                                        class="inline-flex min-h-10 w-full items-center justify-center rounded-full bg-navy px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                                    >
                                        Selengkapnya
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</x-user.layout>
