@php
    $displayTz = config('progressio.display_timezone', 'Asia/Jakarta');
@endphp

<x-admin.layout
    title="Detail {{ $akbar->name }}"
    subtitle="Ringkasan jadwal, status, dan daftar pendaftar ber-hak akses (bukan order pending)."
    description="Detail dan daftar pendaftar Try Out Akbar."
    active="akbars"
>
    <x-slot:headerActions>
        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('admin.akbars.edit', $akbar) }}"
                class="inline-flex min-h-10 items-center rounded-lg border border-line px-3.5 py-2 text-sm font-semibold text-heading transition-colors hover:bg-mist"
            >
                Ubah Akbar
            </a>
            <a
                href="{{ route('admin.akbars.index') }}"
                class="inline-flex min-h-10 items-center rounded-lg border border-line px-3.5 py-2 text-sm font-semibold text-heading transition-colors hover:bg-mist"
            >
                Kembali
            </a>
        </div>
    </x-slot:headerActions>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-line bg-card p-4">
            <p class="text-xs font-medium text-slate-muted">Jumlah Pendaftar</p>
            <p class="mt-1 font-display text-2xl font-bold text-heading tabular-nums">{{ $totalRegistrants }}</p>
            <p class="mt-0.5 text-[11px] text-slate-muted">Hanya peserta dengan hak akses aktif</p>
        </div>

        <div class="rounded-2xl border border-line bg-card p-4">
            <p class="text-xs font-medium text-slate-muted">Jadwal Ujian (WIB)</p>
            <p class="mt-1 text-xs font-semibold text-heading tabular-nums">
                {{ $akbar->starts_at->copy()->timezone($displayTz)->translatedFormat('d M Y, H:i') }}
            </p>
            <p class="text-xs text-slate-body tabular-nums">
                s/d {{ $akbar->ends_at->copy()->timezone($displayTz)->translatedFormat('d M Y, H:i') }}
            </p>
        </div>

        <div class="rounded-2xl border border-line bg-card p-4">
            <p class="text-xs font-medium text-slate-muted">Tutup Pendaftaran</p>
            <p class="mt-1 text-xs font-semibold text-heading tabular-nums">
                {{ $akbar->registrationClosesAt()->timezone($displayTz)->translatedFormat('d M Y, H:i') }} WIB
            </p>
            <p class="mt-0.5 text-[11px] text-slate-muted">105 menit sebelum selesai</p>
        </div>

        <div class="rounded-2xl border border-line bg-card p-4">
            <p class="text-xs font-medium text-slate-muted">Harga &amp; Status</p>
            <p class="mt-1 font-display text-lg font-bold text-heading tabular-nums">{{ $akbar->formattedPrice() }}</p>
            <p class="text-xs text-slate-muted">{{ $akbar->scheduleStatusLabel() }}</p>
        </div>
    </div>

    <div class="rounded-2xl border border-line bg-card p-4">
        <form method="GET" action="{{ route('admin.akbars.show', $akbar) }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="flex-1">
                <x-auth.input
                    name="q"
                    label="Cari Pendaftar"
                    placeholder="Nama, email, nomor WA, atau kode voucher"
                    :value="$search"
                />
            </div>
            <div class="flex items-center gap-2">
                <x-auth.button :full-width="false" loading-text="Mencari...">
                    Cari
                </x-auth.button>
                <a
                    href="{{ route('admin.akbars.show', $akbar) }}"
                    class="inline-flex min-h-11 items-center rounded-lg border border-line px-3.5 text-sm font-semibold text-heading hover:bg-mist"
                >
                    Reset
                </a>
            </div>
        </form>
    </div>

    @if ($registrants->isEmpty())
        <div class="rounded-2xl border border-line bg-card px-6 py-12 text-center">
            <p class="font-display text-base font-bold text-heading">Belum ada pendaftar ditemukan</p>
            <p class="mt-1 text-sm text-slate-body">Pendaftar tercatat setelah pembayaran lunas atau gratis melalui kode voucher.</p>
        </div>
    @else
        <div tabindex="0" role="region" aria-label="Daftar pendaftar Try Out Akbar" class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Nama</th>
                        <th scope="col">Email &amp; WA</th>
                        <th scope="col">Tanggal Daftar</th>
                        <th scope="col">Jumlah Bayar</th>
                        <th scope="col">Kode Voucher</th>
                        <th scope="col">Status Mengerjakan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($registrants as $entitlement)
                        @php
                            $participant = $entitlement->user;
                            $order = $entitlement->order;
                            $attempt = $attemptsByUserId->get($entitlement->user_id);
                            $paidAmount = $order !== null ? (int) $order->grand_total : 0;
                        @endphp
                        <tr>
                            <td class="font-semibold text-heading">
                                {{ $participant?->name ?? '-' }}
                            </td>
                            <td class="text-xs">
                                <p class="text-navy-ink">{{ $participant?->email ?? '-' }}</p>
                                <p class="mt-0.5 text-slate-muted tabular-nums">{{ $participant?->phone ?? '-' }}</p>
                            </td>
                            <td class="whitespace-nowrap text-xs text-slate-body tabular-nums">
                                {{ $entitlement->starts_at?->copy()->timezone($displayTz)->translatedFormat('d M Y, H:i') }} WIB
                            </td>
                            <td class="whitespace-nowrap text-xs font-semibold text-navy-ink tabular-nums">
                                {{ $paidAmount === 0 ? 'Rp 0 (Gratis)' : 'Rp '.number_format($paidAmount, 0, ',', '.') }}
                            </td>
                            <td class="whitespace-nowrap text-xs">
                                @if ($order?->promo_code)
                                    <code class="rounded bg-mist px-2 py-0.5 font-bold text-heading">{{ $order->promo_code }}</code>
                                @else
                                    <span class="text-slate-muted">-</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-xs">
                                @if ($attempt === null)
                                    <span class="inline-flex items-center rounded-md border border-line bg-mist px-2 py-0.5 font-semibold text-slate-muted">
                                        Belum Mengerjakan
                                    </span>
                                @elseif ($attempt->isInProgress())
                                    <span class="inline-flex items-center rounded-md border border-gold bg-cream px-2 py-0.5 font-semibold text-heading">
                                        Sedang Mengerjakan
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-md border border-status-success-border bg-status-success-bg px-2 py-0.5 font-semibold text-status-success-fg tabular-nums">
                                        Selesai (Skor {{ $attempt->score_total }})
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($registrants->hasPages())
            <div>
                {{ $registrants->links() }}
            </div>
        @endif
    @endif
</x-admin.layout>
