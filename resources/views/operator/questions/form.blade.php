@php
    $isEdit = $question !== null;
    $pageTitle = $isEdit ? "Ubah Soal #{$question->id}" : 'Tambah Soal Baru';
    $actionUrl = $isEdit ? route('operator.questions.update', $question) : route('operator.questions.store');
    $existingOptions = $isEdit ? $question->options->keyBy('label') : collect();
    $defaultSubtest = $defaultSubtest ?? '';
    $fallbackSubMaterial = $defaultSubtest !== ''
        ? ($subMaterials->firstWhere('subtest', $defaultSubtest) ?? $subMaterials->first())
        : $subMaterials->first();
    $selectedSubMaterialId = (int) old('sub_material_id', $question?->sub_material_id ?? $fallbackSubMaterial?->id);
    $selectedSubMaterial = $subMaterials->firstWhere('id', $selectedSubMaterialId);
    $isTkpInitial = $selectedSubMaterial?->subtest === \App\Models\SubMaterial::SUBTEST_TKP;
    $selectedStatus = (string) old('status', $question?->status ?? \App\Models\Question::STATUS_DRAFT);
    $selectedCorrect = (string) old('correct_option', $isEdit ? ($question->options->firstWhere('is_correct', true)?->label ?? '') : '');
    $contextSubtest = $isEdit
        ? ($question->subMaterial?->subtest ?? '')
        : $defaultSubtest;
    $activeNav = $contextSubtest !== '' ? "questions-{$contextSubtest}" : 'questions';
    $backUrl = $contextSubtest !== ''
        ? route('operator.questions.subtest', $contextSubtest)
        : route('operator.questions.index');
@endphp

<x-operator.layout
    :title="$pageTitle"
    subtitle="Pilih sub materi dari TWK, TIU, atau TKP sesuai kebutuhan. Draft boleh belum lengkap; status Siap Dipakai wajib lengkap."
    description="Editor bank soal Progressio Edu Solutions dengan dukungan rumus KaTeX, gambar privat, dan pratinjau peserta."
    :active="$activeNav"
