<x-admin.layout
    title="Paket Try Out"
    subtitle="Kelola paket, ambang batas, susunan 110 soal, dan status terbit."
    description="Panel admin untuk membuat, menyusun soal, dan menerbitkan paket try out SKD."
    active="packages"
>
    <x-slot:headerActions>
        <a
            href="{{ route('admin.packages.create') }}"
            class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:text-navy dark:hover:bg-gold-deep"
        >
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/>
            </svg>
            <span>Tambah Paket Try Out</span>
        </a>
    </x-slot:headerActions>

    @if (! empty($incompletePublishedPackages))
        <x-auth.alert type="warning">
            <p class="font-semibold">Perhatian: terdapat paket berstatus Terbit yang komposisi soalnya belum lengkap 30/35/45.</p>
            <p class="mt-1 text-xs">
                Paket di bawah ini tidak diubah otomatis ke draft agar hak akses peserta yang sudah ada tetap aman. Silakan tinjau dan lengkapi soalnya secara manual:
            </p>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-xs">
                @foreach ($incompletePublishedPackages as $item)
                    <li>
                        <strong>{{ $item['package']->name }}</strong>
                        (TWK {{ $item['summary']['counts']['twk'] }}/30,
                        TIU {{ $item['summary']['counts']['tiu'] }}/35,
                        TKP {{ $item['summary']['counts']['tkp'] }}/45)
                    </li>
                @endforeach
            </ul>
        </x-auth.alert>
    @endif

    @if ($packages->isEmpty())
        <div class="rounded-2xl border border-line bg-card px-6 py-12 text-center">
            <p class="font-display text-base font-bold text-heading">Belum ada paket try out</p>
            <p class="mt-1 text-sm text-slate-body">Mulai dengan membuat paket try out baru lalu susun 110 soal SKD di dalamnya.</p>
            <div class="mt-5">
                <a
                    href="{{ route('admin.packages.create') }}"
                    class="inline-flex min-h-10 items-center justify-center rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:text-navy dark:hover:bg-gold-deep"
                >
                    Tambah Paket Try Out
                </a>
            </div>
        </div>
    @else
        <div tabindex="0" role="region" aria-label="Daftar paket try out" class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Paket</th>
                        <th scope="col">Jenis &amp; Ambang</th>
                        <th scope="col">Harga &amp; Akses</th>
                        <th scope="col">Komposisi Soal</th>
                        <th scope="col">Order / Akses</th>
                        <th scope="col">Status</th>
                        <th scope="col">Penjualan</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($packages as $package)
                        @php($pkgSummary = $summaries[$package->id] ?? null)
                        <tr>
                            <td class="min-w-60">
                                <div class="flex items-start gap-3">
                                    @if ($package->thumbnailUrl())
                                        <img
                                            src="{{ $package->thumbnailUrl() }}"
                                            alt="{{ $package->name }}"
                                            class="mt-0.5 aspect-video w-16 shrink-0 rounded-md border border-line object-cover"
                                            loading="lazy"
                                        >
                                    @else
                                        <div class="mt-0.5 flex aspect-video w-16 shrink-0 items-center justify-center rounded-md border border-line bg-mist text-[10px] font-semibold text-slate-muted">
                                            No Img
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <p class="font-semibold text-heading">{{ $package->name }}</p>
                                        @if ($package->description)
                                            <p class="mt-0.5 line-clamp-2 max-w-xs text-xs text-slate-muted">
                                                {{ $package->description }}
                                            </p>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="whitespace-nowrap">
                                <span class="inline-flex items-center rounded-md border border-line bg-mist px-2 py-0.5 text-xs font-semibold text-navy-ink">
                                    {{ $package->typeLabel() }}
                                </span>
                                <p class="mt-1 text-xs text-slate-muted tabular-nums">
                                    {{ $package->passing_twk }}/{{ $package->passing_tiu }}/{{ $package->passing_tkp }}
                                </p>
                            </td>
                            <td class="whitespace-nowrap">
                                <p class="font-semibold text-navy-ink tabular-nums">{{ $package->formattedPrice() }}</p>
                                @if ($package->hasDiscount())
                                    <p class="mt-0.5 text-[11px] text-slate-muted tabular-nums">
                                        <span class="line-through">{{ $package->formattedOriginalPrice() }}</span>
                                        <span class="ml-1 rounded bg-status-error-bg px-1 py-0.5 font-bold text-status-error-fg">-{{ $package->discountPercentage() }}%</span>
                                    </p>
                                @endif
                                <p class="mt-0.5 text-xs text-slate-muted">{{ $package->accessLabel() }}</p>
                            </td>
                            <td class="whitespace-nowrap">
                                @if ($pkgSummary)
                                    <p class="text-xs font-semibold tabular-nums {{ $pkgSummary['can_publish'] ? 'text-status-success-fg' : 'text-navy-ink' }}">
                                        {{ $pkgSummary['counts']['total'] }}/110 soal
                                    </p>
                                    <p class="mt-0.5 text-[11px] text-slate-muted tabular-nums">
                                        TWK {{ $pkgSummary['counts']['twk'] }}/30 · TIU {{ $pkgSummary['counts']['tiu'] }}/35 · TKP {{ $pkgSummary['counts']['tkp'] }}/45
                                    </p>
                                @else
                                    <span class="text-xs text-slate-muted">-</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-xs text-slate-body tabular-nums">
                                {{ $package->paid_orders_count }} order / {{ $package->entitlements_count }} akses
                            </td>
                            <td class="whitespace-nowrap">
                                @if ($package->isPublished())
                                    <span class="inline-flex items-center rounded-md border border-status-success-border bg-status-success-bg px-2.5 py-0.5 text-xs font-semibold text-status-success-fg">
                                        Terbit
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-md border border-line bg-mist px-2.5 py-0.5 text-xs font-semibold text-slate-muted">
                                        Draft
                                    </span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                @if ($package->isOpenForSale())
                                    <span class="inline-flex items-center rounded-md border border-status-success-border bg-status-success-bg px-2.5 py-0.5 text-xs font-semibold text-status-success-fg">
                                        Dijual
                                    </span>
                                @elseif ($package->isClosedForSale())
                                    <span class="inline-flex items-center rounded-md border border-status-warning-border bg-status-warning-bg px-2.5 py-0.5 text-xs font-semibold text-status-warning-fg">
                                        Ditutup
                                    </span>
                                    <p class="mt-1 text-[11px] text-slate-muted">Hanya pembeli lama</p>
                                @else
                                    <span class="inline-flex items-center rounded-md border border-line bg-mist px-2.5 py-0.5 text-xs font-semibold text-slate-muted">
                                        Ditutup
                                    </span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a
                                        href="{{ route('admin.packages.questions.edit', $package) }}"
                                        class="inline-flex min-h-9 items-center justify-center rounded-lg bg-navy px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:text-navy dark:hover:bg-gold-deep"
                                    >
                                        Susun Soal
                                    </a>

                                    @if ($package->isPublished())
                                        <form method="POST" action="{{ route('admin.packages.toggle-sale', $package) }}" data-loading-form>
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                data-submit-button
                                                data-loading-text="Memproses..."
                                                class="inline-flex min-h-9 items-center justify-center rounded-lg border px-3 py-1.5 text-xs font-semibold transition-colors {{ $package->isOpenForSale() ? 'border-status-warning-border bg-status-warning-bg text-status-warning-fg hover:opacity-90' : 'border-status-success-border bg-status-success-bg text-status-success-fg hover:opacity-90' }}"
                                            >
                                                <span data-button-label>{{ $package->isOpenForSale() ? 'Tutup Paket' : 'Buka Kembali' }}</span>
                                            </button>
                                        </form>
                                    @endif

                                    <a
                                        href="{{ route('admin.packages.edit', $package) }}"
                                        class="inline-flex min-h-9 items-center justify-center rounded-lg border border-line px-3 py-1.5 text-xs font-semibold text-heading transition-colors hover:bg-mist"
                                    >
                                        Ubah
                                    </a>

                                    @if ($package->orders_count === 0 && $package->entitlements_count === 0)
                                        <form method="POST" action="{{ route('admin.packages.destroy', $package) }}" data-loading-form>
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                data-submit-button
                                                data-loading-text="Menghapus..."
                                                class="inline-flex min-h-9 items-center justify-center rounded-lg border border-status-error-border bg-status-error-bg px-3 py-1.5 text-xs font-semibold text-status-error-fg transition-opacity hover:opacity-90"
                                            >
                                                <span data-button-label>Hapus</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-admin.layout>
