@php
    $pkg = $report['package'];
    $summary = $report['summary'];
    $subtests = $report['subtests'];
    $subMaterials = $report['sub_materials'];
    $timing = $report['timing'];
    $peerAverage = $report['peer_average'];
    $recommendations = $report['recommendations'];

    $tz = (string) config('progressio.display_timezone', 'Asia/Jakarta');
    $finishedLabel = $attempt->finished_at
        ? $attempt->finished_at->copy()->timezone($tz)->translatedFormat('d M Y, H:i').' WIB'
        : '-';

    $formatDuration = static function (int $seconds): string {
        $seconds = max(0, $seconds);
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $rem = $seconds % 60;

        if ($hours > 0) {
            return sprintf('%d jam %d menit %d detik', $hours, $minutes, $rem);
        }
        if ($minutes > 0) {
            return sprintf('%d menit %d detik', $minutes, $rem);
        }

        return sprintf('%d detik', $rem);
    };

    $targetSec = (int) $timing['target_seconds_per_question'];
    $slowSec = (int) $timing['slow_threshold_seconds'];
    $maxQuestionSeconds = max(
        $slowSec + 30,
        (int) (collect($timing['per_question'])->max('seconds_spent') ?? 0)
    );
    $packageTypeLabel = $pkg['type'] === \App\Models\TryoutPackage::TYPE_KEDINASAN ? 'Sekolah Kedinasan' : 'CPNS';

    $isMasterView = (bool) ($isMasterView ?? false);
    $reviewRouteName = (string) ($reviewRouteName ?? 'exam.review');
    $reportRouteName = (string) ($reportRouteName ?? 'exam.report');
    $backUrl = $backUrl ?? ($attempt->package ? route('packages.show', $attempt->package) : route('packages.mine'));
    $backLabel = $backLabel ?? ($attempt->package ? 'Kembali ke Detail Paket' : 'Kembali ke Paket Try Out Saya');
    $catalogUrl = $isMasterView ? null : route('packages.index');

    $trendSections = [
        [
            'key' => \App\Models\TryoutPackage::TYPE_CPNS,
            'title' => 'Tren Skor CPNS',
            'empty' => 'Belum ada pengerjaan pertama paket CPNS yang selesai.',
            'points' => $scoreTrend[\App\Models\TryoutPackage::TYPE_CPNS] ?? [],
        ],
        [
            'key' => \App\Models\TryoutPackage::TYPE_KEDINASAN,
            'title' => 'Tren Skor Sekolah Kedinasan',
            'empty' => 'Belum ada pengerjaan pertama paket Sekolah Kedinasan yang selesai.',
            'points' => $scoreTrend[\App\Models\TryoutPackage::TYPE_KEDINASAN] ?? [],
        ],
    ];
