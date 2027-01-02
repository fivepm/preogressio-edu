<x-admin.layout
    :title="$offlineClass->name"
    :subtitle="$offlineClass->location.' | '.$offlineClass->schedule"
    active="classes"
>
    <x-slot:headerActions>
        <a
            href="{{ route('admin.classes.edit', $offlineClass) }}"
            class="inline-flex min-h-10 items-center rounded-lg border border-line bg-surface px-3.5 py-2 text-sm font-semibold text-heading hover:bg-mist"
        >
            Ubah Kelas
        </a>
        <a
            href="{{ route('admin.classes.index') }}"
            class="inline-flex min-h-10 items-center rounded-lg border border-line bg-surface px-3.5 py-2 text-sm font-semibold text-heading hover:bg-mist"
        >
            Kembali
        </a>
    </x-slot:headerActions>

    @if ($errors->any())
        <x-auth.alert type="error">{{ $errors->first() }}</x-auth.alert>
    @endif

    <section class="grid grid-cols-1 gap-4 sm:grid-cols-4">
        <div class="rounded-xl border border-line bg-surface p-4">
            <p class="text-xs font-medium text-slate-muted">Kursi Terpakai / Kuota</p>
            <p class="mt-1 text-xl font-bold tabular-nums text-heading">{{ $occupiedSeats }} / {{ $offlineClass->quota }}</p>
            <p class="mt-0.5 text-xs text-slate-muted">Sisa {{ $remainingSeats }} kursi</p>
        </div>
        <div class="rounded-xl border border-line bg-surface p-4">
            <p class="text-xs font-medium text-slate-muted">Harga</p>
            <p class="mt-1 text-xl font-bold tabular-nums text-heading">{{ $offlineClass->formattedPrice() }}</p>
        </div>
        <div class="rounded-xl border border-line bg-surface p-4">
            <p class="text-xs font-medium text-slate-muted">Periode Kelas</p>
            <p class="mt-1 text-sm font-bold tabular-nums text-heading">
                {{ $offlineClass->starts_at->translatedFormat('d M Y') }} - {{ $offlineClass->ends_at->translatedFormat('d M Y') }}
            </p>
        </div>
        <div class="rounded-xl border border-line bg-surface p-4">
            <p class="text-xs font-medium text-slate-muted">Bonus Termasuk</p>
            <p class="mt-1 text-sm font-bold tabular-nums text-heading">
                {{ $offlineClass->packages->count() }} paket, {{ $offlineClass->videos->count() }} video
            </p>
        </div>
    </section>

    {{-- Form Tambah Peserta Manual --}}
    <section class="rounded-2xl border border-line bg-surface p-5">
        <h2 class="font-display text-base font-bold text-heading">Tambah Peserta Manual</h2>
        <p class="mt-0.5 text-xs text-slate-muted">
            Peserta otomatis memperoleh akses ke semua paket try out & video kelas sampai tanggal selesai kelas (atau tanggal khusus).
        </p>

        <form method="POST" action="{{ route('admin.classes.participants.store', $offlineClass) }}" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-4">
            @csrf
            <div>
                <label for="manual-email" class="block text-xs font-semibold text-slate-muted">Email Peserta</label>
                <input id="manual-email" type="email" name="email" value="{{ old('email') }}" required placeholder="peserta@email.com" class="mt-1 w-full rounded-lg border border-line bg-surface px-3 py-2 text-sm text-navy-ink">
            </div>
            <div>
                <label for="manual-ends" class="block text-xs font-semibold text-slate-muted">Akses Sampai (opsional)</label>
                <input id="manual-ends" type="date" name="ends_at" value="{{ old('ends_at') }}" class="mt-1 w-full rounded-lg border border-line bg-surface px-3 py-2 text-sm text-navy-ink">
            </div>
            <div>
                <label for="manual-note" class="block text-xs font-semibold text-slate-muted">Catatan (opsional)</label>
                <input id="manual-note" type="text" name="note" value="{{ old('note') }}" placeholder="Mis. bayar tunai di lokasi" class="mt-1 w-full rounded-lg border border-line bg-surface px-3 py-2 text-sm text-navy-ink">
            </div>
            <div class="flex items-end">
                <button type="submit" class="inline-flex min-h-10 w-full items-center justify-center rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white hover:bg-navy-dark dark:bg-yellow dark:text-navy">
                    Tambah Peserta
                </button>
            </div>
        </form>
    </section>

    {{-- Daftar Peserta --}}
    <section class="overflow-hidden rounded-2xl border border-line bg-surface">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4">
            <h2 class="font-display text-base font-bold text-heading">Daftar Peserta ({{ $enrollments->total() }})</h2>
            <form method="GET" action="{{ route('admin.classes.show', $offlineClass) }}" class="flex items-center gap-2">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama / email / WA..." class="rounded-lg border border-line bg-surface px-3 py-1.5 text-sm text-navy-ink">
                <button type="submit" class="inline-flex min-h-9 items-center rounded-lg border border-line px-3 py-1.5 text-xs font-semibold text-heading hover:bg-mist">Cari</button>
            </form>
        </div>

        @if ($enrollments->isEmpty())
            <div class="px-6 py-10 text-center text-sm text-slate-muted">Belum ada peserta terdaftar.</div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-line text-left text-sm">
                    <thead class="bg-mist text-xs font-semibold text-slate-muted">
                        <tr>
                            <th class="px-4 py-3">Peserta</th>
                            <th class="px-4 py-3">Sumber / Bayar</th>
                            <th class="px-4 py-3">Voucher</th>
                            <th class="px-4 py-3">Masa Akses</th>
                            <th class="px-4 py-3 text-right">Perpanjang Akses</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($enrollments as $enr)
                            <tr>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-heading">{{ $enr->user?->name ?? '-' }}</p>
                                    <p class="text-xs text-slate-muted">{{ $enr->user?->email }} &middot; {{ $enr->user?->phone ?: '-' }}</p>
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    <p class="font-semibold text-heading">{{ strtoupper($enr->source) }}</p>
                                    @if ($enr->order)
                                        <p class="text-slate-muted tabular-nums">
                                            {{ $enr->order->statusLabel() }} &middot; Rp {{ number_format((int) $enr->order->grand_total, 0, ',', '.') }}
                                        </p>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs font-mono text-heading">
                                    {{ $enr->order?->promo_code ?: '-' }}
                                </td>
                                <td class="px-4 py-3 text-xs tabular-nums">
                                    <p class="font-semibold {{ $enr->isActive() ? 'text-status-success-fg' : 'text-status-error-fg' }}">
                                        {{ $enr->isActive() ? 'Aktif' : 'Berakhir' }}
                                    </p>
                                    <p class="text-slate-muted">s/d {{ $enr->ends_at->translatedFormat('d M Y H:i') }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <form method="POST" action="{{ route('admin.classes.enrollments.extend', [$offlineClass, $enr]) }}" class="flex flex-wrap items-center justify-end gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <input
                                            type="date"
                                            name="ends_at"
                                            required
                                            min="{{ $enr->ends_at->copy()->addDay()->format('Y-m-d') }}"
                                            class="rounded-lg border border-line bg-surface px-2.5 py-1 text-xs text-navy-ink"
                                        >
                                        <button type="submit" class="inline-flex min-h-8 items-center rounded-lg border border-line px-2.5 py-1 text-xs font-semibold text-heading hover:bg-mist">
                                            Perpanjang
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-line px-4 py-3">
                {{ $enrollments->links() }}
            </div>
        @endif
    </section>
</x-admin.layout>
