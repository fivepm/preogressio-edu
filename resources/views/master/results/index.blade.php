@php
    $tz = (string) config('progressio.display_timezone', 'Asia/Jakarta');
@endphp

<x-master.layout
    title="Hasil Peserta Try Out"
    subtitle="Tinjau hasil pengerjaan peserta, seluruh jawaban benar/salah/ragu-ragu/kosong, serta detail report lengkap seperti yang dilihat peserta."
    description="Daftar hasil pengerjaan try out peserta pada Portal Master Progressio Edu Solutions."
    active="results"
>
    {{-- Ringkasan Statistik --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-line bg-card p-5 shadow-xs">
            <p class="text-xs font-semibold text-slate-muted">Total Pengerjaan Selesai</p>
            <p class="mt-1 font-display text-2xl font-bold text-heading tabular-nums">
                {{ number_format($stats['total'], 0, ',', '.') }}
            </p>
        </div>

        <div class="rounded-2xl border border-line bg-card p-5 shadow-xs">
            <p class="text-xs font-semibold text-slate-muted">Lulus Ambang Batas</p>
            <p class="mt-1 font-display text-2xl font-bold text-status-success-fg tabular-nums">
                {{ number_format($stats['passed'], 0, ',', '.') }}
                @if ($stats['total'] > 0)
                    <span class="text-xs font-semibold text-slate-muted">
                        ({{ round(($stats['passed'] / $stats['total']) * 100, 1) }}%)
                    </span>
                @endif
            </p>
        </div>

        <div class="rounded-2xl border border-line bg-card p-5 shadow-xs">
            <p class="text-xs font-semibold text-slate-muted">Rata-rata Skor Total</p>
            <p class="mt-1 font-display text-2xl font-bold text-heading tabular-nums">
                {{ number_format($stats['avg_total'], 1, ',', '.') }}
            </p>
        </div>
    </div>

    {{-- Filter Pencarian --}}
    <form
        method="GET"
        action="{{ route('master.results.index') }}"
        class="grid grid-cols-1 gap-3 rounded-2xl border border-line bg-card p-4 sm:grid-cols-2 lg:grid-cols-5"
    >
        <x-auth.input
            name="q"
            label="Cari peserta"
            placeholder="Nama atau email peserta..."
            :value="$filters['q']"
        />

        <x-auth.select name="package_id" label="Paket Try Out">
            <option value="">Semua paket</option>
            @foreach ($packages as $pkg)
                <option value="{{ $pkg->id }}" @selected($filters['package_id'] === $pkg->id)>
                    {{ $pkg->name }}
                </option>
            @endforeach
        </x-auth.select>

        <x-auth.select name="passed" label="Status Kelulusan">
            <option value="">Semua status</option>
            <option value="1" @selected($filters['passed'] === '1')>Lulus</option>
            <option value="0" @selected($filters['passed'] === '0')>Tidak Lulus</option>
        </x-auth.select>

        <x-auth.select name="attempt_scope" label="Cakupan Pengerjaan">
            <option value="all" @selected($filters['attempt_scope'] === 'all')>Semua pengerjaan</option>
            <option value="first" @selected($filters['attempt_scope'] === 'first')>Pengerjaan #1 saja</option>
        </x-auth.select>

        <div class="flex items-end gap-2">
            <x-auth.button :full-width="false" loading-text="Memuat...">
                Terapkan
            </x-auth.button>
            <a
                href="{{ route('master.results.index') }}"
                class="inline-flex min-h-11 items-center rounded-lg border border-line px-3.5 text-sm font-semibold text-heading hover:bg-mist"
            >
                Reset
            </a>
        </div>
    </form>

    {{-- Tabel Hasil Peserta --}}
    @if ($attempts->isEmpty())
        <x-auth.card title="Belum Ada Hasil Pengerjaan">
            <p class="text-sm text-slate-body">
                Belum ada pengerjaan try out selesai yang sesuai dengan filter pencarian saat ini.
            </p>
        </x-auth.card>
    @else
        <div tabindex="0" role="region" aria-label="Daftar hasil try out peserta" class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Peserta</th>
                        <th scope="col">Paket Try Out</th>
                        <th scope="col">Pengerjaan &amp; Selesai</th>
                        <th scope="col">Skor SKD</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-right">Detail</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($attempts as $attempt)
                        @php
                            $pkgName = $attempt->package?->name ?? ($attempt->snapshotPackage()['name'] ?? 'Paket Try Out');
                            $pkgType = $attempt->package?->typeLabel() ?? (($attempt->snapshotPackage()['type'] ?? 'cpns') === 'kedinasan' ? 'Sekolah Kedinasan' : 'CPNS');
                        @endphp
                        <tr>
                            <td class="min-w-44">
                                <p class="font-semibold text-heading">{{ $attempt->user?->name ?? 'Peserta Dihapus' }}</p>
                                <p class="mt-0.5 text-xs text-slate-muted">{{ $attempt->user?->email ?? '-' }}</p>
                            </td>
                            <td class="min-w-48">
                                <p class="font-semibold text-navy-ink">{{ $pkgName }}</p>
                                <p class="mt-0.5 text-[11px] text-slate-muted">{{ $pkgType }}</p>
                            </td>
                            <td class="whitespace-nowrap text-xs tabular-nums">
                                <p class="font-bold text-heading">Pengerjaan #{{ $attempt->number }}</p>
                                <p class="mt-0.5 text-slate-muted">
                                    {{ $attempt->finished_at ? $attempt->finished_at->copy()->timezone($tz)->translatedFormat('d M Y, H:i').' WIB' : '-' }}
                                </p>
                            </td>
                            <td class="whitespace-nowrap tabular-nums">
                                <p class="font-display text-base font-bold text-heading">{{ $attempt->score_total }}</p>
                                <p class="mt-0.5 text-[11px] text-slate-muted">
                                    TWK {{ $attempt->score_twk }} · TIU {{ $attempt->score_tiu }} · TKP {{ $attempt->score_tkp }}
                                </p>
                            </td>
                            <td class="whitespace-nowrap">
                                @if ($attempt->passed)
                                    <span class="inline-flex items-center rounded-md border border-status-success-border bg-status-success-bg px-2.5 py-0.5 text-xs font-bold text-status-success-fg">
                                        LULUS
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-md border border-status-error-border bg-status-error-bg px-2.5 py-0.5 text-xs font-bold text-status-error-fg">
                                        TIDAK LULUS
                                    </span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-right">
                                <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                    <a
                                        href="{{ route('master.results.report', $attempt) }}"
                                        class="inline-flex min-h-9 items-center justify-center rounded-lg bg-navy px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                                    >
                                        Report Detail
                                    </a>
                                    <a
                                        href="{{ route('master.results.review', $attempt) }}"
                                        class="inline-flex min-h-9 items-center justify-center rounded-lg border border-line bg-surface px-3 py-1.5 text-xs font-semibold text-heading transition-colors hover:bg-mist"
                                    >
                                        Jawaban
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($attempts->hasPages())
            <div class="pt-2">
                {{ $attempts->links() }}
            </div>
        @endif
    @endif
</x-master.layout>