@endphp

    <div class="space-y-6">
        {{-- Header & Navigasi Atas --}}
        <section class="rounded-2xl border border-line bg-card p-5 shadow-xs sm:p-7">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <a
                    href="{{ $backUrl }}"
                    class="inline-flex items-center gap-1.5 text-sm font-semibold text-heading transition-colors hover:opacity-80"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/>
                    </svg>
                    {{ $backLabel }}
                </a>

                <div class="flex flex-wrap items-center gap-2">
                    <a
                        href="{{ route($reviewRouteName, $attempt) }}"
                        class="inline-flex min-h-10 items-center justify-center rounded-full bg-navy px-5 py-2 text-xs font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                    >
                        {{ $isMasterView ? 'Lihat Semua Jawaban & Pembahasan' : 'Buka Pembahasan dan KEY MASTER' }}
                    </a>
                </div>
            </div>

            <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded-md bg-navy px-2.5 py-0.5 text-xs font-bold text-white dark:bg-yellow dark:text-navy">
                            Report Pengerjaan #{{ $attempt->number }}
                        </span>
                        <span class="inline-flex items-center rounded-md border border-line bg-mist px-2.5 py-0.5 text-xs font-semibold text-heading">
                            {{ $packageTypeLabel }}
                        </span>
                        @if ($isMasterView && $attempt->user)
                            <span class="inline-flex items-center rounded-md border border-line bg-ice px-2.5 py-0.5 text-xs font-semibold text-heading">
                                Peserta: {{ $attempt->user->name }} ({{ $attempt->user->email }})
                            </span>
                        @endif
                    </div>
                    <h1 class="mt-2 font-display text-2xl font-bold text-heading sm:text-3xl">
                        {{ $pkg['name'] }}
                    </h1>
                    <p class="mt-1 text-xs text-slate-muted tabular-nums">
                        @if ($isMasterView)
                            Selesai {{ $finishedLabel }} | Pengerjaan #{{ $attempt->number }} oleh {{ $attempt->user?->name ?? 'Peserta' }}.
                        @else
                            Selesai {{ $finishedLabel }} | Report ini terkunci pada pengerjaan pertama dan tidak berubah saat ujian diulang.
                        @endif
                    </p>
                </div>
            </div>

            {{-- Ringkasan Utama: Skor, Status, Rata-rata Peserta, Waktu --}}
            <div class="mt-6 grid grid-cols-1 gap-4 lg:grid-cols-12">
                <div class="rounded-2xl border p-5 lg:col-span-5 {{ $summary['passed'] ? 'border-status-success-border bg-status-success-bg' : 'border-status-error-border bg-status-error-bg' }}">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold {{ $summary['passed'] ? 'text-status-success-fg' : 'text-status-error-fg' }}">
                                Status Ambang Batas SKD
                            </p>
                            <p class="mt-1 font-display text-2xl font-bold {{ $summary['passed'] ? 'text-status-success-fg' : 'text-status-error-fg' }} sm:text-3xl">
                                {{ $summary['passed'] ? 'LULUS' : 'TIDAK LULUS' }}
                            </p>
                        </div>
                        <div class="text-right">
                            <p class="text-xs font-semibold {{ $summary['passed'] ? 'text-status-success-fg' : 'text-status-error-fg' }}">
                                Total Skor
                            </p>
                            <p class="mt-1 font-display text-4xl font-bold text-heading tabular-nums">
                                {{ $summary['score_total'] }}
                                <span class="text-sm font-semibold text-slate-muted">/ {{ $summary['max_total'] }}</span>
                            </p>
                        </div>
                    </div>

                    <div class="mt-4 border-t pt-3 text-xs {{ $summary['passed'] ? 'border-status-success-border/40 text-status-success-fg' : 'border-status-error-border/40 text-status-error-fg' }}">
                        @if ($peerAverage['available'])
                            <p class="tabular-nums">
                                Rata-rata peserta ({{ $peerAverage['participant_count'] }} peserta):
                                <strong class="font-bold">{{ number_format((float) $peerAverage['score_total'], 1, ',', '.') }}</strong>
                                @php
                                    $peerDiff = round($summary['score_total'] - (float) $peerAverage['score_total'], 1);
                                @endphp
                                ({{ $peerDiff >= 0 ? '+' : '' }}{{ number_format($peerDiff, 1, ',', '.') }} dari rata-rata)
                            </p>
                        @else
                            <p class="tabular-nums">
                                Rata-rata peserta ditampilkan setelah minimal {{ $peerAverage['min_participants'] }} peserta menyelesaikan pengerjaan pertama (saat ini {{ $peerAverage['participant_count'] }} peserta).
                            </p>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:col-span-7">
                    <div class="rounded-xl border border-line bg-mist p-4">
                        <p class="text-xs font-medium text-slate-muted">Waktu Aktif Soal</p>
                        <p class="mt-1.5 font-display text-lg font-bold text-heading tabular-nums">
                            {{ $formatDuration((int) $summary['total_active_seconds']) }}
                        </p>
                        <p class="mt-1 text-[11px] text-slate-muted tabular-nums">
                            Durasi sesi: {{ $formatDuration((int) $summary['elapsed_seconds']) }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-line bg-mist p-4">
                        <p class="text-xs font-medium text-slate-muted">Rata-rata / Soal</p>
                        <p class="mt-1.5 font-display text-lg font-bold tabular-nums {{ $summary['avg_seconds_per_question'] > $targetSec ? 'text-status-error-fg' : 'text-status-success-fg' }}">
                            {{ number_format((float) $summary['avg_seconds_per_question'], 1, ',', '.') }} dtk
                        </p>
                        <p class="mt-1 text-[11px] text-slate-muted tabular-nums">
                            Patokan ideal: {{ $targetSec }} detik
                        </p>
                    </div>

                    <div class="rounded-xl border border-line bg-mist p-4">
                        <p class="text-xs font-medium text-slate-muted">Soal Lambat (&gt;{{ $slowSec }} dtk)</p>
                        <p class="mt-1.5 font-display text-lg font-bold tabular-nums {{ $summary['slow_question_count'] > 0 ? 'text-status-error-fg' : 'text-status-success-fg' }}">
                            {{ $summary['slow_question_count'] }} soal
                        </p>
                        <p class="mt-1 text-[11px] text-slate-muted tabular-nums">
                            Dari {{ $summary['total_questions'] }} soal SKD
                        </p>
                    </div>

                    <div class="rounded-xl border border-line bg-mist p-4">
                        <p class="text-xs font-medium text-slate-muted">Kelengkapan Jawab</p>
                        <p class="mt-1.5 font-display text-lg font-bold text-heading tabular-nums">
                            {{ $summary['answered'] }} / {{ $summary['total_questions'] }}
                        </p>
                        <p class="mt-1 text-[11px] text-slate-muted tabular-nums">
                            Kosong: {{ $summary['empty'] }} | Ragu: {{ $summary['doubt'] }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        {{-- Rekomendasi Belajar Berbasis Aturan --}}
        <section class="rounded-2xl border border-line bg-card p-5 shadow-xs sm:p-7" aria-labelledby="heading-rekomendasi">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 id="heading-rekomendasi" class="font-display text-lg font-bold text-heading sm:text-xl">
                        Rekomendasi Belajar
                    </h2>
                    <p class="mt-0.5 text-xs text-slate-muted">
                        Disusun otomatis berdasarkan ambang batas, akurasi sub materi, kecepatan pengerjaan, dan soal kosong.
                    </p>
                </div>
            </div>

            <div class="mt-4 space-y-3">
                @foreach ($recommendations as $rec)
                    @php
                        $cardClass = match ($rec['severity']) {
                            'critical' => 'border-status-error-border bg-status-error-bg',
                            'success' => 'border-status-success-border bg-status-success-bg',
                            default => 'border-gold/60 bg-cream',
                        };
                        $badgeClass = match ($rec['severity']) {
                            'critical' => 'bg-red-700 text-white dark:bg-red-500 dark:text-white',
                            'success' => 'bg-emerald-700 text-white dark:bg-emerald-500 dark:text-navy',
                            default => 'bg-navy text-white dark:bg-yellow dark:text-navy',
                        };
                    @endphp
                    <article class="rounded-xl border p-4 {{ $cardClass }}">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center rounded-md px-2.5 py-0.5 text-[11px] font-bold {{ $badgeClass }}">
                                {{ $rec['badge'] }}
                            </span>
                            <h3 class="text-sm font-bold text-heading">
                                {{ $rec['title'] }}
                            </h3>
                        </div>
                        <p class="mt-1.5 text-xs leading-relaxed text-navy-ink sm:text-sm">
                            {{ $rec['description'] }}
                        </p>

                        @if ($rec['code'] === 'many_slow_questions' && ! empty($rec['meta']['positions']))
                            <div class="mt-3 flex flex-wrap items-center gap-2">
                                <span class="text-xs font-semibold text-slate-muted">Buka KEY MASTER:</span>
                                @foreach ($rec['meta']['positions'] as $pos)
                                    <a
                                        href="{{ route($reviewRouteName, $attempt) }}?nomor={{ $pos }}"
                                        class="inline-flex min-h-8 items-center rounded-lg border border-line bg-surface px-2.5 py-1 text-xs font-bold text-heading tabular-nums transition-colors hover:bg-ice"
                                    >
                                        Soal #{{ $pos }}
                                    </a>
                                @endforeach
                            </div>
                        @elseif ($rec['code'] === 'all_good' && $catalogUrl)
                            <div class="mt-3">
                                <a
                                    href="{{ $catalogUrl }}"
                                    class="inline-flex min-h-9 items-center rounded-full bg-navy px-4 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                                >
                                    Jelajahi Paket Try Out Berikutnya
                                </a>
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>

        {{-- Rincian Per Subtes: Skor, Ambang Batas, Selisih, Rata-rata Peserta, Waktu --}}
        <section class="rounded-2xl border border-line bg-card p-5 shadow-xs sm:p-7" aria-labelledby="heading-subtes">
            <h2 id="heading-subtes" class="font-display text-lg font-bold text-heading sm:text-xl">
                Perolehan Per Subtes
            </h2>
            <p class="mt-0.5 text-xs text-slate-muted">
                Perbandingan skor terhadap ambang batas, rata-rata peserta (jika tersedia), dan kecepatan pengerjaan per subtes.
            </p>

            <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-3">
                @foreach ($subtests as $subKey => $sub)
                    @php
                        $pct = $sub['max'] > 0 ? min(100, (int) round(($sub['score'] / $sub['max']) * 100)) : 0;
                        $passPct = $sub['max'] > 0 ? min(100, (int) round(($sub['passing'] / $sub['max']) * 100)) : 0;
                        $peerSubScore = $peerAverage['available'] ? $peerAverage['score_'.$subKey] : null;
                    @endphp
                    <div class="rounded-xl border border-line bg-mist p-4">
                        <div class="flex items-center justify-between gap-2">
                            <span class="rounded-md bg-navy px-2.5 py-0.5 font-display text-xs font-bold text-white dark:bg-yellow dark:text-navy">
                                {{ $sub['label'] }}
                            </span>
                            <span class="rounded-md border px-2 py-0.5 text-xs font-bold {{ $sub['passed'] ? 'border-status-success-border bg-status-success-bg text-status-success-fg' : 'border-status-error-border bg-status-error-bg text-status-error-fg' }}">
                                {{ $sub['passed'] ? 'Terpenuhi' : 'Di Bawah Ambang' }}
                            </span>
                        </div>

                        <p class="mt-2 text-xs text-slate-muted">{{ $sub['name'] }}</p>

                        <div class="mt-3 flex items-baseline justify-between gap-2">
                            <div class="flex items-baseline gap-1.5">
                                <span class="font-display text-3xl font-bold text-heading tabular-nums">{{ $sub['score'] }}</span>
                                <span class="text-xs text-slate-muted tabular-nums">/ {{ $sub['max'] }}</span>
                            </div>
                            <span class="text-xs font-bold tabular-nums {{ $sub['delta'] >= 0 ? 'text-status-success-fg' : 'text-status-error-fg' }}">
                                {{ $sub['delta'] >= 0 ? '+'.$sub['delta'] : $sub['delta'] }} dari ambang
                            </span>
                        </div>

                        {{-- Progress Bar dengan penanda garis ambang batas --}}
                        <div class="relative mt-2.5 h-2.5 w-full overflow-hidden rounded-full bg-line" aria-hidden="true">
                            <div
                                class="h-full rounded-full {{ $sub['passed'] ? 'bg-emerald-600 dark:bg-emerald-400' : 'bg-red-600 dark:bg-red-400' }}"
                                style="width: {{ $pct }}%;"
                            ></div>
                            <div
                                class="absolute top-0 bottom-0 w-0.5 bg-navy dark:bg-yellow"
                                style="left: {{ $passPct }}%;"
                                title="Ambang batas {{ $sub['passing'] }}"
                            ></div>
                        </div>

                        <dl class="mt-3.5 space-y-1.5 border-t border-line pt-3 text-xs tabular-nums">
                            <div class="flex justify-between">
                                <dt class="text-slate-muted">Ambang batas</dt>
                                <dd class="font-semibold text-navy-ink">{{ $sub['passing'] }}</dd>
                            </div>
                            @if ($peerSubScore !== null)
                                <div class="flex justify-between">
                                    <dt class="text-slate-muted">Rata-rata peserta</dt>
                                    <dd class="font-semibold text-navy-ink">{{ number_format((float) $peerSubScore, 1, ',', '.') }}</dd>
                                </div>
                            @endif
                            @if ($sub['is_tkp'])
                                <div class="flex justify-between">
                                    <dt class="text-slate-muted">Rata-rata poin TKP</dt>
                                    <dd class="font-semibold text-navy-ink">{{ number_format((float) $sub['avg_point'], 2, ',', '.') }} / 5</dd>
                                </div>
                                <div class="flex justify-between">
                                    <dt class="text-slate-muted">Poin 5 (optimal) / Kosong</dt>
                                    <dd class="font-semibold text-navy-ink">{{ $sub['correct'] }} / {{ $sub['empty'] }}</dd>
                                </div>
                            @else
                                <div class="flex justify-between">
                                    <dt class="text-slate-muted">Benar / Salah / Kosong</dt>
                                    <dd class="font-semibold text-navy-ink">
                                        <span class="text-status-success-fg">{{ $sub['correct'] }}</span> /
                                        <span class="text-status-error-fg">{{ $sub['wrong'] }}</span> /
                                        <span class="text-slate-muted">{{ $sub['empty'] }}</span>
                                    </dd>
                                </div>
                                <div class="flex justify-between">
                                    <dt class="text-slate-muted">Akurasi</dt>
                                    <dd class="font-semibold text-navy-ink">{{ number_format((float) $sub['accuracy'], 1, ',', '.') }}%</dd>
                                </div>
                            @endif
                            <div class="flex justify-between">
                                <dt class="text-slate-muted">Waktu subtes / rata-rata</dt>
                                <dd class="font-semibold text-navy-ink">
                                    {{ $formatDuration((int) $sub['total_seconds']) }} ({{ number_format((float) $sub['avg_seconds'], 1, ',', '.') }} dtk)
                                </dd>
                            </div>
                        </dl>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Rincian Per Sub Materi --}}
        <section class="rounded-2xl border border-line bg-card p-5 shadow-xs sm:p-7" aria-labelledby="heading-submateri">
            <h2 id="heading-submateri" class="font-display text-lg font-bold text-heading sm:text-xl">
                Analisis Per Sub Materi
            </h2>
            <p class="mt-0.5 text-xs text-slate-muted">
                TWK dan TIU menampilkan benar, salah, kosong, dan akurasi. TKP menampilkan rata-rata poin (skala 1 sampai 5) dan jumlah poin 5.
            </p>

            <div class="mt-5 space-y-6">
                @foreach (['twk' => 'TWK (Tes Wawasan Kebangsaan)', 'tiu' => 'TIU (Tes Intelegensi Umum)', 'tkp' => 'TKP (Tes Karakteristik Pribadi)'] as $subKey => $subTitle)
                    @php
                        $materials = $subMaterials[$subKey] ?? [];
                        $isTkp = $subKey === 'tkp';
                        $lowAcc = (float) config('progressio.report.low_accuracy_threshold_percent', 60.0);
                        $lowTkp = (float) config('progressio.report.low_tkp_avg_threshold', 3.5);
                    @endphp
                    <div>
                        <h3 class="font-display text-sm font-bold text-heading">{{ $subTitle }}</h3>
                        <div class="mt-2.5 overflow-x-auto rounded-xl border border-line">
                            <table class="w-full min-w-[560px] border-collapse text-left text-xs sm:text-sm">
                                <thead>
                                    <tr class="border-b border-line bg-cream text-xs font-bold text-heading">
                                        <th class="px-4 py-3">Sub Materi</th>
                                        <th class="px-3 py-3 text-right">Soal</th>
                                        @if ($isTkp)
                                            <th class="px-3 py-3 text-right">Poin 5</th>
                                            <th class="px-3 py-3 text-right">Kosong</th>
                                            <th class="px-4 py-3 text-right">Rata-rata Poin</th>
                                        @else
                                            <th class="px-3 py-3 text-right">Benar</th>
                                            <th class="px-3 py-3 text-right">Salah</th>
                                            <th class="px-3 py-3 text-right">Kosong</th>
                                            <th class="px-4 py-3 text-right">Akurasi</th>
                                        @endif
                                        <th class="px-4 py-3 text-right">Rata-rata Waktu</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line bg-surface tabular-nums">
                                    @foreach ($materials as $mat)
                                        @php
                                            $isWeak = $isTkp
                                                ? ((float) $mat['avg_point'] < $lowTkp)
                                                : ((float) $mat['accuracy'] < $lowAcc);
                                        @endphp
                                        <tr>
                                            <td class="px-4 py-3 font-semibold text-navy-ink">
                                                {{ $mat['name'] }}
                                            </td>
                                            <td class="px-3 py-3 text-right text-slate-body">{{ $mat['total_questions'] }}</td>
                                            @if ($isTkp)
                                                <td class="px-3 py-3 text-right font-semibold text-status-success-fg">{{ $mat['optimal_count'] }}</td>
                                                <td class="px-3 py-3 text-right text-slate-muted">{{ $mat['empty'] }}</td>
                                                <td class="px-4 py-3 text-right">
                                                    <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-bold {{ $isWeak ? 'bg-status-error-bg text-status-error-fg' : 'bg-status-success-bg text-status-success-fg' }}">
                                                        {{ number_format((float) $mat['avg_point'], 2, ',', '.') }} / 5
                                                    </span>
                                                </td>
                                            @else
                                                <td class="px-3 py-3 text-right font-semibold text-status-success-fg">{{ $mat['correct'] }}</td>
                                                <td class="px-3 py-3 text-right font-semibold text-status-error-fg">{{ $mat['wrong'] }}</td>
                                                <td class="px-3 py-3 text-right text-slate-muted">{{ $mat['empty'] }}</td>
                                                <td class="px-4 py-3 text-right">
                                                    <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-bold {{ $isWeak ? 'bg-status-error-bg text-status-error-fg' : 'bg-status-success-bg text-status-success-fg' }}">
                                                        {{ number_format((float) $mat['accuracy'], 1, ',', '.') }}%
                                                    </span>
                                                </td>
                                            @endif
                                            <td class="px-4 py-3 text-right text-slate-body">
                                                {{ number_format((float) $mat['avg_seconds'], 1, ',', '.') }} dtk
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- 5 Soal Terlama & Grafik Detik Per Nomor --}}
        <section class="rounded-2xl border border-line bg-card p-5 shadow-xs sm:p-7" aria-labelledby="heading-waktu">
            <h2 id="heading-waktu" class="font-display text-lg font-bold text-heading sm:text-xl">
                Statistik Waktu dan Soal Terlama
            </h2>
            <p class="mt-0.5 text-xs text-slate-muted">
                Patokan ideal sekitar {{ $targetSec }} detik per soal. Soal dengan durasi lebih dari {{ $slowSec }} detik ditandai lambat.
            </p>

            {{-- 5 Soal Terlama --}}
            <div class="mt-5">
                <h3 class="font-display text-sm font-bold text-heading">5 Soal Terlama</h3>
                @if (count($timing['slowest_questions']) === 0)
                    <p class="mt-2 rounded-xl border border-line bg-mist px-4 py-3 text-xs text-slate-muted">
                        Belum ada catatan waktu aktif per soal pada pengerjaan ini.
                    </p>
                @else
                    <div class="mt-2.5 overflow-x-auto rounded-xl border border-line">
                        <table class="w-full min-w-[540px] border-collapse text-left text-xs sm:text-sm">
                            <thead>
                                <tr class="border-b border-line bg-cream text-xs font-bold text-heading">
                                    <th class="px-4 py-3">Nomor</th>
                                    <th class="px-3 py-3">Subtes</th>
                                    <th class="px-3 py-3">Sub Materi</th>
                                    <th class="px-3 py-3 text-right">Waktu</th>
                                    <th class="px-3 py-3">Hasil</th>
                                    <th class="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line bg-surface tabular-nums">
                                @foreach ($timing['slowest_questions'] as $q)
                                    <tr>
                                        <td class="px-4 py-3 font-bold text-heading">#{{ $q['position'] }}</td>
                                        <td class="px-3 py-3 font-semibold text-navy-ink">{{ $q['subtest_label'] }}</td>
                                        <td class="px-3 py-3 text-slate-body">{{ $q['sub_material_name'] }}</td>
                                        <td class="px-3 py-3 text-right font-bold {{ $q['is_slow'] ? 'text-status-error-fg' : 'text-navy-ink' }}">
                                            {{ $q['seconds_spent'] }} dtk
                                        </td>
                                        <td class="px-3 py-3">
                                            @if ($q['is_empty'])
                                                <span class="rounded bg-mist px-2 py-0.5 text-xs font-semibold text-slate-muted">Kosong</span>
                                            @elseif ($q['is_tkp'])
                                                <span class="rounded px-2 py-0.5 text-xs font-semibold {{ $q['earned_point'] === 5 ? 'bg-status-success-bg text-status-success-fg' : 'bg-mist text-navy-ink' }}">
                                                    Poin {{ $q['earned_point'] }}
                                                </span>
                                            @elseif ($q['is_correct'])
                                                <span class="rounded bg-status-success-bg px-2 py-0.5 text-xs font-semibold text-status-success-fg">Benar</span>
                                            @else
                                                <span class="rounded bg-status-error-bg px-2 py-0.5 text-xs font-semibold text-status-error-fg">Salah</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-right">
                                            <a
                                                href="{{ route($reviewRouteName, $attempt) }}?nomor={{ $q['position'] }}"
                                                class="inline-flex min-h-8 items-center rounded-lg border border-line bg-mist px-3 py-1 text-xs font-semibold text-heading transition-colors hover:bg-ice"
                                            >
                                                Pembahasan
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- Grafik Batang SVG Detik Per Nomor (1-110) + Filter Subtes --}}
            <div class="mt-6" data-timing-chart-root>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="font-display text-sm font-bold text-heading">
                            Detik Per Nomor Soal (1 sampai {{ count($timing['per_question']) }})
                        </h3>
                        <p class="text-xs text-slate-muted">
                            Klik batang grafik atau tombol nomor di bawah untuk langsung membuka pembahasan soal terkait.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filter subtes grafik waktu">
                        @foreach (['all' => 'Semua', 'twk' => 'TWK (1-30)', 'tiu' => 'TIU (31-65)', 'tkp' => 'TKP (66-110)'] as $filterKey => $filterLabel)
                            <button
                                type="button"
                                data-timing-filter="{{ $filterKey }}"
                                aria-pressed="{{ $filterKey === 'all' ? 'true' : 'false' }}"
                                class="inline-flex min-h-9 items-center rounded-lg border px-3 py-1 text-xs font-semibold transition-colors {{ $filterKey === 'all' ? 'border-navy bg-navy text-white dark:border-yellow dark:bg-yellow dark:text-navy' : 'border-line bg-mist text-heading hover:bg-ice' }}"
                            >
                                {{ $filterLabel }}
                            </button>
                        @endforeach
                    </div>
                </div>

                @php
                    $barWidth = 8;
                    $barGap = 2;
                    $chartLeft = 36;
                    $chartTop = 14;
                    $chartHeight = 150;
                    $chartBottom = 24;
                    $totalBars = max(1, count($timing['per_question']));
                    $svgWidth = $chartLeft + ($totalBars * ($barWidth + $barGap)) + 16;
                    $svgHeight = $chartTop + $chartHeight + $chartBottom;
                    $yForSec = static fn (int|float $sec): float => $chartTop + $chartHeight - (min($sec, $maxQuestionSeconds) / max(1, $maxQuestionSeconds)) * $chartHeight;
                    $targetY = $yForSec($targetSec);
                    $slowY = $yForSec($slowSec);
                @endphp

                <div class="mt-3 overflow-x-auto rounded-xl border border-line bg-mist p-3">
                    <svg
                        viewBox="0 0 {{ $svgWidth }} {{ $svgHeight }}"
                        class="h-52 w-full min-w-[680px]"
                        role="img"
                        aria-labelledby="timing-chart-title timing-chart-desc"
                    >
                        <title id="timing-chart-title">Grafik waktu pengerjaan per nomor soal</title>
                        <desc id="timing-chart-desc">
                            Menampilkan durasi detik tiap soal dari nomor 1 hingga {{ count($timing['per_question']) }}.
                            Rata-rata {{ number_format((float) $timing['avg_seconds_per_question'], 1, ',', '.') }} detik per soal dengan {{ $timing['slow_question_count'] }} soal melebihi batas lambat {{ $slowSec }} detik.
                        </desc>

                        {{-- Garis Grid & Label Y --}}
                        <line x1="{{ $chartLeft }}" y1="{{ $chartTop + $chartHeight }}" x2="{{ $svgWidth - 8 }}" y2="{{ $chartTop + $chartHeight }}" class="stroke-line" stroke-width="1"/>
                        <text x="{{ $chartLeft - 6 }}" y="{{ $chartTop + $chartHeight + 4 }}" text-anchor="end" class="fill-slate-muted text-[9px]">0</text>

                        {{-- Garis Patokan 54 detik --}}
                        <line x1="{{ $chartLeft }}" y1="{{ number_format($targetY, 1, '.', '') }}" x2="{{ $svgWidth - 8 }}" y2="{{ number_format($targetY, 1, '.', '') }}" stroke="#15803D" stroke-width="1" stroke-dasharray="4 3"/>
                        <text x="{{ $chartLeft - 6 }}" y="{{ number_format($targetY + 3, 1, '.', '') }}" text-anchor="end" fill="#15803D" class="text-[9px] font-bold">{{ $targetSec }}</text>

                        {{-- Garis Batas Lambat 90 detik --}}
                        <line x1="{{ $chartLeft }}" y1="{{ number_format($slowY, 1, '.', '') }}" x2="{{ $svgWidth - 8 }}" y2="{{ number_format($slowY, 1, '.', '') }}" stroke="#B91C1C" stroke-width="1" stroke-dasharray="4 3"/>
                        <text x="{{ $chartLeft - 6 }}" y="{{ number_format($slowY + 3, 1, '.', '') }}" text-anchor="end" fill="#B91C1C" class="text-[9px] font-bold">{{ $slowSec }}</text>

                        @foreach ($timing['per_question'] as $idx => $q)
                            @php
                                $x = $chartLeft + ($idx * ($barWidth + $barGap));
                                $barY = $yForSec((int) $q['seconds_spent']);
                                $barH = max(2, ($chartTop + $chartHeight) - $barY);
                                $fillClass = $q['is_slow']
                                    ? 'fill-red-600 dark:fill-red-400'
                                    : ($q['seconds_spent'] === 0 ? 'fill-line' : 'fill-navy dark:fill-yellow');
                            @endphp
                            <a
                                href="{{ route($reviewRouteName, $attempt) }}?nomor={{ $q['position'] }}"
                                data-timing-item="{{ $q['subtest'] }}"
                            >
                                <rect
                                    x="{{ $x }}"
                                    y="{{ number_format($barY, 1, '.', '') }}"
                                    width="{{ $barWidth }}"
                                    height="{{ number_format($barH, 1, '.', '') }}"
                                    rx="2"
                                    class="{{ $fillClass }} transition-opacity hover:opacity-75"
                                >
                                    <title>Soal #{{ $q['position'] }} ({{ $q['subtest_label'] }} - {{ $q['sub_material_name'] }}): {{ $q['seconds_spent'] }} detik</title>
                                </rect>
                                @if ($q['position'] === 1 || $q['position'] % 10 === 0 || $q['position'] === count($timing['per_question']))
                                    <text
                                        x="{{ $x + ($barWidth / 2) }}"
                                        y="{{ $chartTop + $chartHeight + 14 }}"
                                        text-anchor="middle"
                                        class="fill-slate-muted text-[9px]"
                                    >
                                        {{ $q['position'] }}
                                    </text>
                                @endif
                            </a>
                        @endforeach
                    </svg>

                    <div class="mt-2 flex flex-wrap items-center gap-4 text-[11px] text-slate-muted">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-2.5 w-2.5 rounded-xs bg-navy dark:bg-yellow"></span>
                            Normal (&le; {{ $slowSec }} dtk)
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-2.5 w-2.5 rounded-xs bg-red-600 dark:bg-red-400"></span>
                            Lambat (&gt; {{ $slowSec }} dtk)
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-0.5 w-4 bg-emerald-700"></span>
                            Patokan {{ $targetSec }} dtk
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-0.5 w-4 bg-red-700"></span>
                            Batas lambat {{ $slowSec }} dtk
                        </span>
                    </div>
                </div>

                {{-- Alternatif Teks / Tabel Detik Per Nomor dengan Tautan Pembahasan --}}
                <details class="mt-3 rounded-xl border border-line bg-surface">
                    <summary class="cursor-pointer px-4 py-3 text-xs font-bold text-heading select-none hover:bg-mist">
                        Tampilkan tabel lengkap detik per nomor soal (alternatif teks dan tautan pembahasan)
                    </summary>
                    <div class="border-t border-line p-3">
                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-4 md:grid-cols-5 lg:grid-cols-6">
                            @foreach ($timing['per_question'] as $q)
                                <a
                                    href="{{ route($reviewRouteName, $attempt) }}?nomor={{ $q['position'] }}"
                                    data-timing-cell="{{ $q['subtest'] }}"
                                    class="flex items-center justify-between gap-2 rounded-lg border px-2.5 py-2 text-xs tabular-nums transition-colors {{ $q['is_slow'] ? 'border-status-error-border bg-status-error-bg text-status-error-fg hover:opacity-90' : 'border-line bg-mist text-navy-ink hover:bg-ice' }}"
                                >
                                    <span class="font-bold">#{{ $q['position'] }} <span class="font-normal text-[10px]">{{ $q['subtest_label'] }}</span></span>
                                    <span class="font-semibold">{{ $q['seconds_spent'] }} dtk</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </details>
            </div>
        </section>

        {{-- Grafik Tren Skor Pengerjaan Pertama Tiap Paket (Dipisah CPNS & Kedinasan) --}}
        <section class="rounded-2xl border border-line bg-card p-5 shadow-xs sm:p-7" aria-labelledby="heading-tren">
            <h2 id="heading-tren" class="font-display text-lg font-bold text-heading sm:text-xl">
                Tren Skor Pengerjaan Pertama
            </h2>
            <p class="mt-0.5 text-xs text-slate-muted">
                Perkembangan skor pengerjaan pertama lintas paket try out, dipisahkan antara paket CPNS dan Sekolah Kedinasan.
            </p>

            <div class="mt-5 grid grid-cols-1 gap-6 lg:grid-cols-2">
                @foreach ($trendSections as $section)
                    @php
                        $points = $section['points'];
                        $pointCount = count($points);
                        $tWidth = 440;
                        $tHeight = 200;
                        $padL = 36;
                        $padR = 20;
                        $padT = 20;
                        $padB = 34;
                        $plotW = $tWidth - $padL - $padR;
                        $plotH = $tHeight - $padT - $padB;
                        $coords = [];
                        foreach ($points as $i => $pt) {
                            $cx = $pointCount === 1
                                ? $padL + ($plotW / 2)
                                : $padL + ($i / max(1, $pointCount - 1)) * $plotW;
                            $cy = $padT + $plotH - (min(550, max(0, (int) $pt['score_total'])) / 550) * $plotH;
                            $coords[] = [
                                'x' => round($cx, 1),
                                'y' => round($cy, 1),
                                'point' => $pt,
                            ];
                        }
                        $polylinePoints = implode(' ', array_map(static fn (array $c): string => $c['x'].','.$c['y'], $coords));
                    @endphp
                    <div class="rounded-xl border border-line bg-mist p-4">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="font-display text-sm font-bold text-heading">{{ $section['title'] }}</h3>
                            <span class="text-xs text-slate-muted tabular-nums">{{ $pointCount }} paket</span>
                        </div>

                        @if ($pointCount === 0)
                            <div class="mt-3 rounded-lg border border-dashed border-line bg-surface px-4 py-8 text-center text-xs text-slate-muted">
                                {{ $section['empty'] }}
                            </div>
                        @else
                            <div class="mt-3 overflow-x-auto rounded-lg border border-line bg-surface p-2">
                                <svg
                                    viewBox="0 0 {{ $tWidth }} {{ $tHeight }}"
                                    class="h-48 w-full min-w-[320px]"
                                    role="img"
                                    aria-labelledby="trend-title-{{ $section['key'] }} trend-desc-{{ $section['key'] }}"
                                >
                                    <title id="trend-title-{{ $section['key'] }}">{{ $section['title'] }}</title>
                                    <desc id="trend-desc-{{ $section['key'] }}">
                                        Grafik tren skor pengerjaan pertama untuk {{ $pointCount }} paket {{ $section['key'] === 'kedinasan' ? 'Sekolah Kedinasan' : 'CPNS' }} dengan rentang skor 0 hingga 550.
                                    </desc>

                                    {{-- Garis horizontal referensi 0, 275, 550 --}}
                                    @foreach ([0, 275, 550] as $refScore)
                                        @php
                                            $refY = round($padT + $plotH - ($refScore / 550) * $plotH, 1);
                                        @endphp
                                        <line x1="{{ $padL }}" y1="{{ $refY }}" x2="{{ $tWidth - $padR }}" y2="{{ $refY }}" class="stroke-line" stroke-width="1" stroke-dasharray="{{ $refScore === 0 ? '' : '3 3' }}"/>
                                        <text x="{{ $padL - 6 }}" y="{{ $refY + 3 }}" text-anchor="end" class="fill-slate-muted text-[10px]">{{ $refScore }}</text>
                                    @endforeach

                                    @if ($pointCount > 1)
                                        <polyline
                                            fill="none"
                                            points="{{ $polylinePoints }}"
                                            class="stroke-navy dark:stroke-yellow"
                                            stroke-width="2.5"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                        />
                                    @endif

                                    @foreach ($coords as $i => $c)
                                        @php($pt = $c['point'])
                                        <a href="{{ route($reportRouteName, $pt['attempt_id']) }}">
                                            <circle
                                                cx="{{ $c['x'] }}"
                                                cy="{{ $c['y'] }}"
                                                r="{{ $pt['attempt_id'] === $attempt->id ? 6 : 4.5 }}"
                                                class="{{ $pt['passed'] ? 'fill-emerald-600 dark:fill-emerald-400' : 'fill-red-600 dark:fill-red-400' }} stroke-surface"
                                                stroke-width="2"
                                            >
                                                <title>{{ $pt['package_name'] }} ({{ $pt['finished_label'] }}): Skor {{ $pt['score_total'] }} ({{ $pt['passed'] ? 'LULUS' : 'TIDAK LULUS' }})</title>
                                            </circle>
                                            <text
                                                x="{{ $c['x'] }}"
                                                y="{{ max(12, $c['y'] - 9) }}"
                                                text-anchor="middle"
                                                class="fill-heading text-[10px] font-bold"
                                            >
                                                {{ $pt['score_total'] }}
                                            </text>
                                            <text
                                                x="{{ $c['x'] }}"
                                                y="{{ $tHeight - 10 }}"
                                                text-anchor="middle"
                                                class="fill-slate-muted text-[9px]"
                                            >
                                                #{{ $i + 1 }}
                                            </text>
                                        </a>
                                    @endforeach
                                </svg>
                            </div>

                            {{-- Alternatif Teks Tabel Tren Skor --}}
                            <div class="mt-3 overflow-x-auto rounded-lg border border-line bg-surface">
                                <table class="w-full border-collapse text-left text-xs tabular-nums">
                                    <thead>
                                        <tr class="border-b border-line bg-cream font-bold text-heading">
                                            <th class="px-3 py-2">Paket</th>
                                            <th class="px-2 py-2 text-right">TWK</th>
                                            <th class="px-2 py-2 text-right">TIU</th>
                                            <th class="px-2 py-2 text-right">TKP</th>
                                            <th class="px-2 py-2 text-right">Total</th>
                                            <th class="px-3 py-2 text-right">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-line">
                                        @foreach ($points as $i => $pt)
                                            <tr class="{{ $pt['attempt_id'] === $attempt->id ? 'bg-ice/60' : '' }}">
                                                <td class="px-3 py-2">
                                                    <a href="{{ route($reportRouteName, $pt['attempt_id']) }}" class="font-semibold text-heading hover:underline">
                                                        #{{ $i + 1 }} {{ $pt['package_name'] }}
                                                    </a>
                                                    <div class="text-[11px] text-slate-muted">{{ $pt['finished_label'] }}</div>
                                                </td>
                                                <td class="px-2 py-2 text-right text-slate-body">{{ $pt['score_twk'] }}</td>
                                                <td class="px-2 py-2 text-right text-slate-body">{{ $pt['score_tiu'] }}</td>
                                                <td class="px-2 py-2 text-right text-slate-body">{{ $pt['score_tkp'] }}</td>
                                                <td class="px-2 py-2 text-right font-bold text-heading">{{ $pt['score_total'] }}</td>
                                                <td class="px-3 py-2 text-right">
                                                    <span class="font-bold {{ $pt['passed'] ? 'text-status-success-fg' : 'text-status-error-fg' }}">
                                                        {{ $pt['passed'] ? 'LULUS' : 'TIDAK' }}
                                                    </span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const root = document.querySelector('[data-timing-chart-root]');
                if (!root) return;

                const buttons = Array.from(root.querySelectorAll('[data-timing-filter]'));
                const bars = Array.from(root.querySelectorAll('[data-timing-item]'));
                const cells = Array.from(root.querySelectorAll('[data-timing-cell]'));

                const applyFilter = (selected) => {
                    buttons.forEach((btn) => {
                        const isActive = btn.dataset.timingFilter === selected;
                        btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                        btn.className = isActive
                            ? 'inline-flex min-h-9 items-center rounded-lg border px-3 py-1 text-xs font-semibold transition-colors border-navy bg-navy text-white dark:border-yellow dark:bg-yellow dark:text-navy'
                            : 'inline-flex min-h-9 items-center rounded-lg border px-3 py-1 text-xs font-semibold transition-colors border-line bg-mist text-heading hover:bg-ice';
                    });

                    bars.forEach((el) => {
                        const matches = selected === 'all' || el.dataset.timingItem === selected;
                        el.style.opacity = matches ? '1' : '0.16';
                    });

                    cells.forEach((el) => {
                        const matches = selected === 'all' || el.dataset.timingCell === selected;
                        el.classList.toggle('hidden', !matches);
                    });
                };

                buttons.forEach((btn) => {
                    btn.addEventListener('click', () => applyFilter(btn.dataset.timingFilter || 'all'));
                });
            });
        </script>
    @endpush
