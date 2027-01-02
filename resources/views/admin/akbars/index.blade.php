@php
    $displayTz = config('progressio.display_timezone', 'Asia/Jakarta');
@endphp

<x-admin.layout
    title="Try Out Akbar"
    subtitle="Kelola jadwal, paket soal eksklusif, harga pendaftaran, dan daftar pendaftar Try Out Akbar."
    description="Panel admin untuk mengelola Try Out Akbar."
    active="akbars"
>
    <x-slot:headerActions>
        <a
            href="{{ route('admin.akbars.create') }}"
            class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
        >
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/>
            </svg>
            <span>Tambah Try Out Akbar</span>
        </a>
    </x-slot:headerActions>

    @if ($akbars->isEmpty())
        <div class="rounded-2xl border border-line bg-card px-6 py-12 text-center">
            <p class="font-display text-base font-bold text-heading">Belum ada Try Out Akbar</p>
            <p class="mt-1 text-sm text-slate-body">Buat jadwal Try Out Akbar baru dengan paket soal khusus yang tidak dipakai paket lain.</p>
            <div class="mt-4">
                <a
                    href="{{ route('admin.akbars.create') }}"
                    class="inline-flex min-h-10 items-center justify-center rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                >
                    Tambah Try Out Akbar
                </a>
            </div>
        </div>
    @else
        <div tabindex="0" role="region" aria-label="Daftar Try Out Akbar" class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Nama &amp; Paket Soal</th>
                        <th scope="col">Jadwal (WIB)</th>
                        <th scope="col">Harga</th>
                        <th scope="col">Status</th>
                        <th scope="col">Pendaftar</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($akbars as $akbar)
                        <tr>
                            <td class="min-w-48">
                                <p class="font-semibold text-heading">{{ $akbar->name }}</p>
                                <p class="mt-0.5 text-xs text-slate-muted">
                                    Soal: {{ $akbar->package?->name ?? '-' }}
                                </p>
                            </td>
                            <td class="whitespace-nowrap text-xs text-slate-body tabular-nums">
                                <p>Buka: {{ $akbar->starts_at->copy()->timezone($displayTz)->translatedFormat('d M Y, H:i') }}</p>
                                <p class="mt-0.5">Selesai: {{ $akbar->ends_at->copy()->timezone($displayTz)->translatedFormat('d M Y, H:i') }}</p>
                                <p class="mt-0.5 text-[11px] text-slate-muted">Tutup daftar: {{ $akbar->registrationClosesAt()->timezone($displayTz)->translatedFormat('d M Y, H:i') }}</p>
                            </td>
                            <td class="whitespace-nowrap text-xs tabular-nums">
                                @if ($akbar->hasDiscount())
                                    <span class="text-slate-muted line-through">{{ $akbar->formattedOriginalPrice() }}</span>
                                    <p class="font-bold text-heading">{{ $akbar->formattedPrice() }} (-{{ $akbar->discountPercentage() }}%)</p>
                                @else
                                    <p class="font-bold text-heading">{{ $akbar->formattedPrice() }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                @if ($akbar->isPublished())
                                    <span class="inline-flex items-center rounded-md border border-status-success-border bg-status-success-bg px-2.5 py-0.5 text-xs font-semibold text-status-success-fg">
                                        {{ $akbar->scheduleStatusLabel() }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-md border border-line bg-mist px-2.5 py-0.5 text-xs font-semibold text-slate-muted">
                                        Draft
                                    </span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-sm font-bold text-heading tabular-nums">
                                {{ $akbar->registrants_count }}
                            </td>
                            <td class="whitespace-nowrap text-right">
                                <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                    <a
                                        href="{{ route('admin.akbars.show', $akbar) }}"
                                        class="inline-flex min-h-9 items-center rounded-lg bg-navy px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                                    >
                                        Detail &amp; Pendaftar
                                    </a>
                                    <a
                                        href="{{ route('admin.akbars.edit', $akbar) }}"
                                        class="inline-flex min-h-9 items-center rounded-lg border border-line px-3 py-1.5 text-xs font-semibold text-heading transition-colors hover:bg-mist"
                                    >
                                        Ubah
                                    </a>
                                    @if ($akbar->registrants_count === 0)
                                        <form
                                            method="POST"
                                            action="{{ route('admin.akbars.destroy', $akbar) }}"
                                            onsubmit="return window.confirm('Hapus Try Out Akbar ini?');"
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
