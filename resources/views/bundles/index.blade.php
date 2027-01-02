<x-user.layout
    title="Paket Belajar"
    description="Bundling beberapa paket try out SKD dengan harga lebih hemat dan masa aktif bersama."
    active="bundles"
    max-width="max-w-6xl"
>
    <div class="space-y-6">
        <div class="space-y-1">
            <h1 class="font-display text-2xl font-bold text-heading sm:text-3xl">
                Paket Belajar (Bundling)
            </h1>
            <p class="text-sm text-slate-body">
                Dapatkan beberapa paket try out sekaligus dengan harga lebih hemat dan pantau progres tiap try out.
            </p>
        </div>

        @if ($bundles->isEmpty())
            <x-auth.card title="Belum Ada Paket Belajar Tersedia">
                <p class="text-sm text-slate-body">
                    Paket belajar bundling sedang disiapkan. Sementara itu, kamu tetap bisa memilih paket try out satuan di Katalog Paket.
                </p>
                <div class="mt-4">
                    <a
                        href="{{ route('packages.index') }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg bg-navy px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                    >
                        Lihat Katalog Paket
                    </a>
                </div>
            </x-auth.card>
        @else
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($bundles as $bundle)
                    @php
                        $ownedCount = $bundle->packages->whereIn('id', $activePackageIds)->count();
                        $totalCount = $bundle->packages->count();
                    @endphp
                    <article class="flex flex-col justify-between overflow-hidden rounded-2xl border border-line bg-card shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md">
                        <div class="space-y-3 p-5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="inline-flex items-center rounded-md border border-line bg-mist px-2.5 py-0.5 text-xs font-semibold text-heading tabular-nums">
                                    {{ $totalCount }} Paket Try Out
                                </span>
                                @if ($ownedCount === $totalCount && $totalCount > 0)
                                    <span class="inline-flex items-center rounded-md border border-status-success-border bg-status-success-bg px-2.5 py-0.5 text-xs font-semibold text-status-success-fg">
                                        Semua Dimiliki
                                    </span>
                                @elseif ($ownedCount > 0)
                                    <span class="inline-flex items-center rounded-md border border-gold bg-cream px-2.5 py-0.5 text-xs font-semibold text-heading tabular-nums">
                                        {{ $ownedCount }}/{{ $totalCount }} sudah dimiliki
                                    </span>
                                @endif
                            </div>

                            <h2 class="font-display text-lg font-bold text-heading">
                                {{ $bundle->name }}
                            </h2>

                            @if ($bundle->description)
                                <p class="line-clamp-3 text-sm leading-relaxed text-slate-body">
                                    {{ $bundle->description }}
                                </p>
                            @endif

                            <ul class="space-y-1.5 border-t border-line pt-3 text-xs text-slate-body">
                                @foreach ($bundle->packages->take(4) as $pkg)
                                    <li class="flex items-center gap-2">
                                        <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-gold"></span>
                                        <span class="truncate">{{ $pkg->name }}</span>
                                    </li>
                                @endforeach
                                @if ($totalCount > 4)
                                    <li class="text-slate-muted">+{{ $totalCount - 4 }} paket lainnya</li>
                                @endif
                            </ul>
                        </div>

                        <div class="border-t border-line bg-mist/60 p-5">
                            <div class="mb-3 flex items-baseline justify-between gap-2">
                                <div>
                                    @if ($bundle->hasDiscount())
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-xs text-slate-muted line-through tabular-nums">{{ $bundle->formattedOriginalPrice() }}</span>
                                            <span class="rounded bg-status-error-bg px-1.5 py-0.5 text-[11px] font-bold text-status-error-fg tabular-nums">-{{ $bundle->discountPercentage() }}%</span>
                                        </div>
                                    @endif
                                    <p class="font-display text-xl font-bold text-heading tabular-nums">
                                        {{ $bundle->formattedPrice() }}
                                    </p>
                                </div>
                                <span class="text-xs font-medium text-slate-muted">
                                    {{ $bundle->accessLabel() }}
                                </span>
                            </div>

                            <a
                                href="{{ route('bundles.show', $bundle) }}"
                                class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-navy px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                            >
                                {{ $ownedCount === $totalCount && $totalCount > 0 ? 'Buka Progres Bundling' : 'Selengkapnya' }}
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</x-user.layout>
