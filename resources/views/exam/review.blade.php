<x-auth.layout
    title="Pembahasan Pengerjaan #{{ $attempt->number }}"
    description="Pembahasan lengkap TWK, TIU, TKP dan KEY MASTER."
    max-width="max-w-5xl"
>
    @push('head')
        @vite(['resources/css/exam.css', 'resources/js/exam.js'])
    @endpush

    <x-slot:headerActions>
        <a
            href="{{ route('exam.result', $attempt) }}"
            class="inline-flex min-h-11 items-center rounded-lg border border-line px-3.5 text-sm font-semibold text-heading transition-colors hover:bg-mist"
        >
            Hasil Skor
        </a>
        @if ($attempt->package)
            <a
                href="{{ route('packages.show', $attempt->package) }}"
                class="inline-flex min-h-11 items-center rounded-lg border border-line px-3.5 text-sm font-semibold text-heading transition-colors hover:bg-mist"
            >
                Detail Paket
            </a>
        @endif
    </x-slot:headerActions>

    @php
        $packageName = (string) ($pkgSnapshot['name'] ?? $attempt->package?->name ?? 'Try Out SKD');
    @endphp

    <div
        x-data="examReview"
        class="space-y-6"
    >
        {{-- Ringkasan Header Pembahasan --}}
        <x-auth.card
            title="Pembahasan: {{ $packageName }}"
            subtitle="Pengerjaan #{{ $attempt->number }} | Total Skor {{ $attempt->score_total }} ({{ $attempt->passed ? 'LULUS' : 'TIDAK LULUS' }})"
        >
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex flex-wrap items-center gap-3 text-xs sm:text-sm tabular-nums">
                    <span class="rounded-lg border border-line bg-mist px-3 py-1.5 font-semibold text-navy-ink">
                        TWK: <strong>{{ $attempt->score_twk }}</strong>
                    </span>
                    <span class="rounded-lg border border-line bg-mist px-3 py-1.5 font-semibold text-navy-ink">
                        TIU: <strong>{{ $attempt->score_tiu }}</strong>
                    </span>
                    <span class="rounded-lg border border-line bg-mist px-3 py-1.5 font-semibold text-navy-ink">
                        TKP: <strong>{{ $attempt->score_tkp }}</strong>
                    </span>
                    <span class="rounded-lg border px-3 py-1.5 font-bold {{ $attempt->passed ? 'border-status-success-border bg-status-success-bg text-status-success-fg' : 'border-status-error-border bg-status-error-bg text-status-error-fg' }}">
                        {{ $attempt->passed ? 'LULUS' : 'TIDAK LULUS' }}
                    </span>
                </div>

                @if ($savedHistory->count() > 1)
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="font-semibold text-slate-muted">Riwayat tersimpan:</span>
                        @foreach ($savedHistory as $hist)
                            <a
                                href="{{ route('exam.review', $hist) }}"
                                class="inline-flex min-h-9 items-center rounded-lg border px-3 font-semibold tabular-nums transition-colors {{ $hist->id === $attempt->id ? 'border-navy bg-navy text-white dark:border-yellow dark:bg-yellow dark:text-navy' : 'border-line bg-surface text-heading hover:bg-mist' }}"
                            >
                                #{{ $hist->number }} ({{ $hist->score_total }})
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Tab Subtes TWK / TIU / TKP (single row, indikator garis bawah non-warna) --}}
            <div
                role="tablist"
                aria-label="Subtes pembahasan"
                class="mt-6 flex items-center gap-2 overflow-x-auto border-b border-line"
            >
                @foreach ([
                    'twk' => 'TWK (1-30)',
                    'tiu' => 'TIU (31-65)',
                    'tkp' => 'TKP (66-110)',
                ] as $subKey => $subLabel)
                    <button
                        type="button"
                        role="tab"
                        id="tab-{{ $subKey }}"
                        :aria-selected="String(activeSubtest === '{{ $subKey }}')"
                        @click="setSubtest('{{ $subKey }}')"
                        class="review-tab inline-flex min-h-11 items-center gap-2 px-4 py-2.5 text-sm font-bold transition-colors"
                        :class="activeSubtest === '{{ $subKey }}' ? 'text-heading' : 'text-slate-muted hover:text-navy-ink'"
                    >
                        <span>{{ $subLabel }}</span>
                        <span class="rounded-md bg-mist px-2 py-0.5 text-xs font-semibold text-slate-body tabular-nums">
                            {{ $tabCounts[$subKey]['all'] }}
                        </span>
                    </button>
                @endforeach
            </div>

            {{-- Filter: Semua / Salah / Ragu-ragu / Kosong --}}
            <div class="mt-4 flex flex-wrap items-center gap-2" aria-label="Filter pembahasan">
                @foreach ([
                    'all' => ['label' => 'Semua', 'tkp_label' => 'Semua'],
                    'wrong' => ['label' => 'Salah', 'tkp_label' => 'Salah (Poin < 5)'],
                    'doubt' => ['label' => 'Ragu-ragu', 'tkp_label' => 'Ragu-ragu'],
                    'empty' => ['label' => 'Kosong', 'tkp_label' => 'Kosong'],
                ] as $filterKey => $meta)
                    <button
                        type="button"
                        @click="setFilter('{{ $filterKey }}')"
                        :aria-pressed="String(activeFilter === '{{ $filterKey }}')"
                        class="inline-flex min-h-10 items-center gap-1.5 rounded-lg border px-3.5 py-1.5 text-xs font-semibold transition-colors sm:text-sm"
                        :class="activeFilter === '{{ $filterKey }}'
                            ? 'border-navy bg-navy text-white dark:border-yellow dark:bg-yellow dark:text-navy'
                            : 'border-line bg-surface text-heading hover:bg-mist'"
                    >
                        <span x-text="activeSubtest === 'tkp' ? '{{ $meta['tkp_label'] }}' : '{{ $meta['label'] }}'">
                            {{ $meta['label'] }}
                        </span>
                        <span
                            class="rounded px-1.5 py-0.5 text-xs tabular-nums"
                            :class="activeFilter === '{{ $filterKey }}' ? 'bg-white/20 text-current dark:bg-navy/15' : 'bg-mist text-slate-muted'"
                            x-text="({{ \Illuminate\Support\Js::from($tabCounts) }})[activeSubtest]?.['{{ $filterKey }}'] ?? 0"
                        >
                            {{ $tabCounts['twk'][$filterKey] }}
                        </span>
                    </button>
                @endforeach
            </div>
        </x-auth.card>

        {{-- Daftar Kartu Pembahasan Soal --}}
        <div role="tabpanel" class="space-y-5">
            @foreach ($reviewItems as $item)
                <article
                    x-show="matchesItem('{{ $item['subtest'] }}', {{ $item['is_wrong'] ? 'true' : 'false' }}, {{ $item['is_doubt'] ? 'true' : 'false' }}, {{ $item['is_empty'] ? 'true' : 'false' }})"
                    @if ($item['subtest'] !== 'twk') style="display: none;" @endif
                    class="rounded-2xl border border-line bg-card p-5 shadow-xs sm:p-7"
                >
                    {{-- Header Nomor & Status --}}
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line pb-3.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center rounded-lg bg-navy px-2.5 py-1 font-display text-xs font-bold text-white dark:bg-yellow dark:text-navy">
                                {{ $item['subtest_label'] }}
                            </span>
                            <span class="font-display text-base font-bold text-heading tabular-nums">
                                Soal No. {{ $item['position'] }}
                            </span>
                            <span class="text-xs font-medium text-slate-muted">
                                {{ $item['sub_material_name'] }}
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
                            <span class="rounded-md border border-line bg-mist px-2.5 py-1 font-semibold text-slate-body tabular-nums">
                                {{ $item['seconds_spent'] }} detik
                            </span>

                            @if ($item['is_doubt'])
                                <span
                                    class="rounded-md border border-dashed px-2.5 py-1"
                                    style="background-color: var(--cat-num-doubt-bg); border-color: var(--cat-num-doubt-border); color: var(--cat-num-doubt-fg);"
                                >
                                    ? Ragu-ragu
                                </span>
                            @endif

                            @if ($item['is_empty'])
                                <span class="rounded-md border border-line bg-mist px-2.5 py-1 text-slate-muted">
                                    Kosong (0 poin)
                                </span>
                            @elseif ($item['is_tkp'])
                                <span class="rounded-md border px-2.5 py-1 tabular-nums {{ $item['earned_point'] === 5 ? 'border-status-success-border bg-status-success-bg text-status-success-fg' : 'border-status-error-border bg-status-error-bg text-status-error-fg' }}">
                                    Poin {{ $item['earned_point'] }} / 5
                                </span>
                            @elseif ($item['is_correct'])
                                <span class="rounded-md border border-status-success-border bg-status-success-bg px-2.5 py-1 text-status-success-fg">
                                    Benar (+5)
                                </span>
                            @else
                                <span class="rounded-md border border-status-error-border bg-status-error-bg px-2.5 py-1 text-status-error-fg">
                                    Salah (0)
                                </span>
                            @endif
                        </div>
                    </div>

                    {{-- Teks & Gambar Soal --}}
                    <div class="mt-4 space-y-4">
                        @if ($item['body'])
                            <div class="exam-prose text-base leading-relaxed text-navy-ink">
                                {!! $item['body'] !!}
                            </div>
                        @endif

                        @if ($item['image_url'])
                            <div class="overflow-hidden rounded-xl border border-line bg-mist p-2">
                                <img
                                    src="{{ $item['image_url'] }}"
                                    alt="Gambar soal nomor {{ $item['position'] }}"
                                    loading="lazy"
                                    class="mx-auto max-h-80 w-auto rounded-lg object-contain"
                                >
                            </div>
                        @endif
                    </div>

                    {{-- Opsi A-E beserta Jawaban Peserta & Kunci / Poin TKP --}}
                    <div class="mt-5 space-y-2.5">
                        @foreach ($item['options'] as $opt)
                            @php
                                $rowClass = 'border-line bg-surface';
                                if ($opt['is_correct']) {
                                    $rowClass = 'is-correct';
                                } elseif ($opt['is_selected'] && ! $opt['is_correct']) {
                                    $rowClass = 'is-wrong';
                                }
                            @endphp
                            <div class="cat-option flex items-start gap-3 rounded-xl border p-3.5 sm:p-4 {{ $rowClass }}">
                                <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg font-display text-xs font-bold {{ $opt['is_selected'] ? 'bg-navy text-white dark:bg-yellow dark:text-navy' : 'border border-line bg-mist text-heading' }}">
                                    {{ $opt['label'] }}
                                </span>

                                <div class="min-w-0 flex-1 space-y-2">
                                    @if ($opt['body'])
                                        <div class="exam-prose text-sm leading-relaxed text-navy-ink">
                                            {!! $opt['body'] !!}
                                        </div>
                                    @endif

                                    @if ($opt['image_url'])
                                        <img
                                            src="{{ $opt['image_url'] }}"
                                            alt="Gambar opsi {{ $opt['label'] }} soal {{ $item['position'] }}"
                                            loading="lazy"
                                            class="max-h-48 rounded-lg border border-line object-contain"
                                        >
                                    @endif
                                </div>

                                <div class="flex shrink-0 flex-col items-end gap-1 text-xs font-bold">
                                    @if ($opt['is_selected'])
                                        <span class="rounded-md bg-navy px-2 py-0.5 text-white dark:bg-yellow dark:text-navy">
                                            Jawaban Kamu
                                        </span>
                                    @endif

                                    @if ($item['is_tkp'] && $opt['tkp_point'] !== null)
                                        <span class="rounded-md px-2 py-0.5 tabular-nums {{ $opt['tkp_point'] === 5 ? 'bg-status-success-bg text-status-success-fg border border-status-success-border' : 'bg-mist text-slate-body border border-line' }}">
                                            Poin {{ $opt['tkp_point'] }}
                                        </span>
                                    @elseif (! $item['is_tkp'] && $opt['is_correct'])
                                        <span class="rounded-md border border-status-success-border bg-status-success-bg px-2 py-0.5 text-status-success-fg">
                                            Kunci
                                        </span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Pembahasan & KEY MASTER --}}
                    <div class="mt-6 grid grid-cols-1 gap-4 lg:grid-cols-2">
                        <div class="rounded-xl border border-line bg-mist p-4">
                            <h2 class="font-display text-sm font-bold text-heading">Pembahasan</h2>
                            @if ($item['explanation'])
                                <div class="exam-prose mt-2 text-sm leading-relaxed text-slate-body">
                                    {!! $item['explanation'] !!}
                                </div>
                            @else
                                <p class="mt-2 text-sm text-slate-muted">Pembahasan belum tersedia.</p>
                            @endif

                            @if ($item['explanation_image_url'])
                                <img
                                    src="{{ $item['explanation_image_url'] }}"
                                    alt="Gambar pembahasan soal {{ $item['position'] }}"
                                    loading="lazy"
                                    class="mt-3 max-h-60 rounded-lg border border-line object-contain"
                                >
                            @endif
                        </div>

                        <div class="rounded-xl border border-gold bg-cream p-4">
                            <h2 class="font-display text-sm font-bold text-heading">KEY MASTER</h2>
                            @if ($item['key_master'])
                                <div class="exam-prose mt-2 text-sm leading-relaxed text-navy-ink">
                                    {!! $item['key_master'] !!}
                                </div>
                            @else
                                <p class="mt-2 text-sm text-slate-muted">KEY MASTER belum tersedia.</p>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach

            {{-- Pesan kosong jika filter menghasilkan 0 item --}}
            <div
                x-show="(({{ \Illuminate\Support\Js::from($tabCounts) }})[activeSubtest]?.[activeFilter] ?? 0) === 0"
                style="display: none;"
                class="rounded-2xl border border-line bg-card p-8 text-center text-sm text-slate-body"
            >
                Tidak ada soal yang cocok dengan filter ini pada subtes yang dipilih.
            </div>
        </div>
    </div>
</x-auth.layout>
