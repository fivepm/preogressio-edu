@php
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

<x-user.layout
    title="Ujian: {{ $packageName }}"
    description="Halaman ujian CAT Progressio Edu Solutions."
    active="my-packages"
    max-width="max-w-7xl"
>
    @push('head')
        @vite(['resources/css/exam.css', 'resources/js/exam.js'])
    @endpush

    <script type="application/json" id="exam-initial-state">@json($initialPayload)</script>

    <div
        x-data="examEngine"
        class="space-y-5"
    >
        {{-- Bar Info Ujian & Timer (di dalam halaman, sticky saat scroll) --}}
        <section
            aria-label="Informasi ujian dan sisa waktu"
            class="sticky top-[68px] z-20 rounded-2xl border border-line bg-card p-4 shadow-xs sm:px-6"
        >
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="min-w-0 flex-1">
                    <h1 class="truncate font-display text-base font-bold text-heading sm:text-lg">
                        {{ $packageName }}
                    </h1>
                    <div class="mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-muted">
                        <span class="font-semibold tabular-nums">Pengerjaan #{{ $attempt->number }}</span>
                        <span
                            role="status"
                            aria-live="polite"
                            class="inline-flex items-center gap-1.5 font-semibold"
                            :class="{
                                'text-amber-700 dark:text-yellow': saveState === 'saving' || saveState === 'offline',
                                'text-status-success-fg': saveState === 'saved',
                                'text-status-error-fg': saveState === 'error',
                            }"
                        >
                            <span
                                class="inline-block h-2 w-2 rounded-full"
                                :class="{
                                    'bg-amber-500 dark:bg-yellow animate-pulse': saveState === 'saving' || saveState === 'offline',
                                    'bg-emerald-600 dark:bg-emerald-400': saveState === 'saved',
                                    'bg-red-600 dark:bg-red-400': saveState === 'error',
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
                            ? 'border-status-error-border bg-status-error-bg text-status-error-fg'
                            : 'border-navy/20 bg-navy text-white dark:border-yellow/40 dark:bg-navy-dark'"
                        aria-label="Sisa waktu ujian"
                    >
                        <svg
                            class="h-4 w-4 shrink-0"
                            :class="isTimeLow ? 'text-status-error-fg' : 'text-yellow'"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            aria-hidden="true"
                        >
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
                        class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border border-line bg-mist px-3 text-xs font-semibold text-heading transition-colors hover:bg-ice lg:hidden"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <rect x="3" y="3" width="7" height="7" rx="1"/>
                            <rect x="14" y="3" width="7" height="7" rx="1"/>
                            <rect x="3" y="14" width="7" height="7" rx="1"/>
                            <rect x="14" y="14" width="7" height="7" rx="1"/>
                        </svg>
                        <span class="tabular-nums" x-text="`${stats.answeredAll}/${stats.total}`">0/110</span>
                    </button>
                </div>
            </div>
        </section>

        {{-- Banner Peringatan Sesi Berpindah Perangkat --}}
        <div
            x-show="sessionExpired"
            x-cloak
            role="alert"
            class="rounded-2xl border border-status-error-border bg-status-error-bg px-4 py-3 text-sm text-status-error-fg"
        >
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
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
            class="rounded-2xl border border-gold bg-cream px-4 py-2.5 text-xs text-navy-ink sm:text-sm"
        >
            <div class="flex flex-wrap items-center justify-between gap-2">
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
        <div>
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
                                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border-2 px-4 py-2.5 text-sm font-bold text-navy transition-colors disabled:opacity-45"
                                    :class="currentAnswer.is_doubt
                                        ? 'border-dashed border-navy bg-gold-deep shadow-xs'
                                        : 'border-gold-deep bg-yellow hover:bg-gold-deep'"
                                >
                                    <span aria-hidden="true">?</span>
                                    <span x-text="currentAnswer.is_doubt ? 'Batal Ragu-ragu' : 'Ragu-ragu'">Ragu-ragu</span>
                                </button>

                                <button
                                    type="button"
                                    @click="nextQuestion()"
                                    :disabled="currentIndex >= questions.length - 1 || sessionExpired || isEnded"
                                    class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg px-5 py-2.5 text-sm font-semibold transition-colors disabled:opacity-45"
                                    :class="currentAnswer.option
                                        ? 'bg-emerald-700 text-white hover:bg-emerald-800 dark:bg-emerald-600 dark:text-white dark:hover:bg-emerald-500'
                                        : 'bg-navy text-white hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep'"
                                >
                                    <span x-text="currentAnswer.option ? 'Simpan & Lanjutkan' : 'Soal Selanjutnya'">Soal Selanjutnya</span>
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
                    class="hidden rounded-2xl border border-line bg-card p-5 shadow-xs lg:sticky lg:top-40 lg:col-span-4 lg:flex lg:max-h-[calc(100svh-11rem)] lg:flex-col"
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
                            <span class="inline-flex h-5 w-5 items-center justify-center rounded border text-[10px] font-bold" style="background-color: var(--cat-num-answered-bg); border-color: var(--cat-num-answered-border); color: var(--cat-num-answered-fg);">A</span>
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

                    {{-- Grid 5 Kolom Langsung Nomor 1 sampai 110 --}}
                    <div class="mt-4 flex-1 overflow-y-auto pr-1">
                        <div class="grid grid-cols-5 gap-2">
                            <template x-for="(item, idx) in questions" :key="item.question_id">
                                <button
                                    type="button"
                                    class="cat-num-btn"
                                    :data-state="questionState(item.question_id)"
                                    :data-current="String(currentIndex === idx)"
                                    :aria-current="currentIndex === idx ? 'step' : false"
                                    :aria-label="questionAriaLabel(item)"
                                    @click="goTo(idx)"
                                >
                                    <span x-text="item.position"></span>
                                    <span
                                        class="cat-num-marker"
                                        aria-hidden="true"
                                        x-show="Boolean(answers[item.question_id]?.option)"
                                        x-text="answers[item.question_id]?.option || ''"
                                    ></span>
                                    <span
                                        class="cat-num-marker"
                                        aria-hidden="true"
                                        x-show="!answers[item.question_id]?.option && questionState(item.question_id) === 'doubt'"
                                    >?</span>
                                </button>
                            </template>
                        </div>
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
        </div>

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
                    <span class="inline-flex h-5 w-5 items-center justify-center rounded border text-[10px] font-bold" style="background-color: var(--cat-num-answered-bg); border-color: var(--cat-num-answered-border); color: var(--cat-num-answered-fg);">A</span>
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

            <div class="flex-1 overflow-y-auto p-4">
                <div class="grid grid-cols-5 gap-2">
                    <template x-for="(item, idx) in questions" :key="`drawer-q-${item.question_id}`">
                        <button
                            type="button"
                            class="cat-num-btn"
                            :data-state="questionState(item.question_id)"
                            :data-current="String(currentIndex === idx)"
                            :aria-current="currentIndex === idx ? 'step' : false"
                            :aria-label="questionAriaLabel(item)"
                            @click="goTo(idx)"
                        >
                            <span x-text="item.position"></span>
                            <span
                                class="cat-num-marker"
                                aria-hidden="true"
                                x-show="Boolean(answers[item.question_id]?.option)"
                                x-text="answers[item.question_id]?.option || ''"
                            ></span>
                            <span
                                class="cat-num-marker"
                                aria-hidden="true"
                                x-show="!answers[item.question_id]?.option && questionState(item.question_id) === 'doubt'"
                            >?</span>
                        </button>
                    </template>
                </div>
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
</x-user.layout>
