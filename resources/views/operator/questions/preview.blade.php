@php
    $subtestKey = $question->subMaterial?->subtest ?? '';
    $activeNav = $subtestKey !== '' ? "questions-{$subtestKey}" : 'questions';
@endphp

<x-operator.layout
    title="Pratinjau Soal #{{ $question->id }}"
    subtitle="{{ $question->subMaterial?->subtestLabel() }} - {{ $question->subMaterial?->name }} ({{ $question->statusLabel() }})"
    description="Pratinjau tampilan peserta untuk soal SKD pada tema terang dan gelap."
    :active="$activeNav"
>
    @push('head')
        @vite(['resources/css/question-editor.css', 'resources/js/question-editor.js'])
    @endpush

    <x-slot:headerActions>
        <a
            href="{{ route('operator.questions.edit', $question) }}"
            class="inline-flex min-h-10 items-center rounded-lg border border-line px-3.5 py-2 text-sm font-semibold text-heading transition-colors hover:bg-mist"
        >
            Kembali ke Editor
        </a>
    </x-slot:headerActions>

    <div class="max-w-4xl space-y-6" data-preview-theme-root>
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line bg-card p-4">
            <div>
                <h1 class="font-display text-lg font-bold text-heading">
                    Pratinjau Soal #{{ $question->id }}
                </h1>
                <p class="text-xs text-slate-muted">
                    {{ $question->subMaterial?->subtestLabel() }} - {{ $question->subMaterial?->name }} ({{ $question->statusLabel() }})
                </p>
            </div>

            <div class="inline-flex rounded-lg border border-line bg-mist p-1">
                <button
                    type="button"
                    data-preview-theme-btn="light"
                    aria-pressed="true"
                    class="rounded-md px-3.5 py-1.5 text-xs font-semibold transition-colors"
                >
                    Tema Terang
                </button>
                <button
                    type="button"
                    data-preview-theme-btn="dark"
                    aria-pressed="false"
                    class="rounded-md px-3.5 py-1.5 text-xs font-semibold transition-colors"
                >
                    Tema Gelap
                </button>
            </div>
        </div>

        <div
            data-preview-surface
            data-preview-theme="light"
            data-katex-render
            class="preview-surface rounded-2xl border p-5 sm:p-7"
        >
            <div class="flex flex-wrap items-center justify-between gap-2 border-b pb-3" style="border-color: var(--border-line);">
                <div class="flex items-center gap-2">
                    <span class="rounded-md bg-navy px-2.5 py-1 text-xs font-bold text-white">
                        {{ $question->subMaterial?->subtestLabel() }}
                    </span>
                    <span class="text-xs font-semibold" style="color: var(--fg-muted);">
                        {{ $question->subMaterial?->name }}
                    </span>
                </div>
                <span class="text-xs font-semibold" style="color: var(--fg-muted);">
                    Tampilan Peserta
                </span>
            </div>

            <div class="mt-5 space-y-4">
                @if ($question->body)
                    <div class="question-prose text-base leading-relaxed" style="color: var(--fg-ink);">
                        {!! $question->body !!}
                    </div>
                @endif

                @if ($question->image)
                    <img
                        src="{{ route('question.media.show', [$question, 'body']) }}"
                        alt="Gambar soal"
                        class="max-h-80 rounded-xl border object-contain"
                        style="border-color: var(--border-line);"
                    >
                @endif
            </div>

            <div class="mt-6 space-y-3">
                @foreach ($question->options as $option)
                    @php
                        $isTkp = $question->subMaterial?->subtest === \App\Models\SubMaterial::SUBTEST_TKP;
                        $highlight = $isTkp ? ($option->tkp_point === 5) : $option->is_correct;
                    @endphp
                    <div
                        class="cat-option flex items-start gap-3 rounded-xl border p-4 {{ $highlight ? 'is-correct' : '' }}"
                        style="border-color: var(--border-line); background-color: var(--surface-card);"
                    >
                        <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-navy font-display text-xs font-bold text-white">
                            {{ $option->label }}
                        </span>
                        <div class="min-w-0 flex-1 space-y-2">
                            @if ($option->body)
                                <div class="question-prose text-sm" style="color: var(--fg-ink);">
                                    {!! $option->body !!}
                                </div>
                            @endif
                            @if ($option->image)
                                <img
                                    src="{{ route('question.media.show', [$question, 'option-'.$option->label]) }}"
                                    alt="Gambar opsi {{ $option->label }}"
                                    class="max-h-48 rounded-lg border object-contain"
                                    style="border-color: var(--border-line);"
                                >
                            @endif
                        </div>

                        @if ($isTkp && $option->tkp_point !== null)
                            <span class="shrink-0 rounded-md bg-yellow px-2.5 py-1 text-xs font-bold text-navy tabular-nums">
                                Poin {{ $option->tkp_point }}
                            </span>
                        @elseif (! $isTkp && $option->is_correct)
                            <span class="shrink-0 rounded-md bg-yellow px-2.5 py-1 text-xs font-bold text-navy">
                                Kunci
                            </span>
                        @endif
                    </div>
                @endforeach
            </div>

            @php
                $hasKeyMaster = filled($question->key_master) && trim(strip_tags((string) $question->key_master, '<img><svg><math>')) !== '';
            @endphp

            <div class="mt-7 grid grid-cols-1 gap-4 {{ $hasKeyMaster ? 'lg:grid-cols-2' : '' }}">
                <div class="rounded-xl border p-4" style="border-color: var(--border-line); background-color: var(--surface-mist);">
                    <h2 class="font-display text-sm font-bold" style="color: var(--fg-heading);">Pembahasan</h2>
                    @if ($question->explanation)
                        <div class="question-prose mt-2 text-sm leading-relaxed" style="color: var(--fg-body);">
                            {!! $question->explanation !!}
                        </div>
                    @else
                        <p class="mt-2 text-sm italic" style="color: var(--fg-muted);">Pembahasan belum diisi.</p>
                    @endif
                    @if ($question->explanation_image)
                        <img
                            src="{{ route('question.media.show', [$question, 'explanation']) }}"
                            alt="Gambar pembahasan"
                            class="mt-3 max-h-56 rounded-lg border object-contain"
                            style="border-color: var(--border-line);"
                        >
                    @endif
                </div>

                @if ($hasKeyMaster)
                    <div class="rounded-xl border p-4" style="border-color: #F4A93C; background-color: var(--surface-cream);">
                        <h2 class="font-display text-sm font-bold" style="color: var(--fg-heading);">KEY MASTER</h2>
                        <div class="question-prose mt-2 text-sm leading-relaxed" style="color: var(--fg-ink);">
                            {!! $question->key_master !!}
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-operator.layout>
