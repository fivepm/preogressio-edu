@props(['brand', 'hero', 'waUrl', 'waUrlBuilder'])

@php
    $cat = $hero['cat_demo'];
    $questions = $cat['questions'];
    $initialQuestion = $questions[0];
    $infoSlides = $hero['slides'];
    $cpnsSlide = $infoSlides[0] ?? null;
    $promoSlide = $infoSlides[1] ?? null;
    $tryoutSlide = $infoSlides[2] ?? null;
@endphp

<section class="relative flex min-h-[100svh] items-center overflow-hidden bg-gradient-to-br from-navy via-[#003F75] to-navy-dark pt-24 pb-12 text-white sm:pt-28 sm:pb-16 lg:pt-28 lg:pb-14 dark:from-[#040E1A] dark:via-[#071D36] dark:to-[#040E1A]">
    {{-- Aksen latar halus terinspirasi lengkungan panah dan batang progres logo Progressio --}}
    <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
        <div class="absolute -top-28 -right-24 h-[28rem] w-[28rem] rounded-full bg-gold/12 blur-3xl"></div>
        <div class="absolute -bottom-32 -left-24 h-[26rem] w-[26rem] rounded-full bg-[#1D5B90]/30 blur-3xl"></div>

        <svg
            viewBox="0 0 1440 820"
            fill="none"
            preserveAspectRatio="xMidYMid slice"
            class="h-full w-full"
        >
            {{-- Lengkungan panah naik halus di belakang hero --}}
            <path
                d="M -60 710 C 260 660, 560 540, 860 360 C 1070 235, 1240 135, 1385 72"
                stroke="#F4A93C"
                stroke-width="2"
                stroke-opacity="0.18"
            />
            <path
                d="M -40 755 C 300 700, 610 575, 910 395 C 1110 275, 1275 180, 1430 115"
                stroke="#FFFFFF"
                stroke-width="1.5"
                stroke-opacity="0.07"
            />
            <path
                d="M 1356 64 L 1392 69 L 1372 100"
                stroke="#F4A93C"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-opacity="0.2"
            />

            {{-- Siluet tipis 3 batang progres naik (motif huruf P di logo) di sudut kiri bawah --}}
            <rect x="72" y="690" width="22" height="140" rx="6" fill="#FFFFFF" fill-opacity="0.045"/>
            <rect x="108" y="645" width="22" height="185" rx="6" fill="#FFFFFF" fill-opacity="0.055"/>
            <rect x="144" y="595" width="22" height="235" rx="6" fill="#F4A93C" fill-opacity="0.07"/>

            {{-- Cincin tipis dekoratif di kanan bawah di balik area carousel --}}
            <circle cx="1290" cy="690" r="190" stroke="#FFFFFF" stroke-width="1.25" stroke-opacity="0.06"/>
            <circle cx="1290" cy="690" r="130" stroke="#F4A93C" stroke-width="1" stroke-opacity="0.1"/>
        </svg>
    </div>

    <div class="relative mx-auto grid w-full items-center gap-10 px-5 sm:px-8 lg:grid-cols-12 lg:gap-14 lg:px-12 xl:px-16">
        <div class="lg:col-span-6">
            <h1 class="text-4xl leading-[1.1] font-bold tracking-tight text-white sm:text-5xl lg:text-[3.375rem] xl:text-[3.75rem]">
                {{ $hero['title'] }}
            </h1>

            <p class="mt-5 inline-flex items-center gap-3 border-l-4 border-yellow pl-4 text-lg font-semibold text-yellow sm:text-xl">
                <span>{{ $brand['tagline'] }}</span>
            </p>

            <p class="mt-5 max-w-2xl text-base leading-relaxed text-white/90 sm:text-lg lg:text-[1.1875rem] lg:leading-relaxed">
                {{ $hero['subtitle'] }}
            </p>

            <div class="mt-9 flex flex-col gap-3.5 sm:flex-row sm:items-center">
                <a
                    href="{{ $waUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex min-h-13 items-center justify-center gap-2.5 rounded-lg bg-yellow px-7 py-3.5 text-base font-bold text-navy transition-colors hover:bg-gold-deep active:translate-y-px sm:text-[1.0625rem]"
                >
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
                    </svg>
                    <span>{{ $hero['primary_cta'] }}</span>
                </a>

                <a
                    href="#program"
                    class="inline-flex min-h-13 items-center justify-center rounded-lg border-2 border-white/75 bg-transparent px-7 py-3.5 text-base font-semibold text-white transition-colors hover:border-white hover:bg-white/10 active:translate-y-px sm:text-[1.0625rem]"
                >
                    {{ $hero['secondary_cta'] }}
                </a>
            </div>
        </div>

        <div
            class="lg:col-span-6"
            id="hero-carousel"
            role="region"
            aria-roledescription="carousel"
            aria-label="Simulasi CAT dan info terbaru Progressio"
            data-interval="6000"
        >
            <div class="relative flex items-center sm:gap-3">
                <button
                    type="button"
                    id="carousel-prev"
                    aria-label="Slide sebelumnya"
                    class="absolute top-1/2 -left-3.5 z-10 inline-flex h-9 w-9 shrink-0 -translate-y-1/2 items-center justify-center rounded-full border border-white/35 bg-navy/90 text-white shadow-md transition-colors hover:bg-navy sm:static sm:h-10 sm:w-10 sm:translate-y-0 sm:border-white/25 sm:bg-white/10 sm:shadow-none sm:hover:bg-white/20"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/>
                    </svg>
                </button>

                <div class="flex min-h-[25rem] min-w-0 flex-1 flex-col justify-center overflow-hidden">
                {{-- Slide 0: Simulasi CAT SKD (Layar Ujian CAT Putih) --}}
                <div
                    data-carousel-slide
                    data-slide-index="0"
                    role="tabpanel"
                    aria-label="Simulasi CAT SKD"
                >
                    <div
                        id="cat-demo-widget"
                        data-cat-questions='@json($questions)'
                        data-correct-key="{{ $initialQuestion['correct_key'] }}"
                        class="overflow-hidden rounded-xl border-2 border-white/15 bg-card text-navy-ink shadow-xl dark:border-line"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b-2 border-gold bg-navy-dark px-4 py-3 text-white sm:px-5">
                            <div class="flex items-center gap-2.5">
                                <span class="inline-block h-2.5 w-2.5 rounded-full bg-yellow" aria-hidden="true"></span>
                                <span class="text-sm font-semibold">{{ $cat['exam_title'] }}</span>
                            </div>
                            <div class="flex items-center gap-3 text-xs font-semibold text-white/90">
                                <span id="cat-question-badge">Soal 1 dari {{ count($questions) }} TIU</span>
                                <span class="rounded bg-white/15 px-2 py-0.5 tabular-nums">{{ $cat['time_label'] }}</span>
                            </div>
                        </div>

                        <div class="p-4 sm:p-6">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line pb-3">
                                <span id="cat-subtopic" class="text-xs font-semibold text-heading">{{ $initialQuestion['subtopic'] }}</span>
                                <span class="text-xs text-slate-muted">Coba pilih satu jawaban</span>
                            </div>

                            <p id="cat-question-text" class="mt-4 text-sm leading-relaxed font-semibold text-navy-ink sm:text-base">
                                {{ $initialQuestion['question'] }}
                            </p>

                            <div
                                id="cat-options-container"
                                class="mt-4 grid grid-cols-1 gap-2 sm:grid-cols-2"
                                role="group"
                                aria-label="Pilihan jawaban soal contoh CAT"
                            >
                                @foreach ($initialQuestion['options'] as $option)
                                    <button
                                        type="button"
                                        data-cat-option="{{ $option['key'] }}"
                                        aria-pressed="false"
                                        class="cat-option flex min-h-11 items-center gap-3 rounded-lg border border-line bg-surface px-3.5 py-2.5 text-left text-sm font-semibold text-navy-ink transition-colors hover:border-navy hover:bg-ice dark:hover:border-yellow"
                                    >
                                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-ice text-xs font-bold text-heading">
                                            {{ $option['key'] }}
                                        </span>
                                        <span data-cat-option-text>{{ $option['text'] }}</span>
                                    </button>
                                @endforeach
                            </div>

                            <div
                                id="cat-feedback"
                                aria-live="polite"
                                class="mt-4 hidden rounded-lg border p-3.5 text-sm leading-relaxed"
                            >
                                <p id="cat-feedback-status" class="font-bold"></p>
                                <p id="cat-feedback-explanation" class="mt-1 text-slate-body">{{ $initialQuestion['explanation'] }}</p>

                                <div class="mt-3 overflow-hidden rounded-lg border border-line bg-surface p-3">
                                    <div class="flex items-center gap-1.5 text-xs font-bold text-heading">
                                        <svg class="h-3.5 w-3.5 shrink-0 text-gold" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M10 2a4 4 0 0 0-4 4v2H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2h-1V6a4 4 0 0 0-4-4zm2 6V6a2 2 0 1 0-4 0v2h4z" clip-rule="evenodd"/>
                                        </svg>
                                        <span>KEY MASTER</span>
                                    </div>

                                    <div class="relative mt-2">
                                        <p
                                            class="pointer-events-none select-none text-xs leading-relaxed text-slate-body blur-[4px]"
                                            aria-hidden="true"
                                        >
                                            Trik cepat 10 detik: identifikasi pola rasio dan eliminasi tiga opsi pengecoh langsung tanpa hitung panjang agar hemat waktu di layar CAT.
                                        </p>

                                        <div class="absolute inset-0 flex items-center justify-center">
                                            <button
                                                type="button"
                                                data-open-portal-modal
                                                class="inline-flex min-h-9 items-center gap-1.5 rounded-md bg-navy px-3.5 py-1.5 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                                            >
                                                <svg class="h-3.5 w-3.5 shrink-0 text-yellow dark:text-navy" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                    <path fill-rule="evenodd" d="M10 2a4 4 0 0 0-4 4v2H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2h-1V6a4 4 0 0 0-4-4zm2 6V6a2 2 0 1 0-4 0v2h4z" clip-rule="evenodd"/>
                                                </svg>
                                                <span>Masuk untuk melihat</span>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div class="mt-2.5 flex flex-wrap items-center gap-4">
                                    <button
                                        type="button"
                                        id="cat-reset-btn"
                                        class="inline-flex min-h-9 items-center text-xs font-semibold text-heading underline underline-offset-4 hover:text-gold"
                                    >
                                        Coba jawab ulang
                                    </button>
                                    <button
                                        type="button"
                                        id="cat-next-question-btn"
                                        class="inline-flex min-h-9 items-center rounded-md bg-navy px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                                    >
                                        Soal TIU lain
                                    </button>
                                </div>
                            </div>

                            <noscript>
                                <p class="mt-4 rounded-lg bg-mist p-3 text-xs text-slate-body">
                                    Kunci jawaban: {{ $initialQuestion['correct_key'] }}. {{ $initialQuestion['explanation'] }}
                                </p>
                            </noscript>
                        </div>
                    </div>
                </div>

                {{-- Slide 1: Info CPNS Terbaru (Tanpa Kotak / Background Transparan) --}}
                @if ($cpnsSlide)
                    <div
                        data-carousel-slide
                        data-slide-index="1"
                        role="tabpanel"
                        aria-label="{{ $cpnsSlide['header_label'] }}"
                        class="hidden py-2 sm:px-2"
                    >
                        <div class="flex items-center gap-3">
                            <span class="h-0.5 w-8 bg-yellow" aria-hidden="true"></span>
                            <span class="text-sm font-bold text-yellow">{{ $cpnsSlide['header_label'] }}</span>
                        </div>

                        <h2 class="mt-3 text-2xl leading-tight font-bold text-white sm:text-3xl">
                            {{ $cpnsSlide['title'] }}
                        </h2>

                        <p class="mt-3 text-sm leading-relaxed text-white/85 sm:text-base">
                            {{ $cpnsSlide['summary'] }}
                        </p>

                        <ul class="mt-6 space-y-3 border-l-2 border-yellow/70 pl-4">
                            @foreach ($cpnsSlide['points'] as $point)
                                <li class="text-sm leading-relaxed text-white/95 sm:text-[0.9375rem]">
                                    {{ $point }}
                                </li>
                            @endforeach
                        </ul>

                        <div class="mt-7">
                            <a
                                href="{{ $waUrlBuilder($cpnsSlide['wa_message']) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex min-h-11 items-center justify-center rounded-lg border-2 border-yellow bg-yellow/10 px-5 py-2.5 text-sm font-bold text-yellow transition-colors hover:bg-yellow hover:text-navy"
                            >
                                {{ $cpnsSlide['cta_label'] }}
                            </a>
                        </div>
                    </div>
                @endif

                {{-- Slide 2: Promo Pendaftaran (Gaya Kupon / Voucher Emas Hangat) --}}
                @if ($promoSlide)
                    <div
                        data-carousel-slide
                        data-slide-index="2"
                        role="tabpanel"
                        aria-label="{{ $promoSlide['header_label'] }}"
                        class="hidden"
                    >
                        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-yellow via-[#F8B634] to-gold p-6 text-navy shadow-xl sm:p-7">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-sm font-bold text-navy">{{ $promoSlide['header_label'] }}</span>
                                <span class="rounded-md bg-navy px-2.5 py-1 text-xs font-bold text-yellow">
                                    {{ $promoSlide['tag'] }}
                                </span>
                            </div>

                            <h2 class="mt-4 text-2xl leading-tight font-bold text-navy sm:text-[1.75rem]">
                                {{ $promoSlide['title'] }}
                            </h2>

                            <p class="mt-2.5 text-sm leading-relaxed font-medium text-navy/90 sm:text-base">
                                {{ $promoSlide['summary'] }}
                            </p>

                            <div class="my-5 border-t-2 border-dashed border-navy/25"></div>

                            <ul class="space-y-2.5">
                                @foreach ($promoSlide['points'] as $point)
                                    <li class="flex items-start gap-2.5 text-sm font-semibold text-navy">
                                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-navy" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M16.704 5.29a1 1 0 0 1 .006 1.414l-7.25 7.3a1 1 0 0 1-1.42 0l-3.25-3.27a1 1 0 1 1 1.42-1.41l2.54 2.556 6.54-6.584a1 1 0 0 1 1.414-.006z" clip-rule="evenodd"/>
                                        </svg>
                                        <span>{{ $point }}</span>
                                    </li>
                                @endforeach
                            </ul>

                            <div class="mt-6">
                                <a
                                    href="{{ $waUrlBuilder($promoSlide['wa_message']) }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex min-h-11 items-center justify-center rounded-lg bg-navy px-5 py-2.5 text-sm font-bold text-white transition-colors hover:bg-navy-dark"
                                >
                                    {{ $promoSlide['cta_label'] }}
                                </a>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Slide 3: Try Out Akbar (Panggung Event Gelap Beraksen Garis Emas) --}}
                @if ($tryoutSlide)
                    <div
                        data-carousel-slide
                        data-slide-index="3"
                        role="tabpanel"
                        aria-label="{{ $tryoutSlide['header_label'] }}"
                        class="hidden"
                    >
                        <div class="rounded-2xl border border-yellow/40 bg-navy-dark/70 p-6 text-white sm:p-7">
                            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-white/15 pb-4">
                                <div>
                                    <p class="text-xs font-bold text-yellow">{{ $tryoutSlide['tag'] }}</p>
                                    <p class="mt-0.5 text-sm font-semibold text-white/90">{{ $tryoutSlide['header_label'] }}</p>
                                </div>
                                <div class="flex items-center gap-4 text-right">
                                    <div>
                                        <p class="font-display text-2xl leading-none font-bold text-yellow tabular-nums">110</p>
                                        <p class="mt-1 text-[11px] text-white/75">Soal SKD</p>
                                    </div>
                                    <div class="h-8 w-px bg-white/15" aria-hidden="true"></div>
                                    <div>
                                        <p class="font-display text-2xl leading-none font-bold text-yellow tabular-nums">100</p>
                                        <p class="mt-1 text-[11px] text-white/75">Menit CAT</p>
                                    </div>
                                </div>
                            </div>

                            <h2 class="mt-5 text-2xl leading-tight font-bold text-white sm:text-[1.625rem]">
                                {{ $tryoutSlide['title'] }}
                            </h2>

                            <p class="mt-2.5 text-sm leading-relaxed text-white/85">
                                {{ $tryoutSlide['summary'] }}
                            </p>

                            <ul class="mt-5 space-y-2.5">
                                @foreach ($tryoutSlide['points'] as $point)
                                    <li class="flex items-start gap-2.5 text-sm text-white/95">
                                        <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-yellow" aria-hidden="true"></span>
                                        <span>{{ $point }}</span>
                                    </li>
                                @endforeach
                            </ul>

                            <div class="mt-6">
                                <a
                                    href="{{ $waUrlBuilder($tryoutSlide['wa_message']) }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex min-h-11 items-center justify-center rounded-lg bg-yellow px-5 py-2.5 text-sm font-bold text-navy transition-colors hover:bg-gold-deep"
                                >
                                    {{ $tryoutSlide['cta_label'] }}
                                </a>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

                <button
                    type="button"
                    id="carousel-next"
                    aria-label="Slide berikutnya"
                    class="absolute top-1/2 -right-3.5 z-10 inline-flex h-9 w-9 shrink-0 -translate-y-1/2 items-center justify-center rounded-full border border-white/35 bg-navy/90 text-white shadow-md transition-colors hover:bg-navy sm:static sm:h-10 sm:w-10 sm:translate-y-0 sm:border-white/25 sm:bg-white/10 sm:shadow-none sm:hover:bg-white/20"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 18l6-6-6-6"/>
                    </svg>
                </button>
            </div>

            {{-- 4 Lingkaran Kecil di Tengah --}}
            <div class="mt-4 flex items-center justify-center">
                <div class="flex items-center gap-1" role="tablist" aria-label="Pilih slide hero">
                    @php
                        $dotLabels = [
                            'Slide 1: Simulasi CAT SKD',
                            'Slide 2: Info CPNS & Kedinasan',
                            'Slide 3: Promo Pendaftaran',
                            'Slide 4: Try Out Akbar CAT SKD',
                        ];
                    @endphp
                    @foreach ($dotLabels as $dotIdx => $dotLabel)
                        <button
                            type="button"
                            role="tab"
                            data-carousel-dot="{{ $dotIdx }}"
                            aria-selected="{{ $dotIdx === 0 ? 'true' : 'false' }}"
                            aria-label="{{ $dotLabel }}"
                            class="group flex h-10 w-8 items-center justify-center rounded-full"
                        >
                            <span
                                data-dot-visual
                                class="block h-2.5 rounded-full transition-all duration-200 {{ $dotIdx === 0 ? 'w-6 bg-yellow' : 'w-2.5 bg-white/40 group-hover:bg-white/75' }}"
                            ></span>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>