>
    @push('head')
        @vite(['resources/css/question-editor.css', 'resources/js/question-editor.js'])
    @endpush

    <x-slot:headerActions>
        <a
            href="{{ $backUrl }}"
            class="inline-flex min-h-10 items-center rounded-lg border border-line px-3.5 py-2 text-sm font-semibold text-heading transition-colors hover:bg-mist"
        >
            Kembali ke Bank Soal
        </a>
    </x-slot:headerActions>

    <div class="space-y-6">
        @if ($errors->any())
            <x-auth.alert type="error">
                <p class="font-semibold">Periksa kembali isian soal:</p>
                <ul class="mt-1.5 list-disc space-y-1 pl-5 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-auth.alert>
        @endif

        @if ($isLockedByPublishedPackage)
            <x-auth.alert type="warning">
                Soal ini sedang dipakai di paket yang sudah terbit. Perubahan dan pengarsipan dikunci sampai admin mengembalikan paket terkait ke status draft.
            </x-auth.alert>
        @endif

        <form
            method="POST"
            action="{{ $actionUrl }}"
            enctype="multipart/form-data"
            data-question-form
            data-locked="{{ $isLockedByPublishedPackage ? 'true' : 'false' }}"
            data-inline-upload-url="{{ route('operator.questions.inline-media.store') }}"
            data-csrf-token="{{ csrf_token() }}"
            data-loading-form
            class="space-y-6"
        >
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <x-auth.card
                :title="$pageTitle"
                subtitle="Gunakan format teks atau rumus KaTeX ($...$ untuk sebaris, $$...$$ untuk blok). Draft boleh belum lengkap; status Siap Dipakai wajib lengkap."
            >
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <label for="sub_material_id" class="block text-sm font-semibold text-navy-ink">
                            Sub Materi <span class="text-status-error-fg">*</span>
                        </label>
                        <select
                            id="sub_material_id"
                            name="sub_material_id"
                            data-sub-material-select
                            @disabled($isLockedByPublishedPackage)
                            required
                            class="w-full rounded-lg border border-line bg-surface px-3.5 py-2.5 text-sm text-navy-ink focus:border-navy focus:outline-none dark:focus:border-yellow"
                        >
                            @foreach ($subMaterials->groupBy('subtest') as $subtestKey => $items)
                                <optgroup label="{{ strtoupper($subtestKey) }}">
                                    @foreach ($items as $item)
                                        <option
                                            value="{{ $item->id }}"
                                            data-subtest="{{ $item->subtest }}"
                                            @selected($selectedSubMaterialId === $item->id)
                                        >
                                            {{ strtoupper($item->subtest) }} - {{ $item->name }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label for="status" class="block text-sm font-semibold text-navy-ink">
                            Status Soal <span class="text-status-error-fg">*</span>
                        </label>
                        <select
                            id="status"
                            name="status"
                            @disabled($isLockedByPublishedPackage)
                            required
                            class="w-full rounded-lg border border-line bg-surface px-3.5 py-2.5 text-sm text-navy-ink focus:border-navy focus:outline-none dark:focus:border-yellow"
                        >
                            <option value="draft" @selected($selectedStatus === 'draft')>Draft (boleh belum lengkap)</option>
                            <option value="ready" @selected($selectedStatus === 'ready')>Siap Dipakai (wajib lengkap)</option>
                            <option value="archived" @selected($selectedStatus === 'archived')>Diarsipkan</option>
                        </select>
                    </div>
                </div>

                {{-- Isi Soal --}}
                <div class="mt-6 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label for="question-body-input" class="text-sm font-semibold text-navy-ink">
                            Teks Soal
                            <span data-active-subtest-badge class="ml-1.5 rounded bg-mist px-2 py-0.5 text-xs font-bold text-heading">TWK</span>
                        </label>
                    </div>

                    <div
                        class="progressio-quill"
                        data-quill-wrapper
                        data-quill-input="question-body-input"
                        data-quill-placeholder="Tulis pertanyaan soal di sini. Contoh rumus: $\frac{3}{4} + 0{,}25 = 1$."
                    >
                        @unless ($isLockedByPublishedPackage)
                            <div class="mb-1.5 flex flex-wrap justify-end gap-1.5">
                                <button
                                    type="button"
                                    data-insert-inline-image
                                    class="inline-flex items-center rounded-md border border-line bg-mist px-2.5 py-1 text-xs font-semibold text-heading transition-colors hover:bg-ice"
                                >
                                    Sisip Gambar
                                </button>
                                <button
                                    type="button"
                                    data-insert-formula
                                    class="inline-flex items-center rounded-md border border-line bg-mist px-2.5 py-1 text-xs font-semibold text-heading transition-colors hover:bg-ice"
                                >
                                    Sisip Rumus
                                </button>
                            </div>
                        @endunless
                        <div data-quill-editor></div>
                    </div>
                    <textarea id="question-body-input" name="body" class="hidden">{{ old('body', $question?->body) }}</textarea>
                </div>

                {{-- Gambar Soal --}}
                <div class="mt-4 rounded-xl border border-line bg-mist p-4">
                    <label for="image" class="block text-sm font-semibold text-navy-ink">
                        Gambar Soal (opsional, JPG/PNG/WEBP maksimal 2 MB)
                    </label>
                    <input
                        id="image"
                        type="file"
                        name="image"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        data-image-input="body"
                        data-existing-url="{{ $question?->image ? route('question.media.show', [$question, 'body']) : '' }}"
                        @disabled($isLockedByPublishedPackage)
                        class="mt-2 block w-full text-sm text-slate-body file:mr-3 file:rounded-lg file:border-0 file:bg-navy file:px-3.5 file:py-2 file:text-xs file:font-semibold file:text-white dark:file:bg-yellow dark:file:text-navy"
                    >
                    @if ($question?->image)
                        <div class="mt-3 flex flex-wrap items-center gap-4">
                            <img
                                src="{{ route('question.media.show', [$question, 'body']) }}"
                                alt="Gambar soal saat ini"
                                class="max-h-36 rounded-lg border border-line bg-surface object-contain"
                            >
                            @unless ($isLockedByPublishedPackage)
                                <label class="inline-flex items-center gap-2 text-xs font-semibold text-status-error-fg">
                                    <input
                                        type="checkbox"
                                        name="remove_image"
                                        value="1"
                                        data-remove-image-checkbox="body"
                                        class="h-4 w-4 rounded border-line"
                                    >
                                    Hapus gambar soal saat disimpan
                                </label>
                            @endunless
                        </div>
                    @endif
                </div>
            </x-auth.card>

            {{-- 5 Opsi Jawaban --}}
            <x-auth.card
                title="Pilihan Jawaban (A sampai E)"
                subtitle="Untuk TWK dan TIU, pilih tepat satu kunci jawaban. Untuk TKP, isi poin 1 sampai 5 masing-masing satu kali."
            >
                <div class="space-y-4">
                    @foreach (\App\Models\QuestionOption::LABELS as $label)
                        @php
                            $opt = $existingOptions->get($label);
                            $optBody = old("options.{$label}.body", $opt?->body);
                            $optPoint = old("options.{$label}.tkp_point", $opt?->tkp_point);
                        @endphp
                        <div class="rounded-xl border border-line bg-surface p-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="flex items-center gap-2.5">
                                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-navy font-display text-sm font-bold text-white dark:bg-yellow dark:text-navy">
                                        {{ $label }}
                                    </span>
                                    <span class="text-sm font-semibold text-heading">Opsi {{ $label }}</span>
                                </div>

                                {{-- Mode TWK/TIU: radio kunci --}}
                                <label
                                    data-mode-twk-tiu
                                    @if ($isTkpInitial) hidden @endif
                                    class="{{ $isTkpInitial ? 'hidden' : 'inline-flex' }} items-center gap-2 rounded-lg border border-line bg-mist px-3 py-1.5 text-xs font-semibold text-navy-ink"
                                >
                                    <input
                                        type="radio"
                                        name="correct_option"
                                        value="{{ $label }}"
                                        @checked(! $isTkpInitial && $selectedCorrect === $label)
                                        @disabled($isLockedByPublishedPackage || $isTkpInitial)
                                        class="h-4 w-4"
                                    >
                                    Kunci Jawaban Benar
                                </label>

                                {{-- Mode TKP: poin 1-5 --}}
                                <div
                                    data-mode-tkp
                                    @if (! $isTkpInitial) hidden @endif
                                    class="{{ $isTkpInitial ? 'flex' : 'hidden' }} items-center gap-2"
                                >
                                    <label for="tkp-point-{{ $label }}" class="text-xs font-semibold text-navy-ink">
                                        Poin TKP
                                    </label>
                                    <select
                                        id="tkp-point-{{ $label }}"
                                        name="options[{{ $label }}][tkp_point]"
                                        @disabled($isLockedByPublishedPackage || ! $isTkpInitial)
                                        class="rounded-lg border border-line bg-mist px-3 py-1.5 text-xs font-semibold text-navy-ink"
                                    >
                                        <option value="">Pilih</option>
                                        @for ($pt = 5; $pt >= 1; $pt--)
                                            <option value="{{ $pt }}" @selected((string) $optPoint === (string) $pt)>
                                                {{ $pt }} poin
                                            </option>
                                        @endfor
                                    </select>
                                </div>
                            </div>

                            <div
                                class="progressio-quill progressio-quill--compact mt-3"
                                data-quill-wrapper
                                data-quill-compact="true"
                                data-quill-input="option-body-{{ $label }}"
                                data-quill-placeholder="Tulis isi opsi {{ $label }}..."
                            >
                                @unless ($isLockedByPublishedPackage)
                                    <div class="mb-1.5 flex flex-wrap justify-end gap-1.5">
                                        <button
                                            type="button"
                                            data-insert-inline-image
                                            class="inline-flex items-center rounded-md border border-line bg-mist px-2.5 py-1 text-xs font-semibold text-heading transition-colors hover:bg-ice"
                                        >
                                            Sisip Gambar
                                        </button>
                                        <button
                                            type="button"
                                            data-insert-formula
                                            class="inline-flex items-center rounded-md border border-line bg-mist px-2.5 py-1 text-xs font-semibold text-heading transition-colors hover:bg-ice"
                                        >
                                            Sisip Rumus
                                        </button>
                                    </div>
                                @endunless
                                <div data-quill-editor></div>
                            </div>
                            <textarea id="option-body-{{ $label }}" name="options[{{ $label }}][body]" class="hidden">{{ $optBody }}</textarea>

                            <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <input
                                    type="file"
                                    name="options[{{ $label }}][image]"
                                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                    data-image-input="option-{{ $label }}"
                                    data-existing-url="{{ $opt?->image ? route('question.media.show', [$question, 'option-'.$label]) : '' }}"
                                    @disabled($isLockedByPublishedPackage)
                                    class="block text-xs text-slate-body file:mr-3 file:rounded-md file:border-0 file:bg-mist file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-heading"
                                >

                                @if ($opt?->image)
                                    <div class="flex items-center gap-3">
                                        <img
                                            src="{{ route('question.media.show', [$question, 'option-'.$label]) }}"
                                            alt="Gambar opsi {{ $label }}"
                                            class="max-h-16 rounded border border-line object-contain"
                                        >
                                        @unless ($isLockedByPublishedPackage)
                                            <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-status-error-fg">
                                                <input
                                                    type="checkbox"
                                                    name="options[{{ $label }}][remove_image]"
                                                    value="1"
                                                    data-remove-image-checkbox="option-{{ $label }}"
                                                    class="h-3.5 w-3.5 rounded border-line"
                                                >
                                                Hapus
                                            </label>
                                        @endunless
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-auth.card>

            {{-- Pembahasan & KEY MASTER --}}
            <x-auth.card
                title="Pembahasan dan KEY MASTER"
                subtitle="Pembahasan lengkap untuk dipelajari peserta setelah ujian, dan KEY MASTER (opsional) sebagai inti jawaban cepat khas Progressio."
            >
                <div class="space-y-5">
                    <div class="space-y-2">
                        <label for="question-explanation-input" class="block text-sm font-semibold text-navy-ink">
                            Pembahasan Lengkap
                        </label>
                        <div
                            class="progressio-quill"
                            data-quill-wrapper
                            data-quill-input="question-explanation-input"
                            data-quill-placeholder="Tulis langkah pembahasan soal secara runtut..."
                        >
                            @unless ($isLockedByPublishedPackage)
                                <div class="mb-1.5 flex flex-wrap justify-end gap-1.5">
                                    <button
                                        type="button"
                                        data-insert-inline-image
                                        class="inline-flex items-center rounded-md border border-line bg-mist px-2.5 py-1 text-xs font-semibold text-heading transition-colors hover:bg-ice"
                                    >
                                        Sisip Gambar
                                    </button>
                                    <button
                                        type="button"
                                        data-insert-formula
                                        class="inline-flex items-center rounded-md border border-line bg-mist px-2.5 py-1 text-xs font-semibold text-heading transition-colors hover:bg-ice"
                                    >
                                        Sisip Rumus KaTeX
                                    </button>
                                </div>
                            @endunless
                            <div data-quill-editor></div>
                        </div>
                        <textarea id="question-explanation-input" name="explanation" class="hidden">{{ old('explanation', $question?->explanation) }}</textarea>
                    </div>

                    <div class="rounded-xl border border-line bg-mist p-4">
                        <label for="explanation_image" class="block text-sm font-semibold text-navy-ink">
                            Gambar Pembahasan (opsional, JPG/PNG/WEBP maksimal 2 MB)
                        </label>
                        <input
                            id="explanation_image"
                            type="file"
                            name="explanation_image"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            data-image-input="explanation"
                            data-existing-url="{{ $question?->explanation_image ? route('question.media.show', [$question, 'explanation']) : '' }}"
                            @disabled($isLockedByPublishedPackage)
                            class="mt-2 block w-full text-sm text-slate-body file:mr-3 file:rounded-lg file:border-0 file:bg-navy file:px-3.5 file:py-2 file:text-xs file:font-semibold file:text-white dark:file:bg-yellow dark:file:text-navy"
                        >
                        @if ($question?->explanation_image)
                            <div class="mt-3 flex flex-wrap items-center gap-4">
                                <img
                                    src="{{ route('question.media.show', [$question, 'explanation']) }}"
                                    alt="Gambar pembahasan saat ini"
                                    class="max-h-36 rounded-lg border border-line bg-surface object-contain"
                                >
                                @unless ($isLockedByPublishedPackage)
                                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-status-error-fg">
                                        <input
                                            type="checkbox"
                                            name="remove_explanation_image"
                                            value="1"
                                            data-remove-image-checkbox="explanation"
                                            class="h-4 w-4 rounded border-line"
                                        >
                                        Hapus gambar pembahasan saat disimpan
                                    </label>
                                @endunless
                            </div>
                        @endif
                    </div>

                    <div class="space-y-2">
                        <label for="question-key-master-input" class="block text-sm font-semibold text-navy-ink">
                            KEY MASTER (Jawaban Cepat Progressio, opsional)
                        </label>
                        <div
                            class="progressio-quill progressio-quill--compact"
                            data-quill-wrapper
                            data-quill-compact="true"
                            data-quill-input="question-key-master-input"
                            data-quill-placeholder="Tulis inti kata kunci atau trik cepat menjawab soal ini..."
                        >
                            @unless ($isLockedByPublishedPackage)
                                <div class="mb-1.5 flex flex-wrap justify-end gap-1.5">
                                    <button
                                        type="button"
                                        data-insert-inline-image
                                        class="inline-flex items-center rounded-md border border-line bg-mist px-2.5 py-1 text-xs font-semibold text-heading transition-colors hover:bg-ice"
                                    >
                                        Sisip Gambar
                                    </button>
                                    <button
                                        type="button"
                                        data-insert-formula
                                        class="inline-flex items-center rounded-md border border-line bg-mist px-2.5 py-1 text-xs font-semibold text-heading transition-colors hover:bg-ice"
                                    >
                                        Sisip Rumus
                                    </button>
                                </div>
                            @endunless
                            <div data-quill-editor></div>
                        </div>
                        <textarea id="question-key-master-input" name="key_master" class="hidden">{{ old('key_master', $question?->key_master) }}</textarea>
                    </div>
                </div>

                @unless ($isLockedByPublishedPackage)
                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        <x-auth.button :full-width="false" loading-text="Menyimpan soal...">
                            {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Soal' }}
                        </x-auth.button>
                        @if ($isEdit)
                            <a
                                href="{{ route('operator.questions.preview', $question) }}"
                                class="inline-flex min-h-11 items-center justify-center rounded-lg border border-line px-4 py-2.5 text-sm font-semibold text-heading transition-colors hover:bg-mist"
                            >
                                Buka Halaman Pratinjau Penuh
                            </a>
                        @endif
                    </div>
                @endunless
            </x-auth.card>
        </form>

        {{-- Pratinjau Live Tampilan Peserta (Terang & Gelap) --}}
        <x-auth.card
            title="Pratinjau Tampilan Peserta"
            subtitle="Periksa keterbacaan soal, rumus KaTeX, gambar, dan opsi pada tema terang maupun tema gelap."
        >
            <div data-preview-theme-root data-live-preview class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-slate-muted">Mode pratinjau:</span>
                    <div class="inline-flex rounded-lg border border-line bg-mist p-1">
                        <button
                            type="button"
                            data-preview-theme-btn="light"
                            aria-pressed="true"
                            class="rounded-md px-3 py-1.5 text-xs font-semibold transition-colors"
                        >
                            Tema Terang
                        </button>
                        <button
                            type="button"
                            data-preview-theme-btn="dark"
                            aria-pressed="false"
                            class="rounded-md px-3 py-1.5 text-xs font-semibold transition-colors"
                        >
                            Tema Gelap
                        </button>
                    </div>
                </div>

                <div
                    data-preview-surface
                    data-preview-theme="light"
                    class="preview-surface rounded-2xl border p-5 transition-colors sm:p-6"
                >
                    <div class="flex flex-wrap items-center gap-2 border-b pb-3" style="border-color: var(--border-line);">
                        <span data-preview-subtest class="rounded-md bg-navy px-2.5 py-1 text-xs font-bold text-white">TWK</span>
                        <span data-preview-submaterial class="text-xs font-semibold" style="color: var(--fg-muted);">-</span>
                    </div>

                    <div class="mt-4 space-y-3">
                        <div data-preview-body class="question-prose text-sm leading-relaxed" style="color: var(--fg-ink);"></div>
                        <img data-preview-body-image alt="Pratinjau gambar soal" class="hidden max-h-64 rounded-xl border object-contain" style="border-color: var(--border-line);">
                    </div>

                    <div class="mt-5 space-y-2.5">
                        @foreach (\App\Models\QuestionOption::LABELS as $label)
                            <div
                                data-preview-option-row="{{ $label }}"
                                class="cat-option flex items-start gap-3 rounded-xl border p-3.5"
                                style="border-color: var(--border-line); background-color: var(--surface-card);"
                            >
                                <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-navy text-xs font-bold text-white">
                                    {{ $label }}
                                </span>
                                <div class="min-w-0 flex-1 space-y-2">
                                    <div data-preview-option-body="{{ $label }}" class="question-prose text-sm" style="color: var(--fg-ink);"></div>
                                    <img data-preview-option-image="{{ $label }}" alt="Pratinjau gambar opsi {{ $label }}" class="hidden max-h-40 rounded-lg border object-contain" style="border-color: var(--border-line);">
                                </div>
                                <span data-preview-option-meta="{{ $label }}" class="hidden shrink-0 rounded-md bg-yellow px-2 py-0.5 text-xs font-bold text-navy"></span>
                            </div>
                        @endforeach
                    </div>

                    <div data-preview-explanation-grid class="mt-6 grid grid-cols-1 gap-4 lg:grid-cols-2">
                        <div class="rounded-xl border p-4" style="border-color: var(--border-line); background-color: var(--surface-mist);">
                            <p class="font-display text-xs font-bold" style="color: var(--fg-heading);">Pembahasan</p>
                            <div data-preview-explanation class="question-prose mt-2 text-sm" style="color: var(--fg-body);"></div>
                            <img data-preview-explanation-image alt="Pratinjau gambar pembahasan" class="mt-3 hidden max-h-48 rounded-lg border object-contain" style="border-color: var(--border-line);">
                        </div>

                        <div data-preview-key-master-card class="rounded-xl border p-4" style="border-color: #F4A93C; background-color: var(--surface-cream);">
                            <p class="font-display text-xs font-bold" style="color: var(--fg-heading);">KEY MASTER</p>
                            <div data-preview-key-master class="question-prose mt-2 text-sm" style="color: var(--fg-ink);"></div>
                        </div>
                    </div>
                </div>
            </div>
        </x-auth.card>
    </div>

    {{-- Modal Editor Rumus Visual (MathLive) seperti MS Word --}}
    <dialog
        id="math-formula-modal"
        aria-labelledby="math-formula-modal-title"
        class="math-modal m-auto w-[min(94vw,42rem)] rounded-2xl border border-line bg-card p-0 text-navy-ink shadow-xl"
    >
        <div class="space-y-4 p-5 sm:p-6">
            <div class="flex items-start justify-between gap-3 border-b border-line pb-3">
                <div>
                    <h2 id="math-formula-modal-title" class="font-display text-base font-bold text-heading">
                        Editor Rumus Visual
                    </h2>
                    <p class="mt-0.5 text-xs text-slate-muted">
                        Klik tombol operator di bawah atau ketik langsung seperti di Microsoft Word. Gunakan tombol panah untuk berpindah kotak.
                    </p>
                </div>
                <button
                    type="button"
                    data-close-math-modal
                    aria-label="Tutup editor rumus"
                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-line text-sm font-bold text-heading hover:bg-mist"
                >
                    &times;
                </button>
            </div>

            <div class="space-y-2">
                <p class="text-xs font-semibold text-slate-muted">Operator Cepat</p>
                <div class="flex flex-wrap gap-1.5">
                    @foreach ([
                        ['label' => 'a/b (Per)', 'snippet' => '\frac{#0}{#?}'],
                        ['label' => 'x² (Pangkat)', 'snippet' => '#0^{#?}'],
                        ['label' => 'xₙ (Indeks)', 'snippet' => '#0_{#?}'],
                        ['label' => '√ (Akar)', 'snippet' => '\sqrt{#0}'],
                        ['label' => 'ⁿ√ (Akar n)', 'snippet' => '\sqrt[#?]{#0}'],
                        ['label' => '( ) Kurung', 'snippet' => '\left(#0\right)'],
                        ['label' => '× Kali', 'snippet' => '\times '],
                        ['label' => '÷ Bagi', 'snippet' => '\div '],
                        ['label' => '±', 'snippet' => '\pm '],
                        ['label' => '≤', 'snippet' => '\le '],
                        ['label' => '≥', 'snippet' => '\ge '],
                        ['label' => '≠', 'snippet' => '\neq '],
                        ['label' => '≈', 'snippet' => '\approx '],
                        ['label' => '° Derajat', 'snippet' => '^\circ '],
                        ['label' => 'π', 'snippet' => '\pi '],
                        ['label' => '%', 'snippet' => '\% '],
                    ] as $btn)
                        <button
                            type="button"
                            data-math-snippet="{{ $btn['snippet'] }}"
                            class="inline-flex min-h-9 items-center rounded-lg border border-line bg-mist px-3 py-1.5 text-xs font-semibold text-heading transition-colors hover:bg-ice"
                        >
                            {{ $btn['label'] }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="space-y-1.5">
                <div class="flex items-center justify-between gap-2">
                    <label for="math-formula-field" class="text-xs font-semibold text-navy-ink">
                        Ketik atau susun rumus di sini
                    </label>
                    <button
                        type="button"
                        id="math-formula-clear-btn"
                        class="text-xs font-semibold text-slate-muted underline underline-offset-2 hover:text-heading"
                    >
                        Bersihkan
                    </button>
                </div>
                <math-field id="math-formula-field" class="progressio-math-field" virtual-keyboard-mode="manual"></math-field>
            </div>

            <div class="flex flex-col gap-3 border-t border-line pt-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-2">
                    <label for="math-formula-mode" class="text-xs font-semibold text-navy-ink">Tampilan:</label>
                    <select
                        id="math-formula-mode"
                        class="rounded-lg border border-line bg-surface px-3 py-1.5 text-xs font-semibold text-navy-ink"
                    >
                        <option value="inline">Sebaris dengan teks</option>
                        <option value="block">Baris terpisah (tengah)</option>
                    </select>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        data-close-math-modal
                        class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line px-4 py-2 text-sm font-semibold text-heading transition-colors hover:bg-mist"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        id="math-formula-insert-btn"
                        class="inline-flex min-h-10 items-center justify-center rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:text-navy dark:hover:bg-gold-deep"
                    >
                        Sisipkan Rumus
                    </button>
                </div>
            </div>
        </div>
    </dialog>
</x-operator.layout>
