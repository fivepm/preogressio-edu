<x-user.layout
    title="{{ $package->name }}"
    description="Detail paket try out SKD, petunjuk persiapan, dan perolehan nilai."
    active="packages"
    max-width="max-w-6xl"
>
    @php
        $hasAccessOrHistory = $activeEntitlement !== null || $activeAttempt !== null || $finishedAttempts->isNotEmpty();
        $hasFinished = $finishedAttempts->isNotEmpty() && $firstFinishedAttempt !== null;
        $hasSeparateLatest = $hasFinished && $latestFinishedAttempt !== null && $latestFinishedAttempt->id !== $firstFinishedAttempt->id;
        $middleHistory = $hasFinished
            ? $finishedAttempts->reject(fn ($item) => $item->id === $firstFinishedAttempt->id || $item->id === $latestFinishedAttempt?->id)
            : collect();
    @endphp

    <div class="space-y-6">
        @if (session('status'))
            <x-auth.alert type="success">
                {{ session('status') }}
            </x-auth.alert>
        @endif

        @if (session('error'))
            <x-auth.alert type="error">
                {{ session('error') }}
            </x-auth.alert>
        @endif

        @if ($errors->any())
            <x-auth.alert type="error">
                {{ $errors->first() }}
            </x-auth.alert>
        @endif

        {{-- Hero Header Paket --}}
        <section class="rounded-2xl border border-line bg-card p-5 shadow-xs sm:p-7">
            <a
                href="{{ route('packages.index') }}"
                class="inline-flex items-center gap-1.5 text-sm font-semibold text-heading transition-colors hover:opacity-80"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/>
                </svg>
                Kembali
            </a>

            <div class="mt-4 grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-center">
                <div class="space-y-4 lg:col-span-8">
                    <div>
                        <h1 class="font-display text-2xl font-bold text-heading sm:text-3xl">
                            {{ $package->name }}
                        </h1>
                        @if ($package->description)
                            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-slate-body">
                                {{ $package->description }}
                            </p>
                        @endif
                    </div>

                    {{-- Pill Masa Akses & Durasi --}}
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="inline-flex items-center gap-2 rounded-lg border border-line bg-ice px-3 py-1.5 text-xs font-semibold text-heading tabular-nums">
                            <svg class="h-4 w-4 shrink-0 text-navy dark:text-yellow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <rect x="3" y="4" width="18" height="18" rx="2"/>
                                <path stroke-linecap="round" d="M16 2v4M8 2v4M3 10h18"/>
                            </svg>
                            @if ($activeEntitlement !== null)
                                {{ $activeEntitlement->starts_at->copy()->timezone(config('progressio.display_timezone', 'Asia/Jakarta'))->translatedFormat('d M Y, H:i') }} WIB -
                                {{ $activeEntitlement->ends_at ? $activeEntitlement->ends_at->copy()->timezone(config('progressio.display_timezone', 'Asia/Jakarta'))->translatedFormat('d M Y, H:i').' WIB' : 'Akses selamanya' }}
                            @else
                                {{ $package->accessLabel() }}
                            @endif
                        </span>

                        <span class="inline-flex items-center gap-2 rounded-lg border border-line bg-ice px-3 py-1.5 text-xs font-semibold text-heading tabular-nums">
                            <svg class="h-4 w-4 shrink-0 text-navy dark:text-yellow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="12" cy="12" r="9"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2"/>
                            </svg>
                            {{ $durationMinutes }} Menit Waktu Pengerjaan
                        </span>
                    </div>

                    {{-- Tombol Aksi Utama --}}
                    @if ($activeAttempt !== null)
                        <div class="flex flex-wrap items-center gap-3 pt-1">
                            <a
                                href="{{ route('exam.show', $activeAttempt) }}"
                                class="inline-flex min-h-11 items-center justify-center rounded-full bg-navy px-7 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                            >
                                Lanjutkan Ujian
                            </a>
                            <span class="text-xs font-medium text-slate-body tabular-nums">
                                Pengerjaan #{{ $activeAttempt->number }} sedang berlangsung (sisa sekitar {{ max(1, (int) ceil($activeAttempt->remainingSeconds() / 60)) }} menit).
                            </span>
                        </div>
                        @if ($activeEntitlement === null)
                            <p class="text-xs text-slate-muted">
                                Masa akses paket sudah berakhir, tetapi pengerjaan yang sudah dimulai tetap dapat kamu selesaikan.
                            </p>
                        @endif
                    @elseif ($activeEntitlement !== null)
                        <div class="flex flex-wrap items-center gap-3 pt-1">
                            @if ($packageReady)
                                <button
                                    type="button"
                                    data-open-start-modal
                                    class="inline-flex min-h-11 items-center justify-center rounded-full bg-navy px-7 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                                >
                                    {{ $hasFinished ? 'Ulangi Ujian' : 'Mulai Ujian' }}
                                </button>
                            @else
                                <span class="inline-flex min-h-11 items-center rounded-xl border border-line bg-mist px-4 py-2 text-xs font-medium text-slate-body">
                                    Soal paket ini sedang dilengkapi tim soal (belum mencapai 110 soal siap pakai).
                                </span>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Banner / Thumbnail Kartu Paket Progressio --}}
                <div class="lg:col-span-4">
                    @if ($package->thumbnailUrl())
                        <div class="overflow-hidden rounded-2xl border border-line bg-surface shadow-sm">
                            <div class="relative aspect-video w-full overflow-hidden bg-navy">
                                <img
                                    src="{{ $package->thumbnailUrl() }}"
                                    alt="{{ $package->name }}"
                                    class="h-full w-full object-cover"
                                >
                                <span class="absolute top-3 left-3 inline-flex items-center rounded-md bg-yellow px-2.5 py-0.5 text-[11px] font-bold text-navy shadow-xs">
                                    {{ $package->typeLabel() }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between gap-2 bg-navy px-4 py-2.5 text-[11px] text-white/90 tabular-nums">
                                <span>Ambang: {{ $package->passing_twk }}/{{ $package->passing_tiu }}/{{ $package->passing_tkp }}</span>
                                <span class="font-semibold text-yellow">110 Soal SKD</span>
                            </div>
                        </div>
                    @else
                        <div class="relative overflow-hidden rounded-2xl border border-gold/40 bg-gradient-to-br from-navy via-navy to-navy-dark p-5 text-white shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <div class="space-y-2">
                                    <span class="inline-flex items-center rounded-md bg-yellow px-2.5 py-0.5 text-[11px] font-bold text-navy">
                                        {{ $package->typeLabel() }}
                                    </span>
                                    <p class="font-display text-lg font-bold leading-snug text-white">
                                        {{ $package->name }}
                                    </p>
                                    <p class="text-xs text-white/80 tabular-nums">
                                        110 Soal SKD | {{ $durationMinutes }} Menit
                                    </p>
                                </div>

                                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl border border-white/15 bg-white/10">
                                    <svg class="h-8 w-8 text-yellow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/>
                                        <rect x="9" y="3" width="6" height="4" rx="1"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/>
                                        <path stroke-linecap="round" d="M9 17h6"/>
                                    </svg>
                                </div>
                            </div>

                            <div class="mt-4 flex items-center justify-between border-t border-white/15 pt-3 text-[11px] text-white/80 tabular-nums">
                                <span>Ambang: {{ $package->passing_twk }}/{{ $package->passing_tiu }}/{{ $package->passing_tkp }}</span>
                                <span class="font-semibold text-yellow">Progressio CAT</span>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </section>

        {{-- Bagian Konten Utama: 2 Kolom (Kiri Persiapan + Tabel Nilai, Kanan Kartu Nilai) --}}
        @if ($hasAccessOrHistory)
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
                {{-- Kolom Kiri: Persiapan Tryout (collapsible) + Tabel Perolehan Nilai --}}
                <section class="rounded-2xl border border-line bg-card p-5 shadow-xs sm:p-7 lg:col-span-8">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="font-display text-lg font-bold text-heading">
                            Persiapan Tryout
                        </h2>
                        <button
                            type="button"
                            data-toggle-prep
                            aria-expanded="{{ $hasFinished ? 'false' : 'true' }}"
                            aria-controls="prep-content"
                            class="inline-flex min-h-9 items-center gap-1.5 rounded-full bg-navy px-4 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                        >
                            <span data-toggle-prep-label>{{ $hasFinished ? 'Tampilkan' : 'Sembunyikan' }}</span>
                            <svg
                                data-toggle-prep-icon
                                class="h-3.5 w-3.5 transition-transform {{ $hasFinished ? '' : 'rotate-180' }}"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2.5"
                                aria-hidden="true"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                            </svg>
                        </button>
                    </div>

                    {{-- Konten Persiapan Tryout, Join Grup, dan Materi --}}
                    <div id="prep-content" class="{{ $hasFinished ? 'hidden' : '' }} mt-4 space-y-5">
                        @if (filled($package->instructions))
                            <div class="whitespace-pre-line text-sm leading-relaxed text-slate-body">
                                {{ $package->instructions }}
                            </div>
                        @else
                            <ol class="list-decimal space-y-1.5 pl-5 text-sm leading-relaxed text-slate-body">
                                <li>Pastikan mengerjakan try out di waktu senggang dan tempat yang kondusif.</li>
                                <li>Gunakan jaringan internet yang stabil selama pengerjaan berlangsung.</li>
                                <li>Siapkan alat tulis dan kertas buram untuk membantu perhitungan TIU.</li>
                                <li>Disarankan tetap pada satu perangkat dan tidak menghapus cookies browser saat mengerjakan.</li>
                                <li>Jika pengerjaan sudah selesai, klik Akhiri Ujian agar nilai dan pembahasan segera tersedia.</li>
                            </ol>
                        @endif

                        @if ($activeEntitlement !== null && filled($package->group_url))
                            <div class="space-y-2.5 pt-1">
                                <p class="text-sm font-semibold text-navy-ink">
                                    Teman-teman juga bisa join grup untuk berdiskusi
                                </p>
                                <a
                                    href="{{ $package->group_url }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex min-h-10 items-center justify-center gap-2 rounded-full bg-navy px-5 py-2 text-xs font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                                        <circle cx="9" cy="7" r="4"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 3.13a4 4 0 0 1 0 7.75"/>
                                    </svg>
                                    Join Grup
                                </a>
                            </div>
                        @endif

                        <div class="space-y-2.5 pt-2">
                            <h3 class="font-display text-base font-bold text-heading">
                                Materi
                            </h3>
                            <div class="space-y-2">
                                <div class="flex items-center justify-between rounded-xl border border-line bg-mist px-4 py-3 text-sm font-semibold text-navy-ink">
                                    <span>1. TWK (Tes Wawasan Kebangsaan)</span>
                                    <span class="text-xs font-medium text-slate-muted tabular-nums">30 soal</span>
                                </div>
                                <div class="flex items-center justify-between rounded-xl border border-line bg-mist px-4 py-3 text-sm font-semibold text-navy-ink">
                                    <span>2. TIU (Tes Intelegensi Umum)</span>
                                    <span class="text-xs font-medium text-slate-muted tabular-nums">35 soal</span>
                                </div>
                                <div class="flex items-center justify-between rounded-xl border border-line bg-mist px-4 py-3 text-sm font-semibold text-navy-ink">
                                    <span>3. TKP (Tes Karakteristik Pribadi)</span>
                                    <span class="text-xs font-medium text-slate-muted tabular-nums">45 soal</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Tabel Perolehan Nilai Pertama & Terbaru (muncul saat sudah pernah selesai) --}}
                    @if ($hasFinished)
                        @php
                            $tableEntries = [
                                [
                                    'badge' => 'Perolehan Nilai Pertama',
                                    'attempt' => $firstFinishedAttempt,
                                ],
                            ];
                            if ($hasSeparateLatest) {
                                $tableEntries[] = [
                                    'badge' => 'Perolehan Nilai Terbaru',
                                    'attempt' => $latestFinishedAttempt,
                                ];
                            }
                        @endphp

                        <div class="mt-6 space-y-6 border-t border-line pt-6">
                            @foreach ($tableEntries as $entry)
                                @php
                                    $att = $entry['attempt'];
                                    $snap = $att->snapshotPackage();
                                    $rows = [
                                        ['name' => 'Tes Wawasan Kebangsaan', 'pass' => (int) ($snap['passing_twk'] ?? $package->passing_twk), 'score' => (int) $att->score_twk],
                                        ['name' => 'Tes Intelegensi Umum', 'pass' => (int) ($snap['passing_tiu'] ?? $package->passing_tiu), 'score' => (int) $att->score_tiu],
                                        ['name' => 'Tes Karakteristik Pribadi', 'pass' => (int) ($snap['passing_tkp'] ?? $package->passing_tkp), 'score' => (int) $att->score_tkp],
                                    ];
                                @endphp
                                <div class="space-y-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="inline-flex items-center rounded-lg border border-status-success-border/50 bg-status-success-bg px-3 py-1 text-xs font-bold text-status-success-fg">
                                            {{ $entry['badge'] }}
                                        </span>
                                        <span class="text-xs font-medium text-slate-muted tabular-nums">
                                            Pengerjaan #{{ $att->number }} | {{ $att->finished_at?->translatedFormat('d M Y H:i') }}
                                        </span>
                                    </div>

                                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-muted">
                                        {{ $package->name }}
                                    </p>

                                    <div class="overflow-x-auto rounded-xl border border-line">
                                        <table class="w-full border-collapse text-left text-sm">
                                            <thead>
                                                <tr class="border-b border-line bg-cream text-xs font-bold text-heading">
                                                    <th class="px-4 py-3">PELAJARAN</th>
                                                    <th class="px-4 py-3 text-right">PASSING GRADE</th>
                                                    <th class="px-4 py-3 text-right">NILAI AKHIR</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-line bg-surface">
                                                @foreach ($rows as $row)
                                                    @php
                                                        $rowPassed = $row['score'] >= $row['pass'];
                                                    @endphp
                                                    <tr>
                                                        <td class="px-4 py-3 font-medium text-navy-ink">{{ $row['name'] }}</td>
                                                        <td class="px-4 py-3 text-right text-slate-body tabular-nums">{{ $row['pass'] }}</td>
                                                        <td class="px-4 py-3 text-right font-bold tabular-nums {{ $rowPassed ? 'text-status-success-fg' : 'text-status-error-fg' }}">
                                                            {{ $row['score'] }}
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>

                {{-- Kolom Kanan: Kartu Status Nilai --}}
                <aside class="space-y-5 lg:col-span-4">
                    @if (! $hasFinished)
                        <div class="rounded-2xl border border-line bg-card p-5 shadow-xs">
                            <div class="rounded-xl border border-line bg-mist px-5 py-12 text-center">
                                <p class="text-sm font-semibold text-slate-body">
                                    Kerjakan Tryout Untuk Mengetahui Kemampuanmu
                                </p>
                            </div>

                            <div class="mt-4 grid grid-cols-2 gap-3">
                                <button
                                    type="button"
                                    disabled
                                    class="inline-flex min-h-11 items-center justify-center rounded-full border border-line bg-mist px-3 py-2 text-xs font-semibold text-slate-muted"
                                >
                                    Detail Perolehan
                                </button>
                                <button
                                    type="button"
                                    disabled
                                    class="inline-flex min-h-11 items-center justify-center rounded-full border border-line bg-mist px-3 py-2 text-xs font-semibold text-slate-muted"
                                >
                                    Pembahasan
                                </button>
                            </div>
                        </div>
                    @else
                        {{-- Kartu Perolehan Nilai Pertama --}}
                        <div class="rounded-2xl border border-line bg-card p-5 shadow-xs">
                            <div class="rounded-xl border p-5 text-center {{ $firstFinishedAttempt->passed ? 'border-status-success-border/40 bg-status-success-bg' : 'border-status-error-border/40 bg-status-error-bg' }}">
                                <p class="text-xs font-bold text-heading">
                                    {{ $hasSeparateLatest ? 'Perolehan Nilai Pertama' : 'Perolehan Nilai Pertama (Nilai Terbaru)' }}
                                </p>
                                <p class="mt-1 text-xs text-slate-body">
                                    {{ $package->name }} | Pengerjaan #{{ $firstFinishedAttempt->number }}
                                </p>

                                <p class="mt-4 font-display text-5xl font-bold tabular-nums {{ $firstFinishedAttempt->passed ? 'text-status-success-fg' : 'text-status-error-fg' }}">
                                    {{ $firstFinishedAttempt->score_total }}
                                </p>

                                <div class="mt-3">
                                    <span class="inline-flex items-center rounded-full px-4 py-1 text-xs font-bold {{ $firstFinishedAttempt->passed ? 'bg-emerald-700 text-white dark:bg-emerald-500 dark:text-navy' : 'bg-red-700 text-white dark:bg-red-500 dark:text-white' }}">
                                        {{ $firstFinishedAttempt->passed ? 'LULUS' : 'TIDAK LULUS' }}
                                    </span>
                                </div>

                                <p class="mt-3 text-xs text-slate-body">
                                    Report dan evaluasi utama menggunakan nilai pertama
                                </p>
                            </div>

                            <div class="mt-4 grid grid-cols-2 gap-3">
                                <a
                                    href="{{ route('exam.result', $firstFinishedAttempt) }}"
                                    class="inline-flex min-h-11 items-center justify-center rounded-full border border-line bg-mist px-3 py-2 text-xs font-semibold text-heading transition-colors hover:bg-ice"
                                >
                                    Detail Perolehan
                                </a>
                                <a
                                    href="{{ route('exam.review', $firstFinishedAttempt) }}"
                                    class="inline-flex min-h-11 items-center justify-center rounded-full bg-navy px-3 py-2 text-xs font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                                >
                                    Pembahasan
                                </a>
                            </div>
                        </div>

                        {{-- Kartu Perolehan Nilai Terbaru (bila sudah mengulang >= 2 kali) --}}
                        @if ($hasSeparateLatest)
                            <div class="rounded-2xl border border-line bg-card p-5 shadow-xs">
                                <div class="rounded-xl border p-5 text-center {{ $latestFinishedAttempt->passed ? 'border-status-success-border/40 bg-status-success-bg' : 'border-status-error-border/40 bg-status-error-bg' }}">
                                    <p class="text-xs font-bold text-heading">
                                        Perolehan Nilai Terbaru
                                    </p>
                                    <p class="mt-1 text-xs text-slate-body">
                                        {{ $package->name }} | Pengerjaan #{{ $latestFinishedAttempt->number }}
                                    </p>

                                    <p class="mt-4 font-display text-5xl font-bold tabular-nums {{ $latestFinishedAttempt->passed ? 'text-status-success-fg' : 'text-status-error-fg' }}">
                                        {{ $latestFinishedAttempt->score_total }}
                                    </p>

                                    <div class="mt-3">
                                        <span class="inline-flex items-center rounded-full px-4 py-1 text-xs font-bold {{ $latestFinishedAttempt->passed ? 'bg-emerald-700 text-white dark:bg-emerald-500 dark:text-navy' : 'bg-red-700 text-white dark:bg-red-500 dark:text-white' }}">
                                            {{ $latestFinishedAttempt->passed ? 'LULUS' : 'TIDAK LULUS' }}
                                        </span>
                                    </div>
                                </div>

                                <div class="mt-4 grid grid-cols-2 gap-3">
                                    <a
                                        href="{{ route('exam.result', $latestFinishedAttempt) }}"
                                        class="inline-flex min-h-11 items-center justify-center rounded-full border border-line bg-mist px-3 py-2 text-xs font-semibold text-heading transition-colors hover:bg-ice"
                                    >
                                        Detail Perolehan
                                    </a>
                                    <a
                                        href="{{ route('exam.review', $latestFinishedAttempt) }}"
                                        class="inline-flex min-h-11 items-center justify-center rounded-full bg-navy px-3 py-2 text-xs font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                                    >
                                        Pembahasan
                                    </a>
                                </div>
                            </div>
                        @endif

                        {{-- Riwayat Tersimpan Lainnya (jika tersisa 3 pengerjaan: #1, tengah, terakhir) --}}
                        @if ($middleHistory->isNotEmpty())
                            <div class="rounded-2xl border border-line bg-card p-5 shadow-xs">
                                <h3 class="font-display text-sm font-bold text-heading">
                                    Riwayat Tersimpan Lainnya
                                </h3>
                                <p class="mt-0.5 text-xs text-slate-muted">
                                    Sistem menyimpan pengerjaan pertama dan 2 pengerjaan selesai terakhir.
                                </p>
                                <div class="mt-3 space-y-2">
                                    @foreach ($middleHistory as $hist)
                                        <div class="flex items-center justify-between gap-2 rounded-xl border border-line bg-mist px-3.5 py-2.5 text-xs">
                                            <div>
                                                <p class="font-bold text-navy-ink tabular-nums">
                                                    Pengerjaan #{{ $hist->number }} (Skor {{ $hist->score_total }})
                                                </p>
                                                <p class="font-semibold {{ $hist->passed ? 'text-status-success-fg' : 'text-status-error-fg' }}">
                                                    {{ $hist->passed ? 'LULUS' : 'TIDAK LULUS' }}
                                                </p>
                                            </div>
                                            <div class="flex items-center gap-2.5 font-semibold">
                                                <a href="{{ route('exam.result', $hist) }}" class="text-heading underline underline-offset-2">
                                                    Hasil
                                                </a>
                                                <a href="{{ route('exam.review', $hist) }}" class="text-heading underline underline-offset-2">
                                                    Pembahasan
                                                </a>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endif
                </aside>
            </div>
        @else
            {{-- Belum Punya Akses: Aktivasi Gratis atau Checkout Paycraft --}}
            <x-auth.card title="Aktifkan Akses Paket" subtitle="{{ $package->typeLabel() }} | {{ $package->accessLabel() }}">
                <div class="rounded-xl border border-line bg-mist p-4">
                    <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                        <span class="text-sm text-slate-muted">Harga Paket</span>
                        <span class="font-display text-2xl font-bold text-heading tabular-nums">
                            {{ $package->formattedPrice() }}
                        </span>
                    </div>
                    @if (! $package->isFree())
                        <p class="mt-2 text-xs text-slate-muted">
                            Biaya admin metode pembayaran ditambahkan pada total tagihan sesuai ketentuan Paycraft.
                        </p>
                    @endif
                </div>

                @if ($package->isFree())
                    <form method="POST" action="{{ route('packages.checkout', $package) }}" data-loading-form class="mt-6">
                        @csrf
                        <x-auth.button loading-text="Mengaktifkan akses...">
                            Aktifkan Akses Gratis Sekarang
                        </x-auth.button>
                    </form>
                @else
                    <div class="mt-6 space-y-4">
                        @php
                            $onlyQris = empty($paymentMethods['va']) && $paymentMethods['qris'] !== null;
                        @endphp

                        <h2 class="font-display text-base font-bold text-heading">
                            {{ $onlyQris ? 'Metode Pembayaran' : 'Pilih Metode Pembayaran' }}
                        </h2>

                        @if ($paymentMethodsError)
                            <x-auth.alert type="error">
                                {{ $paymentMethodsError }}
                            </x-auth.alert>
                        @else
                            <form method="POST" action="{{ route('packages.checkout', $package) }}" data-loading-form class="space-y-4">
                                @csrf

                                @if (! empty($paymentMethods['va']))
                                    <div class="space-y-2.5">
                                        <p class="text-xs font-semibold text-slate-muted">Virtual Account</p>
                                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                            @foreach ($paymentMethods['va'] as $bank)
                                                <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-line bg-surface p-3.5 transition-colors hover:bg-mist">
                                                    <span class="flex items-center gap-3">
                                                        <input
                                                            type="radio"
                                                            name="payment_choice"
                                                            value="va:{{ $bank['bank_code'] }}"
                                                            data-method-radio
                                                            data-method="va"
                                                            data-bank-code="{{ $bank['bank_code'] }}"
                                                            class="h-4 w-4 accent-navy"
                                                            @checked(old('method') === 'va' && old('bank_code') === $bank['bank_code'])
                                                        >
                                                        <span class="text-sm font-semibold text-navy-ink">
                                                            {{ $bank['name'] }}
                                                        </span>
                                                    </span>
                                                    @if ($bank['admin_fee'] !== null)
                                                        <span class="text-xs font-medium text-slate-muted tabular-nums">
                                                            +Rp {{ number_format($bank['admin_fee'], 0, ',', '.') }}
                                                        </span>
                                                    @endif
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                @if ($paymentMethods['qris'] !== null)
                                    <div class="space-y-2.5">
                                        @if (! $onlyQris)
                                            <p class="text-xs font-semibold text-slate-muted">QRIS</p>
                                        @endif
                                        <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-line bg-surface p-3.5 transition-colors hover:bg-mist">
                                            <span class="flex items-center gap-3">
                                                <input
                                                    type="radio"
                                                    name="payment_choice"
                                                    value="qris"
                                                    data-method-radio
                                                    data-method="qris"
                                                    data-bank-code=""
                                                    class="h-4 w-4 accent-navy"
                                                    @checked($onlyQris || old('method') === 'qris')
                                                >
                                                <span class="text-sm font-semibold text-navy-ink">
                                                    {{ $paymentMethods['qris']['name'] }}
                                                </span>
                                            </span>
                                            @if ($paymentMethods['qris']['admin_fee'] !== null)
                                                <span class="text-xs font-medium text-slate-muted tabular-nums">
                                                    +Rp {{ number_format($paymentMethods['qris']['admin_fee'], 0, ',', '.') }}
                                                </span>
                                            @else
                                                <span class="text-xs font-medium text-slate-muted">
                                                    Semua e-wallet dan m-banking
                                                </span>
                                            @endif
                                        </label>
                                    </div>
                                @endif

                                <input type="hidden" name="method" id="checkout-method" value="{{ old('method', $onlyQris ? 'qris' : '') }}">
                                <input type="hidden" name="bank_code" id="checkout-bank-code" value="{{ old('bank_code', '') }}">

                                @if (empty($paymentMethods['va']) && $paymentMethods['qris'] === null)
                                    <x-auth.alert type="info">
                                        Belum ada metode pembayaran aktif dari penyedia pembayaran.
                                    </x-auth.alert>
                                @else
                                    <x-auth.button loading-text="Membuat tagihan...">
                                        {{ $onlyQris ? 'Bayar dengan QRIS' : 'Lanjut ke Pembayaran' }}
                                    </x-auth.button>
                                @endif
                            </form>
                        @endif
                    </div>
                @endif
            </x-auth.card>
        @endif
    </div>

    {{-- Modal Pengingat Sebelum Memulai Ujian (<dialog> native) --}}
    @if ($activeEntitlement !== null && $activeAttempt === null && $packageReady)
        <dialog
            id="start-exam-modal"
            closedby="closerequest"
            aria-labelledby="start-exam-modal-title"
            class="progressio-modal m-auto w-[min(36rem,calc(100vw-2rem))] rounded-2xl border border-line bg-card p-6 text-navy-ink shadow-xl"
        >
            <div class="flex items-start justify-between gap-4 border-b border-line pb-3.5">
                <h1 id="start-exam-modal-title" class="font-display text-lg font-bold text-heading">
                    Harap dibaca terlebih dahulu
                </h1>
                <button
                    type="button"
                    data-close-start-modal
                    aria-label="Tutup pengingat"
                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-muted transition-colors hover:bg-mist hover:text-heading"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <ol class="mt-4 list-decimal space-y-2 pl-5 text-sm leading-relaxed text-slate-body">
                <li>Pastikan kamu membuka website ini melalui browser yang terbaru (disarankan Chrome atau Safari).</li>
                <li>Ketika kamu memulai try out, timer {{ $durationMinutes }} menit akan berjalan di server dan pengerjaan tidak dapat ditunda, jadi siapkan waktu yang tepat sebelum memulai.</li>
                <li>Ketika waktu habis, jawaban kamu akan dikirim dan dinilai secara otomatis oleh sistem.</li>
                <li>Hasil dan pembahasan try out dapat dilihat kembali pada halaman detail paket ini.</li>
                <li>Disarankan mengerjakan pada satu perangkat dengan koneksi stabil. Jika berpindah perangkat, sesi lama otomatis keluar dan pengerjaan dilanjutkan dari posisi serta sisa waktu terakhir.</li>
            </ol>

            <div class="mt-6 flex flex-wrap items-center justify-end gap-2.5 border-t border-line pt-4">
                <form method="POST" action="{{ route('exam.start', $package) }}" data-loading-form>
                    @csrf
                    <x-auth.button :full-width="false" loading-text="Menyiapkan ujian...">
                        Mulai Sekarang
                    </x-auth.button>
                </form>

                <button
                    type="button"
                    autofocus
                    data-close-start-modal
                    class="inline-flex min-h-11 items-center justify-center rounded-lg border border-line bg-surface px-5 py-2.5 text-sm font-semibold text-heading transition-colors hover:bg-mist"
                >
                    Batal
                </button>
            </div>
        </dialog>
    @endif

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                // Sinkronisasi metode pembayaran checkout
                const methodInput = document.getElementById('checkout-method');
                const bankInput = document.getElementById('checkout-bank-code');
                const radios = document.querySelectorAll('[data-method-radio]');
                if (methodInput && bankInput && radios.length > 0) {
                    const syncFromRadio = (radio) => {
                        methodInput.value = radio.dataset.method || '';
                        bankInput.value = radio.dataset.bankCode || '';
                    };
                    radios.forEach((radio) => {
                        if (radio.checked) syncFromRadio(radio);
                        radio.addEventListener('change', () => syncFromRadio(radio));
                    });
                }

                // Toggle kotak Persiapan Tryout
                const togglePrepBtn = document.querySelector('[data-toggle-prep]');
                const prepContent = document.getElementById('prep-content');
                if (togglePrepBtn && prepContent) {
                    const labelEl = togglePrepBtn.querySelector('[data-toggle-prep-label]');
                    const iconEl = togglePrepBtn.querySelector('[data-toggle-prep-icon]');
                    togglePrepBtn.addEventListener('click', () => {
                        const isHidden = prepContent.classList.toggle('hidden');
                        togglePrepBtn.setAttribute('aria-expanded', String(!isHidden));
                        if (labelEl) labelEl.textContent = isHidden ? 'Tampilkan' : 'Sembunyikan';
                        if (iconEl) iconEl.classList.toggle('rotate-180', !isHidden);
                    });
                }

                // Modal Pengingat sebelum Mulai / Ulangi Ujian
                const startModal = document.getElementById('start-exam-modal');
                const openModalBtns = document.querySelectorAll('[data-open-start-modal]');
                const closeModalBtns = document.querySelectorAll('[data-close-start-modal]');
                if (startModal) {
                    openModalBtns.forEach((btn) => {
                        btn.addEventListener('click', () => {
                            if (!startModal.open) startModal.showModal();
                        });
                    });
                    closeModalBtns.forEach((btn) => {
                        btn.addEventListener('click', () => {
                            if (startModal.open) startModal.close();
                        });
                    });
                }
            });
        </script>
    @endpush
</x-user.layout>
