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
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($packages as $package)
                    @php($thumbnailUrl = $package->thumbnailUrl())
                    <article class="group flex flex-col overflow-hidden rounded-2xl border border-line bg-card shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md">
                        {{-- Thumbnail Foto Paket --}}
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
                                        <span class="h-2 w-10 rounded-full bg-yellow"></span>
                                    </div>
                                    <div>
                                        <p class="line-clamp-2 font-display text-base font-bold leading-snug text-white">
                                            {{ $package->name }}
                                        </p>
                                        <p class="mt-1 text-[11px] text-white/80 tabular-nums">
                                            110 Soal SKD · 100 Menit
                                        </p>
                                    </div>
                                </div>
                            @endif

                            {{-- Overlay Badge Status & Jenis --}}
                            <div class="absolute top-3 left-3 flex flex-wrap items-center gap-1.5">
                                <span class="inline-flex items-center rounded-md bg-navy/90 px-2.5 py-0.5 text-[11px] font-bold text-white shadow-xs backdrop-blur-xs">
                                    {{ $package->typeLabel() }}
                                </span>
                                @if ($package->isFree())
                                    <span class="inline-flex items-center rounded-md bg-yellow px-2.5 py-0.5 text-[11px] font-bold text-navy shadow-xs">
                                        Gratis
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="flex flex-1 flex-col justify-between p-5">
                            <div class="space-y-2.5">
                                <h2 class="font-display text-lg font-bold text-heading">
                                    {{ $package->name }}
                                </h2>

                                @if ($package->description)
                                    <p class="line-clamp-3 text-sm leading-relaxed text-slate-body">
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
                                    class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-navy px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                                >
                                    Selengkapnya
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</x-user.layout>
