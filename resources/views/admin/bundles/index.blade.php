<x-admin.layout
    title="Paket Belajar"
    subtitle="Kelola bundling beberapa paket try out dengan harga khusus dan masa aktif bersama."
    description="Panel admin untuk mengelola Paket Belajar (Bundling)."
    active="bundles"
>
    <x-slot:headerActions>
        <a
            href="{{ route('admin.bundles.create') }}"
            class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
        >
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/>
            </svg>
            <span>Tambah Paket Belajar</span>
        </a>
    </x-slot:headerActions>

    @if ($bundles->isEmpty())
        <div class="rounded-2xl border border-line bg-card px-6 py-12 text-center">
            <p class="font-display text-base font-bold text-heading">Belum ada Paket Belajar</p>
            <p class="mt-1 text-sm text-slate-body">Buat bundling baru dengan menggabungkan beberapa paket try out reguler.</p>
            <div class="mt-4">
                <a
                    href="{{ route('admin.bundles.create') }}"
                    class="inline-flex min-h-10 items-center justify-center rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                >
                    Tambah Paket Belajar
                </a>
            </div>
        </div>
    @else
        <div tabindex="0" role="region" aria-label="Daftar paket belajar" class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Nama Bundling</th>
                        <th scope="col">Isi Paket</th>
                        <th scope="col">Harga</th>
                        <th scope="col">Masa Aktif</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($bundles as $bundle)
                        <tr>
                            <td class="min-w-48">
                                <p class="font-semibold text-heading">{{ $bundle->name }}</p>
                                <p class="mt-0.5 font-mono text-[11px] text-slate-muted">{{ $bundle->slug }}</p>
                            </td>
                            <td class="whitespace-nowrap text-xs font-semibold text-navy-ink tabular-nums">
                                {{ $bundle->packages_count }} Paket Try Out
                            </td>
                            <td class="whitespace-nowrap text-xs tabular-nums">
                                @if ($bundle->hasDiscount())
                                    <span class="text-slate-muted line-through">{{ $bundle->formattedOriginalPrice() }}</span>
                                    <p class="font-bold text-heading">{{ $bundle->formattedPrice() }} (-{{ $bundle->discountPercentage() }}%)</p>
                                @else
                                    <p class="font-bold text-heading">{{ $bundle->formattedPrice() }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-xs text-slate-body">
                                {{ $bundle->accessLabel() }}
                            </td>
                            <td class="whitespace-nowrap">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if ($bundle->isPublished())
                                        <span class="inline-flex items-center rounded-md border border-status-success-border bg-status-success-bg px-2 py-0.5 text-xs font-semibold text-status-success-fg">
                                            Terbit
                                        </span>
                                        @if (! $bundle->isOpenForSale())
                                            <span class="inline-flex items-center rounded-md border border-line bg-mist px-2 py-0.5 text-xs font-semibold text-slate-muted">
                                                Penjualan Ditutup
                                            </span>
                                        @endif
                                    @else
                                        <span class="inline-flex items-center rounded-md border border-line bg-mist px-2 py-0.5 text-xs font-semibold text-slate-muted">
                                            Draft
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="whitespace-nowrap text-right">
                                <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                    <a
                                        href="{{ route('admin.bundles.edit', $bundle) }}"
                                        class="inline-flex min-h-9 items-center rounded-lg border border-line px-3 py-1.5 text-xs font-semibold text-heading transition-colors hover:bg-mist"
                                    >
                                        Ubah
                                    </a>

                                    @if ($bundle->isPublished())
                                        <form method="POST" action="{{ route('admin.bundles.toggle-sale', $bundle) }}" data-loading-form>
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                class="inline-flex min-h-9 items-center rounded-lg border border-line px-3 py-1.5 text-xs font-semibold text-heading transition-colors hover:bg-mist"
                                            >
                                                {{ $bundle->isOpenForSale() ? 'Tutup Penjualan' : 'Buka Penjualan' }}
                                            </button>
                                        </form>
                                    @endif

                                    @if ($bundle->orders_count === 0)
                                        <form
                                            method="POST"
                                            action="{{ route('admin.bundles.destroy', $bundle) }}"
                                            onsubmit="return window.confirm('Hapus paket belajar ini?');"
                                            data-loading-form
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="inline-flex min-h-9 items-center rounded-lg border border-status-error-border bg-status-error-bg px-3 py-1.5 text-xs font-semibold text-status-error-fg transition-opacity hover:opacity-90"
                                            >
                                                Hapus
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
