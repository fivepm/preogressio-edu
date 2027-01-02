@php
    $activeKey = match ($filters['type'] ?? '') {
        'cpns' => 'packages-cpns',
        'kedinasan' => 'packages-kedinasan',
        default => 'packages',
    };
@endphp

<x-master.layout
    title="Pembahasan Paket Try Out"
    subtitle="Pilih paket try out yang sudah terbit untuk meninjau soal, kunci jawaban, poin TKP, pembahasan, dan KEY MASTER."
    description="Pilih paket try out terbit untuk membuka pembahasan lengkap beserta kunci jawaban dan KEY MASTER."
    :active="$activeKey"
>
    <div class="space-y-6">
        {{-- Filter Pencarian --}}
        <form
            method="GET"
            action="{{ route('master.packages.index') }}"
            class="grid grid-cols-1 gap-3 rounded-2xl border border-line bg-card p-4 sm:grid-cols-3"
        >
            <x-auth.input
                name="q"
                label="Cari nama paket"
                placeholder="Contoh: Try Out SKD 1"
                :value="$filters['q']"
            />

            <x-auth.select name="type" label="Jenis seleksi">
                <option value="">Semua jenis</option>
                <option value="cpns" @selected($filters['type'] === 'cpns')>CPNS</option>
                <option value="kedinasan" @selected($filters['type'] === 'kedinasan')>Sekolah Kedinasan</option>
            </x-auth.select>

            <div class="flex items-end gap-2">
                <x-auth.button :full-width="false" loading-text="Mencari...">
                    Terapkan
                </x-auth.button>
                <a
                    href="{{ route('master.packages.index') }}"
                    class="inline-flex min-h-11 items-center rounded-lg border border-line px-3.5 text-sm font-semibold text-heading hover:bg-mist"
                >
                    Reset
                </a>
            </div>
        </form>

        @if ($packages->isEmpty())
            <x-auth.card title="Belum Ada Paket Try Out Terbit">
                <p class="text-sm text-slate-body">
                    Tidak ada paket try out berstatus Terbit yang sesuai dengan pencarian saat ini.
                </p>
            </x-auth.card>
        @else
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($packages as $package)
                    @php
                        $thumbnailUrl = $package->thumbnailUrl();
                        $summary = $summaries[$package->id] ?? null;
                    @endphp
                    <article class="group flex flex-col overflow-hidden rounded-2xl border border-line bg-card shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md">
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
                                            {{ $package->typeLabel() }}
                                        </span>
                                        <span class="h-2 w-10 rounded-full bg-yellow"></span>
                                    </div>
                                    <div>
                                        <p class="line-clamp-2 font-display text-base font-bold leading-snug text-white">
                                            {{ $package->name }}
                                        </p>
                                        <p class="mt-0.5 text-[11px] text-white/80 tabular-nums">
                                            {{ $summary['counts']['total'] ?? $package->questions_count }} Soal SKD
                                        </p>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div class="flex flex-1 flex-col p-5">
                            <div class="space-y-2">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="rounded-md border border-line bg-mist px-2 py-0.5 text-[11px] font-bold text-heading">
                                        {{ $package->typeLabel() }}
                                    </span>
                                    <span class="rounded-md border border-line bg-mist px-2 py-0.5 text-[11px] font-semibold text-slate-muted tabular-nums">
                                        {{ $summary['counts']['total'] ?? $package->questions_count }} soal
                                    </span>
                                </div>

                                <h2 class="line-clamp-2 font-display text-base font-bold leading-snug text-heading">
                                    {{ $package->name }}
                                </h2>

                                @if ($package->description)
                                    <p class="line-clamp-2 text-xs leading-relaxed text-slate-body">
                                        {{ $package->description }}
                                    </p>
                                @endif

                                @if ($summary)
                                    <p class="text-[11px] font-medium text-slate-muted tabular-nums">
                                        TWK {{ $summary['counts']['twk'] }} · TIU {{ $summary['counts']['tiu'] }} · TKP {{ $summary['counts']['tkp'] }}
                                    </p>
                                @endif
                            </div>

                            <div class="mt-auto flex flex-col gap-2 pt-4">
                                <a
                                    href="{{ route('master.packages.review', $package) }}"
                                    class="inline-flex min-h-10 w-full items-center justify-center rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                                >
                                    Buka Pembahasan
                                </a>
                                <a
                                    href="{{ route('master.results.index', ['package_id' => $package->id]) }}"
                                    class="inline-flex min-h-9 w-full items-center justify-center rounded-lg border border-line px-4 py-1.5 text-xs font-semibold text-heading transition-colors hover:bg-mist"
                                >
                                    Lihat Hasil Peserta
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</x-master.layout>
