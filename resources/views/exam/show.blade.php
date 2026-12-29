@php
    $brand = config('landing.brand');
    $meta = [
        'title' => 'Ujian: '.$packageName.' | '.$brand['name'],
        'description' => 'Halaman ujian CAT Progressio Edu Solutions.',
        'og_image' => $brand['logo_path'],
    ];
    $initialPayload = [
        'attemptId' => $attempt->id,
        'packageName' => $packageName,
        'attemptNumber' => $attempt->number,
        'questions' => $questions,
        'answers' => $answers,
        'initialIndex' => $initialIndex,
        'remainingSeconds' => $remainingSeconds,
        'maxSeq' => $maxSeq,
        'heartbeatIntervalSeconds' => (int) config('progressio.exam.heartbeat_interval_seconds', 15),
        'saveUrl' => \Illuminate\Support\Facades\Route::has('exam.answer') ? route('exam.answer', $attempt) : null,
        'activityUrl' => \Illuminate\Support\Facades\Route::has('exam.activity') ? route('exam.activity', $attempt) : null,
        'finishUrl' => \Illuminate\Support\Facades\Route::has('exam.finish') ? route('exam.finish', $attempt) : null,
        'resultUrl' => route('exam.result', $attempt),
        'loginUrl' => route('login'),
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
    <script type="application/json" id="exam-initial-state">@json($initialPayload)</script>

    <div
        x-data="examEngine"
        class="flex min-h-svh flex-col bg-mist text-navy-ink"
    >
        {{-- Header Ujian Sticky --}}
        <header class="sticky top-0 z-30 border-b border-line bg-navy text-white shadow-sm dark:bg-[#071525]">
            <div class="mx-auto flex w-full items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-10">
                <div class="min-w-0 flex-1">
                    <p class="truncate font-display text-sm font-bold text-white sm:text-base">
                        {{ $packageName }}
                    </p>
                    <div class="mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-white/80">
                        <span class="tabular-nums">Pengerjaan #{{ $attempt->number }}</span>
                        <span
                            role="status"
                            aria-live="polite"
                            class="inline-flex items-center gap-1.5 font-semibold"
                            :class="{
                                'text-yellow': saveState === 'saving' || saveState === 'offline',
                                'text-emerald-300': saveState === 'saved',
                                'text-red-300': saveState === 'error',
                            }"
                        >
                            <span
                                class="inline-block h-2 w-2 rounded-full"
                                :class="{
                                    'bg-yellow animate-pulse': saveState === 'saving' || saveState === 'offline',
                                    'bg-emerald-400': saveState === 'saved',
                                    'bg-red-400': saveState === 'error',
                                }"
                            ></span>
                            <span x-text="saveMessage">Tersimpan</span>
                        </span>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                    {{-- Timer Server --}}
                    <div
                        class="flex items-center gap-2 rounded-xl border px-3 py-1.5 sm:px-4 sm:py-2"
                        :class="isTimeLow
                            ? 'border-red-400 bg-red-950/70 text-red-100'
                            : 'border-white/20 bg-navy-dark text-white'"
                        aria-label="Sisa waktu ujian"
                    >
                        <svg class="h-4 w-4 shrink-0 text-yellow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2"/>
                        </svg>
                        <span
                            class="font-display text-base font-bold tracking-tight tabular-nums sm:text-lg"
                            x-text="formattedTime"
                        >
                            {{ gmdate('H:i:s', max(0, $remainingSeconds)) }}
                        </span>
                    </div>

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
                        <span class="tabular-nums" x-text="`${stats.answeredAll}/${stats.total}`">0/110</span>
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

        {{-- Banner Peringatan Sesi Berpindah Perangkat --}}
        <div
            x-show="sessionExpired"
            x-cloak
            role="alert"
            class="border-b border-status-error-border bg-status-error-bg px-4 py-3 text-sm text-status-error-fg"
        >
            <div class="mx-auto flex max-w-7xl flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="font-semibold" x-text="sessionMessage || 'Akunmu dipakai di perangkat lain. Jawaban dari perangkat ini tidak dapat disimpan.'"></p>
                <a
                    :href="loginUrl"
                    class="inline-flex min-h-10 shrink-0 items-center justify-center rounded-lg bg-navy px-4 text-xs font-semibold text-white dark:bg-yellow dark:text-navy"
                >
                    Masuk Kembali
                </a>
            </div>
        </div>

        {{-- Banner Offline / Gagal Simpan --}}
        <div
            x-show="!sessionExpired && (saveState === 'offline' || saveState === 'error')"
            x-cloak
            role="status"
            class="border-b border-gold bg-cream px-4 py-2.5 text-xs text-navy-ink sm:text-sm"
        >
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2">
                <p>
                    <strong x-text="saveState === 'offline' ? 'Koneksi terputus.' : 'Simpan tertunda.'"></strong>
                    Jawaban disimpan sementara di perangkat dan akan dikirim ulang berurutan saat koneksi pulih.
                </p>
                <button
                    type="button"
                    @click="flushQueue()"
                    class="inline-flex min-h-9 items-center rounded-lg border border-line bg-surface px-3 text-xs font-semibold text-heading hover:bg-mist"
                >
                    Coba simpan sekarang
                </button>
            </div>
        </div>

        {{-- Area Utama Ujian: Kiri Soal, Kanan Navigasi 1-110 --}}
        <main id="konten-utama" class="mx-auto w-full max-w-7xl flex-1 px-4 py-5 sm:px-6 lg:px-10 lg:py-7">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
                {{-- Kolom Kiri: Soal dan 5 Opsi --}}
                <section
                    x-ref="questionStage"
                    aria-label="Area soal ujian"
                    class="rounded-2xl border border-line bg-card p-5 shadow-xs sm:p-7 lg:col-span-8"
                >
                    <template x-if="currentQuestion">
                        <div>
                            {{-- Header Soal --}}
                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line pb-4">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        class="inline-flex items-center rounded-lg bg-navy px-3 py-1 font-display text-xs font-bold text-white dark:bg-yellow dark:text-navy"
                                        x-text="currentQuestion.subtest.toUpperCase()"
                                    ></span>
                                    <span
                                        class="font-display text-base font-bold text-heading tabular-nums sm:text-lg"
                                        x-text="`Soal No. ${currentQuestion.position}`"
                                    ></span>
                                    <span
                                        class="text-xs font-medium text-slate-muted"
                                        x-text="currentQuestion.sub_material_name"
                                    ></span>
                                </div>

                                <span
                                    x-show="currentAnswer.is_doubt"
                                    class="inline-flex items-center gap-1 rounded-md border border-dashed px-2.5 py-1 text-xs font-bold"
                                    style="background-color: var(--cat-num-doubt-bg); border-color: var(--cat-num-doubt-border); color: var(--cat-num-doubt-fg);"
                                >
                                    <span>?</span>
                                    <span>Ditandai Ragu-ragu</span>
                                </span>
                            </div>

                            {{-- Isi Teks dan Gambar Soal --}}
                            <div class="mt-5 space-y-4">
                                <div
                                    x-show="currentQuestion.body"
                                    class="exam-prose text-base leading-relaxed text-navy-ink"
                                    x-html="currentQuestion.body"
                                ></div>

                                <template x-if="currentQuestion.image_url">
                                    <div class="overflow-hidden rounded-xl border border-line bg-mist p-2">
                                        <img
                                            :src="currentQuestion.image_url"
                                            :alt="`Gambar soal nomor ${currentQuestion.position}`"
                                            class="mx-auto max-h-96 w-auto rounded-lg object-contain"
                                        >
                                    </div>
                                </template>
                            </div>

                            {{-- 5 Pilihan Jawaban (A-E) --}}
                            <div class="mt-6 space-y-3" role="radiogroup" :aria-label="`Pilihan jawaban soal ${currentQuestion.position}`">
                                <template x-for="opt in currentQuestion.options" :key="`${currentQuestion.question_id}-${opt.label}`">
                                    <button
                                        type="button"
                                        role="radio"
                                        :aria-checked="String(currentAnswer.option === opt.label)"
                                        :aria-pressed="String(currentAnswer.option === opt.label)"
                                        :disabled="sessionExpired || isEnded"
                                        @click="selectOption(opt.label)"
                                        class="cat-option flex w-full items-start gap-3.5 rounded-xl border border-line bg-surface p-4 text-left transition-colors hover:border-navy dark:hover:border-yellow"
                                    >
                                        <span
                                            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg font-display text-xs font-bold transition-colors"
                                            :class="currentAnswer.option === opt.label
                                                ? 'bg-navy text-white dark:bg-yellow dark:text-navy'
                                                : 'border border-line bg-mist text-heading'"
                                            x-text="opt.label"
                                        ></span>

                                        <span class="min-w-0 flex-1 space-y-2">
                                            <span
                                                x-show="opt.body"
                                                class="exam-prose block text-sm leading-relaxed text-navy-ink sm:text-base"
                                                x-html="opt.body"
                                            ></span>

                                            <template x-if="opt.image_url">
                                                <img
                                                    :src="opt.image_url"
                                                    :alt="`Gambar opsi ${opt.label}`"
                                                    class="max-h-52 rounded-lg border border-line object-contain"
                                                >
                                            </template>
                                        </span>
                                    </button>
                                </template>
                            </div>

                            {{-- Tombol Navigasi Bawah Soal --}}
                            <div class="mt-7 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-5">
                                <button
                                    type="button"
                                    @click="prevQuestion()"
                                    :disabled="currentIndex === 0 || sessionExpired || isEnded"
                                    class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg border border-line bg-surface px-4 py-2.5 text-sm font-semibold text-heading transition-colors hover:bg-mist disabled:opacity-45"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/>
                                    </svg>
                                    Sebelumnya
                                </button>

                                <button
                                    type="button"
                                    @click="toggleDoubt()"
                                    :aria-pressed="String(Boolean(currentAnswer.is_doubt))"
                                    :disabled="sessionExpired || isEnded"
                                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border-2 px-4 py-2.5 text-sm font-bold transition-colors"
                                    :style="currentAnswer.is_doubt
                                        ? 'background-color: var(--cat-num-doubt-bg); border-color: var(--cat-num-doubt-border); border-style: dashed; color: var(--cat-num-doubt-fg);'
                                        : 'background-color: var(--surface-surface, var(--surface-page)); border-color: var(--border-line); color: var(--fg-heading);'"
                                >
                                    <span aria-hidden="true">?</span>
                                    <span x-text="currentAnswer.is_doubt ? 'Batal Ragu-ragu' : 'Ragu-ragu'">Ragu-ragu</span>
                                </button>

                                <button
                                    type="button"
                                    @click="nextQuestion()"
                                    :disabled="currentIndex >= questions.length - 1 || sessionExpired || isEnded"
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

                {{-- Kolom Kanan Desktop: Daftar Soal 1-110 Grid 5 Kolom + Akhiri Ujian --}}
                <aside
                    aria-label="Navigasi daftar soal"
                    class="hidden rounded-2xl border border-line bg-card p-5 shadow-xs lg:sticky lg:top-24 lg:col-span-4 lg:flex lg:max-h-[calc(100svh-7.5rem)] lg:flex-col"
                >
                    <div class="flex items-center justify-between gap-2 border-b border-line pb-3">
                        <h2 class="font-display text-base font-bold text-heading">Daftar Soal</h2>
                        <span class="text-xs font-semibold text-slate-muted tabular-nums" x-text="`Terjawab ${stats.answeredAll}/${stats.total}`"></span>
                    </div>

                    {{-- Legenda 4 Status (Warna + Penanda Non-Warna) --}}
                    <div class="mt-3 grid grid-cols-2 gap-2 text-xs text-slate-body">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex h-5 w-5 items-center justify-center rounded border text-[10px] font-bold" style="background-color: var(--cat-num-empty-bg); border-color: var(--cat-num-empty-border); color: var(--cat-num-empty-fg);">1</span>
                            <span>Belum (<span class="tabular-nums" x-text="stats.empty"></span>)</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="inline-flex h-5 w-5 items-center justify-center rounded border text-[10px] font-bold" style="background-color: var(--cat-num-answered-bg); border-color: var(--cat-num-answered-border); color: var(--cat-num-answered-fg);">✓</span>
                            <span>Dijawab (<span class="tabular-nums" x-text="stats.answered"></span>)</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="inline-flex h-5 w-5 items-center justify-center rounded border-2 border-dashed text-[10px] font-bold" style="background-color: var(--cat-num-doubt-bg); border-color: var(--cat-num-doubt-border); color: var(--cat-num-doubt-fg);">?</span>
                            <span>Ragu (<span class="tabular-nums" x-text="stats.doubt"></span>)</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="inline-flex h-5 w-5 items-center justify-center rounded border-2 text-[10px] font-bold" style="background-color: var(--cat-num-current-bg); border-color: var(--cat-num-current-border); color: var(--cat-num-current-fg);">•</span>
                            <span>Dibuka</span>
                        </div>
                    </div>

                    {{-- Grid 5 Kolom Dikelompokkan TWK / TIU / TKP --}}
                    <div class="mt-4 flex-1 space-y-5 overflow-y-auto pr-1">
                        <template x-for="group in subtestGroups" :key="group.key">
                            <div>
                                <div class="mb-2 flex items-center justify-between text-xs font-bold text-heading">
                                    <span x-text="group.label"></span>
                                    <span class="text-slate-muted tabular-nums" x-text="`No. ${group.range}`"></span>
                                </div>
                                <div class="grid grid-cols-5 gap-2">
                                    <template x-for="item in group.items" :key="item.question_id">
                                        <button
                                            type="button"
                                            class="cat-num-btn"
                                            :data-state="questionState(item.question_id)"
                                            :data-current="String(currentIndex === item.index)"
                                            :aria-current="currentIndex === item.index ? 'step' : false"
                                            :aria-label="questionAriaLabel(item)"
                                            @click="goTo(item.index)"
                                        >
                                            <span x-text="item.position"></span>
                                            <span
                                                class="cat-num-marker"
                                                aria-hidden="true"
                                                x-show="questionState(item.question_id) === 'answered'"
                                            >✓</span>
                                            <span
                                                class="cat-num-marker"
                                                aria-hidden="true"
                                                x-show="questionState(item.question_id) === 'doubt'"
                                            >?</span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="mt-4 border-t border-line pt-4">
                        <button
                            type="button"
                            @click="openFinishDialog()"
                            :disabled="sessionExpired || isEnded || isSubmitting"
                            class="inline-flex min-h-11 w-full items-center justify-center rounded-lg border border-status-error-border bg-status-error-bg px-4 py-2.5 text-sm font-bold text-status-error-fg transition-colors hover:opacity-90 disabled:opacity-50"
                        >
                            Akhiri Ujian
                        </button>
                    </div>
                </aside>
            </div>
        </main>

        {{-- Laci Daftar Soal untuk HP (<dialog> native) --}}
        <dialog
            x-ref="drawerDialog"
            closedby="any"
            aria-labelledby="drawer-soal-title"
            class="exam-drawer"
        >
            <div class="flex items-center justify-between gap-3 border-b border-line bg-navy px-4 py-3.5 text-white dark:bg-[#071525]">
                <div>
                    <h1 id="drawer-soal-title" class="font-display text-base font-bold text-white">
                        Daftar Soal
                    </h1>
                    <p class="text-xs text-white/80 tabular-nums" x-text="`Terjawab ${stats.answeredAll} dari ${stats.total}`"></p>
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

            <div class="grid grid-cols-2 gap-2 border-b border-line bg-mist px-4 py-3 text-xs text-slate-body">
                <div class="flex items-center gap-2">
                    <span class="inline-flex h-5 w-5 items-center justify-center rounded border text-[10px] font-bold" style="background-color: var(--cat-num-empty-bg); border-color: var(--cat-num-empty-border); color: var(--cat-num-empty-fg);">1</span>
                    <span>Belum (<span class="tabular-nums" x-text="stats.empty"></span>)</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex h-5 w-5 items-center justify-center rounded border text-[10px] font-bold" style="background-color: var(--cat-num-answered-bg); border-color: var(--cat-num-answered-border); color: var(--cat-num-answered-fg);">✓</span>
                    <span>Dijawab (<span class="tabular-nums" x-text="stats.answered"></span>)</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex h-5 w-5 items-center justify-center rounded border-2 border-dashed text-[10px] font-bold" style="background-color: var(--cat-num-doubt-bg); border-color: var(--cat-num-doubt-border); color: var(--cat-num-doubt-fg);">?</span>
                    <span>Ragu (<span class="tabular-nums" x-text="stats.doubt"></span>)</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex h-5 w-5 items-center justify-center rounded border-2 text-[10px] font-bold" style="background-color: var(--cat-num-current-bg); border-color: var(--cat-num-current-border); color: var(--cat-num-current-fg);">•</span>
                    <span>Dibuka</span>
                </div>
            </div>

            <div class="flex-1 space-y-5 overflow-y-auto p-4">
                <template x-for="group in subtestGroups" :key="`drawer-${group.key}`">
                    <div>
                        <div class="mb-2 flex items-center justify-between text-xs font-bold text-heading">
                            <span x-text="group.label"></span>
                            <span class="text-slate-muted tabular-nums" x-text="`No. ${group.range}`"></span>
                        </div>
                        <div class="grid grid-cols-5 gap-2">
                            <template x-for="item in group.items" :key="`drawer-q-${item.question_id}`">
                                <button
                                    type="button"
                                    class="cat-num-btn"
                                    :data-state="questionState(item.question_id)"
                                    :data-current="String(currentIndex === item.index)"
                                    :aria-current="currentIndex === item.index ? 'step' : false"
                                    :aria-label="questionAriaLabel(item)"
                                    @click="goTo(item.index)"
                                >
                                    <span x-text="item.position"></span>
                                    <span
                                        class="cat-num-marker"
                                        aria-hidden="true"
                                        x-show="questionState(item.question_id) === 'answered'"
                                    >✓</span>
                                    <span
                                        class="cat-num-marker"
                                        aria-hidden="true"
                                        x-show="questionState(item.question_id) === 'doubt'"
                                    >?</span>
                                </button>
                            </template>
                        </div>
                    </div>
                </template>
            </div>

            <div class="border-t border-line bg-surface p-4">
                <button
                    type="button"
                    @click="closeDrawer(); openFinishDialog();"
                    :disabled="sessionExpired || isEnded || isSubmitting"
                    class="inline-flex min-h-11 w-full items-center justify-center rounded-lg border border-status-error-border bg-status-error-bg px-4 py-2.5 text-sm font-bold text-status-error-fg"
                >
                    Akhiri Ujian
                </button>
            </div>
        </dialog>

        {{-- Modal Konfirmasi Akhiri Ujian (<dialog> native) --}}
        <dialog
            x-ref="finishDialog"
            closedby="closerequest"
            aria-labelledby="finish-dialog-title"
            class="exam-dialog m-auto w-[min(28rem,calc(100vw-2rem))] rounded-2xl border border-line bg-card p-6 text-navy-ink shadow-xl"
        >
            <h1 id="finish-dialog-title" class="font-display text-lg font-bold text-heading">
                Akhiri Ujian Sekarang?
            </h1>
            <p class="mt-2 text-sm leading-relaxed text-slate-body">
                Setelah diakhiri, jawaban tidak dapat diubah lagi dan skor akan langsung dihitung oleh server.
            </p>

            <div class="mt-4 grid grid-cols-3 gap-2 rounded-xl border border-line bg-mist p-3 text-center text-xs">
                <div>
                    <p class="text-slate-muted">Dijawab</p>
                    <p class="mt-0.5 font-display text-lg font-bold text-status-success-fg tabular-nums" x-text="stats.answeredAll"></p>
                </div>
                <div>
                    <p class="text-slate-muted">Ragu-ragu</p>
                    <p class="mt-0.5 font-display text-lg font-bold tabular-nums" style="color: var(--cat-num-doubt-fg);" x-text="stats.doubt"></p>
                </div>
                <div>
                    <p class="text-slate-muted">Kosong</p>
                    <p class="mt-0.5 font-display text-lg font-bold text-status-error-fg tabular-nums" x-text="stats.total - stats.answeredAll"></p>
                </div>
            </div>

            <p x-show="queue.length > 0" class="mt-3 text-xs font-medium text-status-error-fg">
                Masih ada <span class="tabular-nums" x-text="queue.length"></span> jawaban dalam antrean lokal yang akan coba dikirim sebelum ujian ditutup.
            </p>

            <div class="mt-6 flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                <button
                    type="button"
                    autofocus
                    @click="closeFinishDialog()"
                    :disabled="isSubmitting"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg border border-line bg-surface px-4 py-2.5 text-sm font-semibold text-heading hover:bg-mist"
                >
                    Kembali ke Ujian
                </button>
                <button
                    type="button"
                    @click="submitFinish(false)"
                    :disabled="isSubmitting"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg bg-navy px-5 py-2.5 text-sm font-semibold text-white hover:bg-navy-dark disabled:opacity-60 dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                    x-text="isSubmitting ? 'Mengakhiri...' : 'Ya, Akhiri Ujian'"
                >
                    Ya, Akhiri Ujian
                </button>
            </div>
        </dialog>
    </div>
@endsection
