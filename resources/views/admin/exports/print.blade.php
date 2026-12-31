@php
    $brand = config('landing.brand');
    $modeLabel = $withExplanation ? 'Naskah Soal dan Pembahasan' : 'Naskah Soal (Tanpa Pembahasan)';
    $selectedSubtests = $selectedSubtests ?? \App\Models\SubMaterial::SUBTESTS;
    $subtestsLabel = implode(', ', array_map('strtoupper', $selectedSubtests));
    $sectionSummaryList = collect($sections)->map(
        fn (array $s): string => strtoupper($s['key']).' ('.$s['questions']->count().' soal)'
    )->implode(' · ');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $package->name }} - {{ $modeLabel }} | {{ $brand['name'] }}</title>
    <link rel="icon" type="image/png" href="{{ asset($brand['logo_path']) }}">
    @vite(['resources/css/app.css', 'resources/css/exam.css', 'resources/js/question-editor.js'])
    <style>
        @page {
            size: A4;
            margin: 14mm 14mm 16mm 14mm;
        }

        body {
            background-color: #F3F6FA;
            color: #0F2438;
        }

        .pdf-sheet {
            max-width: 210mm;
            margin: 0 auto;
            background: #FFFFFF;
            color: #0F2438;
        }

        .pdf-question-item {
            break-inside: auto;
            page-break-inside: auto;
        }

        .pdf-section-header {
            break-after: avoid;
            page-break-after: avoid;
        }

        .pdf-explanation-box {
            break-inside: auto;
            page-break-inside: auto;
        }

        .pdf-sheet img {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        @media print {
            body {
                background: #FFFFFF !important;
                margin: 0 !important;
                padding: 0 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .no-print {
                display: none !important;
            }

            .pdf-sheet {
                max-width: none !important;
                box-shadow: none !important;
                border: none !important;
                border-radius: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
            }
        }
    </style>
</head>
<body class="font-sans antialiased">
    {{-- Toolbar Aksi Cetak (tidak ikut tercetak di PDF) --}}
    <div class="no-print sticky top-0 z-30 border-b border-[#D4E0EE] bg-[#003461] text-white shadow-sm">
        <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6">
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('admin.package-exports.index') }}"
                    class="inline-flex min-h-9 items-center rounded-lg border border-white/25 bg-white/10 px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-white/20"
                >
                    Kembali
                </a>

                <div class="inline-flex rounded-lg border border-white/20 bg-white/10 p-0.5 text-xs">
                    <a
                        href="{{ route('admin.package-exports.show', ['package' => $package, 'mode' => 'questions', 'subtests' => $selectedSubtests]) }}"
                        class="rounded-md px-3 py-1.5 font-semibold transition-colors {{ ! $withExplanation ? 'bg-[#FBBC30] text-[#003461]' : 'text-white/90 hover:text-white' }}"
                    >
                        Tanpa Pembahasan
                    </a>
                    <a
                        href="{{ route('admin.package-exports.show', ['package' => $package, 'mode' => 'with_explanation', 'subtests' => $selectedSubtests]) }}"
                        class="rounded-md px-3 py-1.5 font-semibold transition-colors {{ $withExplanation ? 'bg-[#FBBC30] text-[#003461]' : 'text-white/90 hover:text-white' }}"
                    >
                        Dengan Pembahasan
                    </a>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <span class="hidden text-xs text-white/80 md:inline">
                    Pilih "Save as PDF" dan aktifkan "Background graphics"
                </span>
                <button
                    type="button"
                    id="pdf-print-btn"
                    class="inline-flex min-h-9 items-center gap-1.5 rounded-lg bg-[#FBBC30] px-4 py-1.5 text-xs font-bold text-[#003461] transition-colors hover:bg-[#E49A39]"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <polyline points="6 9 6 2 18 2 18 9"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                        <rect width="12" height="8" x="6" y="14"/>
                    </svg>
                    <span>Simpan / Cetak PDF</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Lembar Dokumen A4 --}}
    <div class="px-3 py-6 sm:px-6 print:p-0">
        <article
            data-katex-render
            class="pdf-sheet rounded-2xl border border-[#D4E0EE] p-6 shadow-sm sm:p-10"
        >
            {{-- Kop Dokumen --}}
            <header class="border-b-2 border-[#003461] pb-5">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="space-y-1.5">
                        <img
                            src="{{ asset($brand['logo_path']) }}"
                            alt="{{ $brand['name'] }}"
                            class="h-8 w-auto"
                        >
                        <h1 class="font-display text-xl font-bold text-[#003461] sm:text-2xl">
                            {{ $package->name }}
                        </h1>
                        <p class="text-xs font-semibold text-[#52637A]">
                            {{ $modeLabel }} · {{ $package->typeLabel() }} · Materi: {{ $subtestsLabel }} · {{ $totalQuestions }} Soal
                        </p>
                        @if ($sectionSummaryList !== '')
                            <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                                @foreach ($sections as $sec)
                                    <span class="inline-flex items-center rounded-md border border-[#D4E0EE] bg-[#EAF1F8] px-2 py-0.5 text-[11px] font-bold text-[#003461] tabular-nums">
                                        {{ $sec['label'] }}: {{ $sec['questions']->count() }} soal
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="rounded-xl border border-[#D4E0EE] bg-[#F3F6FA] px-4 py-2.5 text-right text-xs text-[#334155]">
                        <p class="font-bold text-[#003461]">Materi Dicetak: {{ $subtestsLabel }}</p>
                        <p class="mt-0.5 text-[11px] tabular-nums">
                            Ambang Batas: TWK {{ $package->passing_twk }} · TIU {{ $package->passing_tiu }} · TKP {{ $package->passing_tkp }}
                        </p>
                        <p class="mt-1 text-[11px] text-[#52637A]">
                            Diekspor {{ $exportedAt->translatedFormat('d M Y, H:i') }} WIB
                        </p>
                    </div>
                </div>
            </header>

            {{-- Daftar Soal per Bagian --}}
            <div class="mt-6 space-y-8">
                @foreach ($sections as $sectionIndex => $section)
                    <section class="space-y-5">
                        <div class="pdf-section-header flex items-center justify-between gap-3 rounded-xl bg-[#003461] px-4 py-2.5 text-white">
                            <h2 class="font-display text-sm font-bold tracking-wide">
                                BAGIAN {{ $sectionIndex + 1 }}: {{ strtoupper($section['label']) }}
                            </h2>
                            <span class="rounded bg-white/15 px-2.5 py-0.5 text-xs font-semibold tabular-nums">
                                Materi {{ strtoupper($section['key']) }} · {{ $section['questions']->count() }} Soal
                            </span>
                        </div>

                        <div class="space-y-6">
                            @foreach ($section['questions'] as $question)
                                @php
                                    $position = (int) ($question->pivot?->position ?? $loop->iteration);
                                    $isTkp = $question->subMaterial?->subtest === \App\Models\SubMaterial::SUBTEST_TKP;
                                    $sortedOptions = $question->options->sortBy('label')->values();
                                    $correctOption = $sortedOptions->firstWhere('is_correct', true);
                                    $hasKeyMaster = filled($question->key_master) && trim(strip_tags((string) $question->key_master, '<img><svg><math>')) !== '';
                                @endphp

                                <div class="pdf-question-item border-b border-[#E2E8F0] pb-5 last:border-b-0">
                                    <div class="mb-2 flex items-center gap-2.5">
                                        <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-[#003461] font-display text-xs font-bold text-white tabular-nums">
                                            {{ $position }}
                                        </span>

                                        @if ($question->subMaterial)
                                            <p class="text-[11px] font-semibold text-[#52637A]">
                                                {{ strtoupper($question->subMaterial->subtest) }} · {{ $question->subMaterial->name }}
                                            </p>
                                        @endif
                                    </div>

                                    <div class="space-y-2.5 pl-0 sm:pl-9 print:pl-9">
                                        @if ($question->body)
                                            <div class="exam-prose text-sm leading-relaxed text-[#0F2438]">
                                                {!! $question->body !!}
                                            </div>
                                        @endif

                                            @if ($question->image)
                                                <img
                                                    src="{{ route('question.media.show', [$question, 'body']) }}"
                                                    alt="Gambar soal nomor {{ $position }}"
                                                    class="max-h-64 rounded-lg border border-[#D4E0EE] object-contain"
                                                >
                                            @endif

                                            {{-- Pilihan Jawaban A-E --}}
                                            <div class="space-y-1.5 pt-1">
                                                @foreach ($sortedOptions as $option)
                                                    @php
                                                        $highlightCorrect = $withExplanation && ($isTkp ? $option->tkp_point === 5 : (bool) $option->is_correct);
                                                    @endphp
                                                    <div class="flex items-start gap-2.5 rounded-lg px-2.5 py-1.5 {{ $highlightCorrect ? 'border border-[#15803D] bg-[#ECFDF5]' : '' }}">
                                                        <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded text-xs font-bold {{ $highlightCorrect ? 'bg-[#15803D] text-white' : 'bg-[#EAF1F8] text-[#003461]' }}">
                                                            {{ $option->label }}
                                                        </span>
                                                        <div class="min-w-0 flex-1 space-y-1.5 text-sm leading-relaxed text-[#0F2438]">
                                                            @if ($option->body)
                                                                <div class="exam-prose">{!! $option->body !!}</div>
                                                            @endif
                                                            @if ($option->image)
                                                                <img
                                                                    src="{{ route('question.media.show', [$question, 'option-'.$option->label]) }}"
                                                                    alt="Gambar opsi {{ $option->label }} soal {{ $position }}"
                                                                    class="max-h-36 rounded border border-[#D4E0EE] object-contain"
                                                                >
                                                            @endif
                                                        </div>

                                                        @if ($withExplanation)
                                                            @if ($isTkp && $option->tkp_point !== null)
                                                                <span class="shrink-0 rounded bg-[#FBBC30] px-2 py-0.5 text-[11px] font-bold text-[#003461] tabular-nums">
                                                                    {{ $option->tkp_point }} poin
                                                                </span>
                                                            @elseif (! $isTkp && $option->is_correct)
                                                                <span class="shrink-0 rounded bg-[#15803D] px-2 py-0.5 text-[11px] font-bold text-white">
                                                                    Kunci
                                                                </span>
                                                            @endif
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>

                                            {{-- Pembahasan & KEY MASTER (jika mode Dengan Pembahasan) --}}
                                            @if ($withExplanation)
                                                <div class="pdf-explanation-box mt-3 space-y-2.5 rounded-xl border border-[#D4E0EE] bg-[#F3F6FA] p-3.5">
                                                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#D4E0EE] pb-2">
                                                        <span class="font-display text-xs font-bold text-[#003461]">Pembahasan</span>
                                                        @if ($isTkp)
                                                            <span class="text-[11px] font-semibold text-[#334155] tabular-nums">
                                                                Poin:
                                                                @foreach ($sortedOptions as $opt)
                                                                    {{ $opt->label }}={{ $opt->tkp_point ?? '-' }}{{ ! $loop->last ? ' · ' : '' }}
                                                                @endforeach
                                                            </span>
                                                        @elseif ($correctOption)
                                                            <span class="rounded bg-[#ECFDF5] px-2 py-0.5 text-[11px] font-bold text-[#166534]">
                                                                Jawaban Benar: {{ $correctOption->label }}
                                                            </span>
                                                        @endif
                                                    </div>

                                                    @if ($question->explanation)
                                                        <div class="exam-prose text-xs leading-relaxed text-[#334155]">
                                                            {!! $question->explanation !!}
                                                        </div>
                                                    @endif

                                                    @if ($question->explanation_image)
                                                        <img
                                                            src="{{ route('question.media.show', [$question, 'explanation']) }}"
                                                            alt="Gambar pembahasan soal {{ $position }}"
                                                            class="max-h-56 rounded-lg border border-[#D4E0EE] bg-white object-contain"
                                                        >
                                                    @endif

                                                    @if ($hasKeyMaster)
                                                        <div class="rounded-lg border border-[#F4A93C] bg-[#FFF9EE] p-3">
                                                            <p class="font-display text-[11px] font-bold text-[#003461]">KEY MASTER</p>
                                                            <div class="exam-prose mt-1 text-xs leading-relaxed text-[#0F2438]">
                                                                {!! $question->key_master !!}
                                                            </div>
                                                        </div>
                                                    @endif
                                                </div>
                                            @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>

            <footer class="mt-8 border-t border-[#D4E0EE] pt-4 text-center text-[11px] text-[#52637A]">
                {{ $brand['name'] }} · {{ $package->name }} · Dokumen Internal Admin
            </footer>
        </article>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const printBtn = document.getElementById('pdf-print-btn');
            printBtn?.addEventListener('click', () => window.print());

            @if ($autoPrint)
                window.addEventListener('load', () => {
                    const runPrint = () => window.setTimeout(() => window.print(), 350);
                    if (document.fonts && document.fonts.ready) {
                        document.fonts.ready.then(runPrint);
                    } else {
                        runPrint();
                    }
                });
            @endif
        });
    </script>
</body>
</html>
