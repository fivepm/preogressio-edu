<x-user.layout
    title="Hasil Pengerjaan #{{ $attempt->number }}"
    description="Ringkasan perolehan skor SKD dan status kelulusan ambang batas."
    active="packages"
    max-width="max-w-4xl"
>
    @php
        $packageName = (string) ($pkgSnapshot['name'] ?? $attempt->package?->name ?? 'Try Out SKD');
        $elapsedMinutes = intdiv($elapsedSeconds, 60);
        $elapsedRemainder = $elapsedSeconds % 60;
    @endphp

    <div class="space-y-6">
        @if (session('status'))
            <x-auth.alert type="success">
                {{ session('status') }}
            </x-auth.alert>
        @endif

        <x-auth.card
            title="{{ $packageName }}"
            subtitle="Pengerjaan #{{ $attempt->number }} | Selesai {{ $attempt->finished_at?->translatedFormat('d M Y H:i') }}"
        >
            {{-- Ringkasan Skor Total & Status Kelulusan --}}
            <div class="rounded-2xl border {{ $attempt->passed ? 'border-status-success-border bg-status-success-bg' : 'border-status-error-border bg-status-error-bg' }} p-5 sm:p-6">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-xs font-semibold {{ $attempt->passed ? 'text-status-success-fg' : 'text-status-error-fg' }}">
                            Status Kelulusan Ambang Batas
                        </p>
                        <p class="mt-1 font-display text-2xl font-bold {{ $attempt->passed ? 'text-status-success-fg' : 'text-status-error-fg' }} sm:text-3xl">
                            {{ $attempt->passed ? 'LULUS' : 'TIDAK LULUS' }}
                        </p>
                        <p class="mt-1 text-xs {{ $attempt->passed ? 'text-status-success-fg' : 'text-status-error-fg' }}">
                            {{ $attempt->passed
                                ? 'Ketiga ambang batas subtes (TWK, TIU, dan TKP) terpenuhi.'
                                : 'Status LULUS mensyaratkan ketiga ambang batas TWK, TIU, dan TKP terpenuhi.' }}
                        </p>
                    </div>

                    <div class="text-left sm:text-right">
                        <p class="text-xs font-semibold {{ $attempt->passed ? 'text-status-success-fg' : 'text-status-error-fg' }}">
                            Total Skor SKD
                        </p>
                        <p class="mt-1 font-display text-4xl font-bold text-heading tabular-nums sm:text-5xl">
                            {{ $attempt->score_total }}
                            <span class="text-base font-semibold text-slate-muted">/ 550</span>
                        </p>
                        <p class="mt-1 text-xs text-slate-muted tabular-nums">
                            Waktu pengerjaan: {{ $elapsedMinutes }} menit {{ $elapsedRemainder }} detik
                        </p>
                    </div>
                </div>
            </div>

            {{-- Rincian Per Subtes --}}
            <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
                @foreach ($breakdown as $subKey => $sub)
                    @php
                        $isSubPassed = $sub['score'] >= $sub['passing'];
                        $pct = $sub['max'] > 0 ? min(100, (int) round(($sub['score'] / $sub['max']) * 100)) : 0;
                    @endphp
                    <div class="rounded-xl border border-line bg-mist p-4">
                        <div class="flex items-center justify-between gap-2">
                            <span class="rounded-md bg-navy px-2.5 py-0.5 font-display text-xs font-bold text-white dark:bg-yellow dark:text-navy">
                                {{ $sub['label'] }}
                            </span>
                            <span class="rounded-md px-2 py-0.5 text-xs font-bold {{ $isSubPassed ? 'bg-status-success-bg text-status-success-fg border border-status-success-border' : 'bg-status-error-bg text-status-error-fg border border-status-error-border' }}">
                                {{ $isSubPassed ? 'Terpenuhi' : 'Belum' }}
                            </span>
                        </div>

                        <p class="mt-2 text-xs text-slate-muted">{{ $sub['name'] }}</p>

                        <div class="mt-3 flex items-baseline gap-1.5">
                            <span class="font-display text-3xl font-bold text-heading tabular-nums">
                                {{ $sub['score'] }}
                            </span>
                            <span class="text-xs text-slate-muted tabular-nums">/ {{ $sub['max'] }}</span>
                        </div>

                        <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-line">
                            <div
                                class="h-full rounded-full {{ $isSubPassed ? 'bg-emerald-600 dark:bg-emerald-400' : 'bg-red-600 dark:bg-red-400' }}"
                                style="width: {{ $pct }}%;"
                            ></div>
                        </div>

                        <div class="mt-3 space-y-1 border-t border-line pt-2.5 text-xs text-slate-body tabular-nums">
                            <div class="flex justify-between">
                                <span class="text-slate-muted">Ambang batas</span>
                                <span class="font-semibold text-navy-ink">{{ $sub['passing'] }}</span>
                            </div>
                            @if ($subKey === 'tkp')
                                <div class="flex justify-between">
                                    <span class="text-slate-muted">Poin 5 (optimal)</span>
                                    <span class="font-semibold text-status-success-fg">{{ $sub['correct'] }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-muted">Poin 1-4</span>
                                    <span class="font-semibold text-navy-ink">{{ $sub['wrong'] }}</span>
                                </div>
                            @else
                                <div class="flex justify-between">
                                    <span class="text-slate-muted">Benar</span>
                                    <span class="font-semibold text-status-success-fg">{{ $sub['correct'] }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-muted">Salah</span>
                                    <span class="font-semibold text-status-error-fg">{{ $sub['wrong'] }}</span>
                                </div>
                            @endif
                            <div class="flex justify-between">
                                <span class="text-slate-muted">Kosong</span>
                                <span class="font-semibold text-slate-muted">{{ $sub['empty'] }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Tombol Aksi --}}
            @if (! ($resultsUnlocked ?? true) && isset($akbar))
                <div class="mt-6 rounded-xl border border-gold bg-cream p-4 text-sm text-navy-ink">
                    <p class="font-semibold text-heading">Pembahasan, KEY MASTER, dan Report masih dikunci</p>
                    <p class="mt-1 text-xs text-slate-body">
                        Akan terbuka otomatis setelah jadwal Try Out Akbar selesai pada
                        <strong class="tabular-nums">{{ $akbar->ends_at->copy()->timezone(config('progressio.display_timezone', 'Asia/Jakarta'))->translatedFormat('d M Y, H:i') }} WIB</strong>.
                    </p>
                </div>
            @endif

            <div class="mt-6 flex flex-wrap items-center gap-3 border-t border-line pt-5">
                @if (($resultsUnlocked ?? true) && $attempt->number === 1)
                    <a
                        href="{{ route('exam.report', $attempt) }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg bg-navy px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                    >
                        Lihat Report dan Statistik
                    </a>
                @endif

                @if ($resultsUnlocked ?? true)
                    <a
                        href="{{ route('exam.review', $attempt) }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg {{ $attempt->number === 1 ? 'border border-line bg-mist text-heading hover:bg-ice' : 'bg-navy text-white hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep' }} px-5 py-2.5 text-sm font-semibold transition-colors"
                    >
                        Lihat Pembahasan dan KEY MASTER
                    </a>
                @endif

                @if (isset($akbar) && $akbar !== null && \Illuminate\Support\Facades\Route::has('akbar.show'))
                    <a
                        href="{{ route('akbar.show', $akbar) }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border border-line bg-surface px-5 py-2.5 text-sm font-semibold text-heading transition-colors hover:bg-mist"
                    >
                        Kembali ke Try Out Akbar
                    </a>
                @elseif ($attempt->package)
                    <a
                        href="{{ route('packages.show', $attempt->package) }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border border-line bg-surface px-5 py-2.5 text-sm font-semibold text-heading transition-colors hover:bg-mist"
                    >
                        Kembali ke Detail Paket
                    </a>
                @endif
            </div>
        </x-auth.card>
    </div>

    @push('scripts')
        <script>
            try {
                window.localStorage.removeItem('progressio_exam_queue_{{ $attempt->id }}');
                window.localStorage.removeItem('progressio_exam_seq_{{ $attempt->id }}');
            } catch (e) {}
        </script>
    @endpush
</x-user.layout>
