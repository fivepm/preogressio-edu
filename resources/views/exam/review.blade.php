@php
    $brand = config('landing.brand');
    $packageName = (string) ($pkgSnapshot['name'] ?? $attempt->package?->name ?? 'Try Out SKD');
    $meta = [
        'title' => 'Pembahasan Pengerjaan #'.$attempt->number.' | '.$brand['name'],
        'description' => 'Pembahasan lengkap TWK, TIU, TKP dan KEY MASTER.',
        'og_image' => $brand['logo_path'],
    ];
    $reviewPayload = [
        'items' => $reviewItems,
        'tabCounts' => $tabCounts,
    ];
@endphp

@extends('layouts.app', [
    'meta' => $meta,
    'brand' => $brand,
])

@push('head')
    @vite(['resources/css/exam.css', 'resources/js/exam.js'])
@endpush

@section('content')
    <script type="application/json" id="exam-review-state">@json($reviewPayload)</script>

    <div
        x-data="examReview"
        class="flex min-h-svh flex-col bg-mist text-navy-ink"
    >
        {{-- Header Pembahasan Sticky --}}
        <header class="sticky top-0 z-30 border-b border-line bg-navy text-white shadow-sm dark:bg-[#071525]">
            <div class="mx-auto flex w-full max-w-7xl items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-10">
                <div class="min-w-0 flex-1">
                    <p class="truncate font-display text-sm font-bold text-white sm:text-base">
                        Pembahasan: {{ $packageName }}
                    </p>
                    <div class="mt-0.5 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs text-white/85 tabular-nums">
                        <span>Pengerjaan #{{ $attempt->number }}</span>
                        <span>|</span>
                        <span>Total <strong class="text-white">{{ $attempt->score_total }}</strong></span>
                        <span class="hidden sm:inline">(TWK {{ $attempt->score_twk }}, TIU {{ $attempt->score_tiu }}, TKP {{ $attempt->score_tkp }})</span>
                        <span class="inline-flex items-center rounded px-2 py-0.5 text-[11px] font-bold {{ $attempt->passed ? 'bg-emerald-500/20 text-emerald-200 border border-emerald-400/50' : 'bg-red-500/20 text-red-200 border border-red-400/50' }}">
                            {{ $attempt->passed ? 'LULUS' : 'TIDAK LULUS' }}
                        </span>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-2">
                    @if ($attempt->number === 1)
                        <a
                            href="{{ route('exam.report', $attempt) }}"
                            class="hidden min-h-10 items-center rounded-lg bg-yellow px-3 text-xs font-bold text-navy transition-colors hover:bg-gold-deep sm:inline-flex"
                        >
                            Report
                        </a>
                    @endif
                    <a
                        href="{{ route('exam.result', $attempt) }}"
                        class="hidden min-h-10 items-center rounded-lg border border-white/25 bg-white/10 px-3 text-xs font-semibold text-white transition-colors hover:bg-white/20 sm:inline-flex"
                    >
                        Hasil Skor
                    </a>
                    @if ($attempt->package)
                        <a
                            href="{{ route('packages.show', $attempt->package) }}"
                            class="hidden min-h-10 items-center rounded-lg border border-white/25 px-3 text-xs font-semibold text-white transition-colors hover:bg-white/10 md:inline-flex"
                        >
                            Detail Paket
                        </a>
                    @endif

                    {{-- Tombol Laci Daftar Soal di HP --}}
                    <button
                        type="button"
                        @click="openDrawer()"
                        aria-label="Buka daftar soal"
                        class="inline-flex min-h-10 items-center gap-1.5 rounded-lg border border-white/25 bg-white/10 px-3 text-xs font-semibold text-white transition-colors hover:bg-white/20 lg:hidden"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <rect x="3" y="3" width="7" height="7" rx="1"/>
                            <rect x="14" y="3" width="7" height="7" rx="1"/>
                            <rect x="3" y="14" width="7" height="7" rx="1"/>
                            <rect x="14" y="14" width="7" height="7" rx="1"/>
                        </svg>
                        <span>Daftar Soal</span>
                    </button>

                    {{-- Toggle Tema Terang / Gelap --}}
                    <button
                        type="button"
                        data-theme-toggle
                        aria-pressed="false"
                        aria-label="Aktifkan tema gelap"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-white/25 text-white transition-colors hover:bg-white/10"
                    >
                        <svg data-theme-icon="moon" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79z"/>
                        </svg>
                        <svg data-theme-icon="sun" class="hidden h-4 w-4 text-yellow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="12" cy="12" r="4"/>
                            <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41"/>
                        </svg>
                    </button>
                </div>
            </div>
        </header>

        {{-- Bar Riwayat Pengerjaan & Tautan Cepat Mobile --}}
        @if ($savedHistory->count() > 1)
            <div class="border-b border-line bg-surface">
                <div class="mx-auto flex w-full max-w-7xl flex-wrap items-center justify-between gap-2 px-4 py-2.5 text-xs sm:px-6 lg:px-10">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-semibold text-slate-muted">Riwayat tersimpan:</span>
                        @foreach ($savedHistory as $hist)
                            <a
                                href="{{ route('exam.review', $hist) }}"
                                class="inline-flex min-h-8 items-center rounded-lg border px-2.5 font-semibold tabular-nums transition-colors {{ $hist->id === $attempt->id ? 'border-navy bg-navy text-white dark:border-yellow dark:bg-yellow dark:text-navy' : 'border-line bg-mist text-heading hover:bg-ice' }}"
                            >
                                #{{ $hist->number }} ({{ $hist->score_total }})
                            </a>
                        @endforeach
                    </div>

                    <div class="flex items-center gap-3 sm:hidden">
                        <a href="{{ route('exam.result', $attempt) }}" class="font-semibold text-heading underline underline-offset-2">
                            Hasil Skor
                        </a>
                        @if ($attempt->package)
                            <a href="{{ route('packages.show', $attempt->package) }}" class="font-semibold text-heading underline underline-offset-2">
                                Detail Paket
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        {{-- Area Utama Pembahasan: Kiri 1 Soal + Pembahasan + KEY MASTER, Kanan Dropdown Materi & Grid Nomor --}}
        <main id="konten-utama" class="mx-auto w-full max-w-7xl flex-1 px-4 py-5 sm:px-6 lg:px-10 lg:py-7">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
                {{-- Kolom Kiri: Hanya 1 Soal Aktif Beserta Card Pembahasan & KEY MASTER --}}
                <section
                    x-ref="reviewStage"
                    aria-label="Detail soal dan pembahasan"
                    class="rounded-2xl border border-line bg-card p-5 shadow-xs sm:p-7 lg:col-span-8"
                >
                    <template x-if="currentItem">
                        <div>
                            {{-- Header Soal --}}
                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line pb-4">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        class="inline-flex items-center rounded-lg bg-navy px-3 py-1 font-display text-xs font-bold text-white dark:bg-yellow dark:text-navy"
                                        x-text="currentItem.subtest_label"
                                    ></span>
                                    <span
                                        class="font-display text-base font-bold text-heading tabular-nums sm:text-lg"
                                        x-text="`Soal No. ${currentItem.position}`"
                                    ></span>
                                    <span
                                        class="text-xs font-medium text-slate-muted"
                                        x-text="currentItem.sub_material_name"
                                    ></span>
                                </div>

                                <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
                                    <span
                                        class="rounded-md border border-line bg-mist px-2.5 py-1 font-semibold text-slate-body tabular-nums"
                                        x-text="`${currentItem.seconds_spent} detik`"
                                    ></span>

                                    <span
                                        x-show="currentItem.is_doubt"
                                        class="inline-flex items-center gap-1 rounded-md border border-dashed px-2.5 py-1"
                                        style="background-color: var(--cat-num-doubt-bg); border-color: var(--cat-num-doubt-border); color: var(--cat-num-doubt-fg);"
                                    >
                                        <span aria-hidden="true">?</span>
                                        <span>Ragu-ragu</span>
                                    </span>

                                    <template x-if="currentItem.is_empty">
                                        <span class="rounded-md border border-line bg-mist px-2.5 py-1 text-slate-muted">
                                            Kosong (0 poin)
                                        </span>
                                    </template>

                                    <template x-if="!currentItem.is_empty && currentItem.is_tkp">
                                        <span
                                            class="rounded-md border px-2.5 py-1 tabular-nums"
                                            :class="currentItem.earned_point === 5
                                                ? 'border-status-success-border bg-status-success-bg text-status-success-fg'
                                                : 'border-status-error-border bg-status-error-bg text-status-error-fg'"
                                            x-text="`Poin ${currentItem.earned_point} / 5`"
                                        ></span>
                                    </template>

                                    <template x-if="!currentItem.is_empty && !currentItem.is_tkp && currentItem.is_correct">
                                        <span class="rounded-md border border-status-success-border bg-status-success-bg px-2.5 py-1 text-status-success-fg">
                                            Benar (+5)
                                        </span>
                                    </template>

                                    <template x-if="!currentItem.is_empty && !currentItem.is_tkp && !currentItem.is_correct">
                                        <span class="rounded-md border border-status-error-border bg-status-error-bg px-2.5 py-1 text-status-error-fg">
                                            Salah (0)
                                        </span>
                                    </template>
                                </div>
                            </div>

                            {{-- Isi Teks dan Gambar Soal --}}
                            <div class="mt-5 space-y-4">
                                <div
                                    x-show="currentItem.body"
                                    class="exam-prose text-base leading-relaxed text-navy-ink"
                                    x-html="currentItem.body"
                                ></div>

                                <template x-if="currentItem.image_url">
                                    <div class="overflow-hidden rounded-xl border border-line bg-mist p-2">
                                        <img
                                            :src="currentItem.image_url"
                                            :alt="`Gambar soal nomor ${currentItem.position}`"
                                            class="mx-auto max-h-96 w-auto rounded-lg object-contain"
                                        >
                                    </div>
                                </template>
                            </div>

                            {{-- 5 Opsi Jawaban A-E --}}
                            <div class="mt-6 space-y-3">
                                <template x-for="opt in currentItem.options" :key="`${currentItem.question_id}-${opt.label}`">
                                    <div
                                        class="cat-option flex items-start gap-3.5 rounded-xl border p-4"
                                        :class="opt.is_correct
                                            ? 'is-correct'
                                            : (opt.is_selected ? 'is-wrong' : 'border-line bg-surface')"
                                    >
                                        <span
                                            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg font-display text-xs font-bold"
                                            :class="opt.is_selected
                                                ? 'bg-navy text-white dark:bg-yellow dark:text-navy'
                                                : 'border border-line bg-mist text-heading'"
                                            x-text="opt.label"
                                        ></span>

                                        <div class="min-w-0 flex-1 space-y-2">
                                            <div
                                                x-show="opt.body"
                                                class="exam-prose text-sm leading-relaxed text-navy-ink sm:text-base"
                                                x-html="opt.body"
                                            ></div>

                                            <template x-if="opt.image_url">
                                                <img
                                                    :src="opt.image_url"
                                                    :alt="`Gambar opsi ${opt.label} soal ${currentItem.position}`"
                                                    class="max-h-52 rounded-lg border border-line object-contain"
                                                >
                                            </template>
                                        </div>

                                        <div class="flex shrink-0 flex-col items-end gap-1 text-xs font-bold">
                                            <span
                                                x-show="opt.is_selected"
                                                class="rounded-md bg-navy px-2 py-0.5 text-white dark:bg-yellow dark:text-navy"
                                            >
                                                Jawaban Kamu
                                            </span>

                                            <template x-if="currentItem.is_tkp && opt.point_label">
                                                <span
                                                    class="rounded-md border px-2 py-0.5 tabular-nums"
                                                    :class="opt.tkp_point === 5
                                                        ? 'border-status-success-border bg-status-success-bg text-status-success-fg'
                                                        : 'border-line bg-mist text-slate-body'"
                                                    x-text="opt.point_label"
                                                ></span>
                                            </template>

                                            <template x-if="!currentItem.is_tkp && opt.is_correct">
                                                <span class="rounded-md border border-status-success-border bg-status-success-bg px-2 py-0.5 text-status-success-fg">
                                                    Kunci
                                                </span>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            {{-- Card Pembahasan Penuh Lebar (Atas-Bawah) dengan KEY MASTER di Dalamnya --}}
                            <div class="mt-6 rounded-2xl border border-line bg-mist p-5 sm:p-6">
                                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line pb-3">
                                    <h2 class="font-display text-base font-bold text-heading">
                                        Pembahasan
                                    </h2>
                                    <span
                                        x-show="correctOptionSummary(currentItem)"
                                        class="rounded-md border border-status-success-border bg-status-success-bg px-2.5 py-1 text-xs font-bold text-status-success-fg"
                                        x-text="correctOptionSummary(currentItem)"
                                    ></span>
                                </div>

                                <div class="mt-4 space-y-4">
                                    <template x-if="currentItem.explanation">
                                        <div
                                            class="exam-prose text-sm leading-relaxed text-slate-body sm:text-base"
                                            x-html="currentItem.explanation"
                                        ></div>
                                    </template>
                                    <template x-if="!currentItem.explanation">
                                        <p class="text-sm text-slate-muted">Pembahasan belum tersedia.</p>
                                    </template>

                                    <template x-if="currentItem.explanation_image_url">
                                        <div class="overflow-hidden rounded-xl border border-line bg-surface p-2">
                                            <img
                                                :src="currentItem.explanation_image_url"
                                                :alt="`Gambar pembahasan soal ${currentItem.position}`"
                                                class="mx-auto max-h-80 w-auto rounded-lg object-contain"
                                            >
                                        </div>
                                    </template>
                                </div>

                                {{-- KEY MASTER di dalam Card Pembahasan (susunan atas-bawah) --}}
                                <div class="mt-5 rounded-xl border border-gold bg-cream p-4 sm:p-5">
                                    <h3 class="font-display text-sm font-bold text-heading sm:text-base">
                                        KEY MASTER
                                    </h3>
                                    <template x-if="currentItem.key_master">
                                        <div
                                            class="exam-prose mt-2 text-sm leading-relaxed text-navy-ink sm:text-base"
                                            x-html="currentItem.key_master"
                                        ></div>
                                    </template>
                                    <template x-if="!currentItem.key_master">
                                        <p class="mt-2 text-sm text-slate-muted">KEY MASTER belum tersedia.</p>
                                    </template>
                                </div>
                            </div>

                            {{-- Navigasi Bawah Soal --}}
                            <div class="mt-7 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-5">
                                <button
                                    type="button"
                                    @click="prevQuestion()"
                                    :disabled="!hasPrev"
                                    class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg border border-line bg-surface px-4 py-2.5 text-sm font-semibold text-heading transition-colors hover:bg-mist disabled:opacity-45"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/>
                                    </svg>
                                    Sebelumnya
                                </button>

                                <span
                                    class="text-xs font-semibold text-slate-muted tabular-nums"
                                    x-text="activeFilter === 'all'
                                        ? `Soal ${currentItem.position} dari ${items.length}`
                                        : `${currentNavPosition + 1} dari ${navigableItems.length} hasil filter`"
                                ></span>

                                <button
                                    type="button"
                                    @click="nextQuestion()"
                                    :disabled="!hasNext"
                                    class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-navy px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-navy-dark disabled:opacity-45 dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                                >
                                    Soal Selanjutnya
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 18l6-6-6-6"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </template>
                </section>

                {{-- Kolom Kanan Desktop: Dropdown Materi (TWK/TIU/TKP) + Filter + Grid 5 Kolom --}}
                <aside
                    aria-label="Navigasi nomor soal pembahasan"
                    class="hidden rounded-2xl border border-line bg-card p-5 shadow-xs lg:sticky lg:top-24 lg:col-span-4 lg:flex lg:max-h-[calc(100svh-7.5rem)] lg:flex-col"
                >
                    <div class="flex items-center justify-between gap-2 border-b border-line pb-3">
                        <h2 class="font-display text-base font-bold text-heading">Daftar Soal</h2>
                        <span
                            class="text-xs font-semibold text-slate-muted tabular-nums"
                            x-text="`${filteredSubtestItems.length}/${subtestItems.length} tampil`"
                        ></span>
                    </div>

                    {{-- Dropdown Pilih Materi Subtes --}}
                    <div class="mt-3.5">
                        <label for="review-subtest-select" class="mb-1.5 block text-xs font-semibold text-slate-muted">
                            Pilih Materi Subtes
                        </label>
                        <select
                            id="review-subtest-select"
                            :value="activeSubtest"
                            @change="onSubtestChange($event.target.value)"
                            class="min-h-11 w-full rounded-xl border border-line bg-surface px-3.5 py-2 text-sm font-semibold text-heading transition-colors focus:border-navy focus:outline-none dark:focus:border-yellow"
                        >
                            <option value="twk">TWK - No. 1-30 ({{ $tabCounts['twk']['all'] }} soal)</option>
                            <option value="tiu">TIU - No. 31-65 ({{ $tabCounts['tiu']['all'] }} soal)</option>
                            <option value="tkp">TKP - No. 66-110 ({{ $tabCounts['tkp']['all'] }} soal)</option>
                        </select>
                    </div>

                    {{-- Filter Status Kompak --}}
                    <div class="mt-3 grid grid-cols-2 gap-2" aria-label="Filter status soal">
                        @foreach ([
                            'all' => ['label' => 'Semua', 'tkp_label' => 'Semua'],
                            'wrong' => ['label' => 'Salah', 'tkp_label' => 'Salah (<5)'],
                            'doubt' => ['label' => 'Ragu-ragu', 'tkp_label' => 'Ragu-ragu'],
                            'empty' => ['label' => 'Kosong', 'tkp_label' => 'Kosong'],
                        ] as $filterKey => $meta)
                            <button
                                type="button"
                                @click="setFilter('{{ $filterKey }}')"
                                :aria-pressed="String(activeFilter === '{{ $filterKey }}')"
                                class="inline-flex min-h-9 items-center justify-between gap-1.5 rounded-lg border px-2.5 py-1.5 text-xs font-semibold transition-colors"
                                :class="activeFilter === '{{ $filterKey }}'
                                    ? 'border-navy bg-navy text-white dark:border-yellow dark:bg-yellow dark:text-navy'
                                    : 'border-line bg-surface text-heading hover:bg-mist'"
                            >
                                <span x-text="activeSubtest === 'tkp' ? '{{ $meta['tkp_label'] }}' : '{{ $meta['label'] }}'">
                                    {{ $meta['label'] }}
                                </span>
                                <span
                                    class="rounded px-1.5 py-0.5 text-[11px] tabular-nums"
                                    :class="activeFilter === '{{ $filterKey }}' ? 'bg-white/20 text-current dark:bg-navy/15' : 'bg-mist text-slate-muted'"
                                    x-text="filterCount('{{ $filterKey }}')"
                                >
                                    {{ $tabCounts['twk'][$filterKey] }}
                                </span>
                            </button>
                        @endforeach
                    </div>

                    {{-- Legenda Status Non-Warna --}}
                    <div class="mt-3 grid grid-cols-2 gap-x-2 gap-y-1.5 border-y border-line py-2.5 text-[11px] text-slate-body">
                        <div class="flex items-center gap-1.5">
                            <span class="inline-flex h-4 w-4 items-center justify-center rounded border text-[9px] font-bold" style="background-color: var(--cat-num-answered-bg); border-color: var(--cat-num-answered-border); color: var(--cat-num-answered-fg);">✓</span>
                            <span x-text="activeSubtest === 'tkp' ? 'Poin 5' : 'Benar'">Benar</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="inline-flex h-4 w-4 items-center justify-center rounded border text-[9px] font-bold" style="background-color: var(--status-error-bg); border-color: var(--status-error-border); color: var(--status-error-fg);" x-text="activeSubtest === 'tkp' ? '4' : '✕'">✕</span>
                            <span x-text="activeSubtest === 'tkp' ? 'Poin 1-4' : 'Salah'">Salah</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="inline-flex h-4 w-4 items-center justify-center rounded border-2 border-dashed text-[9px] font-bold" style="background-color: var(--cat-num-doubt-bg); border-color: var(--cat-num-doubt-border); color: var(--cat-num-doubt-fg);">?</span>
                            <span>Ragu-ragu</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="inline-flex h-4 w-4 items-center justify-center rounded border-2 text-[9px] font-bold" style="background-color: var(--cat-num-current-bg); border-color: var(--cat-num-current-border); color: var(--cat-num-current-fg);">•</span>
                            <span>Dibuka</span>
                        </div>
                    </div>

                    {{-- Grid 5 Kolom Sesuai Materi Dropdown --}}
                    <div class="mt-3.5 flex-1 overflow-y-auto pr-1">
                        <template x-if="filteredSubtestItems.length > 0">
                            <div class="grid grid-cols-5 gap-2">
                                <template x-for="item in filteredSubtestItems" :key="`nav-${item.question_id}`">
                                    <button
                                        type="button"
                                        class="cat-num-btn"
                                        :data-state="itemState(item)"
                                        :data-doubt="String(item.is_doubt)"
                                        :data-current="String(currentIndex === item.index)"
                                        :aria-current="currentIndex === item.index ? 'step' : false"
                                        :aria-label="itemAriaLabel(item)"
                                        @click="goTo(item.index)"
                                    >
                                        <span
                                            class="cat-num-doubt-marker"
                                            aria-hidden="true"
                                            x-show="item.is_doubt"
                                        >?</span>
                                        <span x-text="item.position"></span>
                                        <span
                                            class="cat-num-marker"
                                            aria-hidden="true"
                                            x-show="!item.is_empty"
                                            x-text="itemMarker(item)"
                                        ></span>
                                    </button>
                                </template>
                            </div>
                        </template>

                        <template x-if="filteredSubtestItems.length === 0">
                            <div class="rounded-xl border border-line bg-mist p-4 text-center text-xs text-slate-body">
                                <p>Tidak ada soal yang cocok dengan filter ini pada materi yang dipilih.</p>
                                <button
                                    type="button"
                                    @click="setFilter('all')"
                                    class="mt-3 inline-flex min-h-9 items-center rounded-lg border border-line bg-surface px-3 text-xs font-semibold text-heading hover:bg-ice"
                                >
                                    Tampilkan Semua
                                </button>
                            </div>
                        </template>
                    </div>
                </aside>
            </div>
        </main>

        {{-- Laci Daftar Soal untuk HP (<dialog> native) --}}
        <dialog
            x-ref="drawerDialog"
            closedby="any"
            aria-labelledby="drawer-review-title"
            class="exam-drawer"
        >
            <div class="flex items-center justify-between gap-3 border-b border-line bg-navy px-4 py-3.5 text-white dark:bg-[#071525]">
                <div>
                    <h1 id="drawer-review-title" class="font-display text-base font-bold text-white">
                        Daftar Soal
                    </h1>
                    <p
                        class="text-xs text-white/80 tabular-nums"
                        x-text="`${filteredSubtestItems.length}/${subtestItems.length} soal tampil`"
                    ></p>
                </div>
                <button
                    type="button"
                    autofocus
                    @click="closeDrawer()"
                    aria-label="Tutup daftar soal"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-white/25 text-white hover:bg-white/10"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="space-y-3 border-b border-line bg-mist p-4">
                <div>
                    <label for="drawer-review-subtest-select" class="mb-1.5 block text-xs font-semibold text-slate-muted">
                        Pilih Materi Subtes
                    </label>
                    <select
                        id="drawer-review-subtest-select"
                        :value="activeSubtest"
                        @change="onSubtestChange($event.target.value)"
                        class="min-h-11 w-full rounded-xl border border-line bg-surface px-3.5 py-2 text-sm font-semibold text-heading"
                    >
                        <option value="twk">TWK - No. 1-30 ({{ $tabCounts['twk']['all'] }} soal)</option>
                        <option value="tiu">TIU - No. 31-65 ({{ $tabCounts['tiu']['all'] }} soal)</option>
                        <option value="tkp">TKP - No. 66-110 ({{ $tabCounts['tkp']['all'] }} soal)</option>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    @foreach ([
                        'all' => ['label' => 'Semua', 'tkp_label' => 'Semua'],
                        'wrong' => ['label' => 'Salah', 'tkp_label' => 'Salah (<5)'],
                        'doubt' => ['label' => 'Ragu-ragu', 'tkp_label' => 'Ragu-ragu'],
                        'empty' => ['label' => 'Kosong', 'tkp_label' => 'Kosong'],
                    ] as $filterKey => $meta)
                        <button
                            type="button"
                            @click="setFilter('{{ $filterKey }}')"
                            :aria-pressed="String(activeFilter === '{{ $filterKey }}')"
                            class="inline-flex min-h-9 items-center justify-between gap-1.5 rounded-lg border px-2.5 py-1.5 text-xs font-semibold transition-colors"
                            :class="activeFilter === '{{ $filterKey }}'
                                ? 'border-navy bg-navy text-white dark:border-yellow dark:bg-yellow dark:text-navy'
                                : 'border-line bg-surface text-heading hover:bg-ice'"
                        >
                            <span x-text="activeSubtest === 'tkp' ? '{{ $meta['tkp_label'] }}' : '{{ $meta['label'] }}'">
                                {{ $meta['label'] }}
                            </span>
                            <span
                                class="rounded px-1.5 py-0.5 text-[11px] tabular-nums"
                                :class="activeFilter === '{{ $filterKey }}' ? 'bg-white/20 text-current dark:bg-navy/15' : 'bg-mist text-slate-muted'"
                                x-text="filterCount('{{ $filterKey }}')"
                            >
                                {{ $tabCounts['twk'][$filterKey] }}
                            </span>
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="flex-1 overflow-y-auto p-4">
                <template x-if="filteredSubtestItems.length > 0">
                    <div class="grid grid-cols-5 gap-2">
                        <template x-for="item in filteredSubtestItems" :key="`drawer-nav-${item.question_id}`">
                            <button
                                type="button"
                                class="cat-num-btn"
                                :data-state="itemState(item)"
                                :data-doubt="String(item.is_doubt)"
                                :data-current="String(currentIndex === item.index)"
                                :aria-current="currentIndex === item.index ? 'step' : false"
                                :aria-label="itemAriaLabel(item)"
                                @click="goTo(item.index)"
                            >
                                <span
                                    class="cat-num-doubt-marker"
                                    aria-hidden="true"
                                    x-show="item.is_doubt"
                                >?</span>
                                <span x-text="item.position"></span>
                                <span
                                    class="cat-num-marker"
                                    aria-hidden="true"
                                    x-show="!item.is_empty"
                                    x-text="itemMarker(item)"
                                ></span>
                            </button>
                        </template>
                    </div>
                </template>

                <template x-if="filteredSubtestItems.length === 0">
                    <div class="rounded-xl border border-line bg-mist p-4 text-center text-xs text-slate-body">
                        <p>Tidak ada soal yang cocok dengan filter ini pada materi yang dipilih.</p>
                        <button
                            type="button"
                            @click="setFilter('all')"
                            class="mt-3 inline-flex min-h-9 items-center rounded-lg border border-line bg-surface px-3 text-xs font-semibold text-heading"
                        >
                            Tampilkan Semua
                        </button>
                    </div>
                </template>
            </div>
        </dialog>
    </div>
@endsection
