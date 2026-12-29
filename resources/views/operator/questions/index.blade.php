@php
    $subtestLabel = $lockedSubtest ? \App\Models\SubMaterial::labelForSubtest($lockedSubtest) : null;
    $pageTitle = $subtestLabel ? "Bank Soal {$subtestLabel}" : 'Bank Soal';
    $pageSubtitle = $subtestLabel
        ? "Kelola daftar soal materi {$subtestLabel}, status siap dipakai, arsip, dan pratinjau."
        : 'Daftar seluruh bank soal SKD (TWK, TIU, TKP) untuk operator Progressio Edu Solutions.';
    $activeNav = $lockedSubtest ? "questions-{$lockedSubtest}" : 'questions';
    $filterAction = $lockedSubtest
        ? route('operator.questions.subtest', $lockedSubtest)
        : route('operator.questions.index');
    $createUrl = $lockedSubtest
        ? route('operator.questions.create', ['subtest' => $lockedSubtest])
        : route('operator.questions.create');
    $totalEligibleAll = ($bulkCounts['draft'] ?? 0) + ($bulkCounts['archived'] ?? 0);
    $eligibleOnPage = $questions->filter(
        fn ($q) => $q->status !== \App\Models\Question::STATUS_READY
            && ! $q->packages->contains('status', \App\Models\TryoutPackage::STATUS_PUBLISHED)
    )->count();
@endphp

<x-operator.layout
    :title="$pageTitle"
    :subtitle="$pageSubtitle"
    description="Daftar bank soal SKD untuk operator Progressio Edu Solutions."
    :active="$activeNav"
>
    @push('head')
        @vite(['resources/css/question-editor.css', 'resources/js/question-editor.js'])
    @endpush

    <x-slot:headerActions>
        @if ($totalEligibleAll > 0)
            <button
                type="button"
                data-modal-open="modal-bulk-mark-ready"
                class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg border border-status-success-border bg-status-success-bg px-3.5 py-2 text-sm font-semibold text-status-success-fg transition-opacity hover:opacity-90"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m9 12 2 2 4-4"/>
                    <circle cx="12" cy="12" r="9"/>
                </svg>
                <span>Ubah Semua Draft / Arsip</span>
            </button>
        @endif

        <a
            href="{{ $createUrl }}"
            class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:text-navy dark:hover:bg-gold-deep"
        >
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/>
            </svg>
            <span>Tambah Soal</span>
        </a>
    </x-slot:headerActions>

    <div class="rounded-2xl border border-line bg-card p-4 sm:p-5">
        <form
            method="GET"
            action="{{ $filterAction }}"
            class="grid grid-cols-1 gap-3 sm:grid-cols-2 {{ $lockedSubtest ? 'lg:grid-cols-4' : 'lg:grid-cols-5' }}"
        >
            <div class="lg:col-span-2">
                <label for="filter-q" class="block text-xs font-semibold text-navy-ink">Pencarian</label>
                <input
                    id="filter-q"
                    type="search"
                    name="q"
                    value="{{ $filters['q'] }}"
                    placeholder="Cari potongan soal, opsi, atau KEY MASTER..."
                    class="mt-1 w-full rounded-lg border border-line bg-surface px-3.5 py-2.5 text-sm text-navy-ink placeholder:text-slate-muted focus:border-navy focus:outline-none dark:focus:border-yellow"
                >
            </div>

            @if (! $lockedSubtest)
                <div>
                    <label for="filter-subtest" class="block text-xs font-semibold text-navy-ink">Subtes</label>
                    <select
                        id="filter-subtest"
                        name="subtest"
                        class="mt-1 w-full rounded-lg border border-line bg-surface px-3 py-2.5 text-sm text-navy-ink focus:border-navy focus:outline-none dark:focus:border-yellow"
                    >
                        <option value="">Semua subtes</option>
                        <option value="twk" @selected($filters['subtest'] === 'twk')>TWK</option>
                        <option value="tiu" @selected($filters['subtest'] === 'tiu')>TIU</option>
                        <option value="tkp" @selected($filters['subtest'] === 'tkp')>TKP</option>
                    </select>
                </div>
            @endif

            <div>
                <label for="filter-sub-material" class="block text-xs font-semibold text-navy-ink">Sub Materi</label>
                <select
                    id="filter-sub-material"
                    name="sub_material_id"
                    class="mt-1 w-full rounded-lg border border-line bg-surface px-3 py-2.5 text-sm text-navy-ink focus:border-navy focus:outline-none dark:focus:border-yellow"
                >
                    <option value="">Semua sub materi</option>
                    @if ($lockedSubtest)
                        @foreach ($subMaterials as $item)
                            <option value="{{ $item->id }}" @selected((int) $filters['sub_material_id'] === $item->id)>
                                {{ $item->name }}
                            </option>
                        @endforeach
                    @else
                        @foreach ($subMaterials->groupBy('subtest') as $subtestKey => $items)
                            <optgroup label="{{ strtoupper($subtestKey) }}">
                                @foreach ($items as $item)
                                    <option value="{{ $item->id }}" @selected((int) $filters['sub_material_id'] === $item->id)>
                                        {{ $item->name }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    @endif
                </select>
            </div>

            <div>
                <label for="filter-status" class="block text-xs font-semibold text-navy-ink">Status</label>
                <select
                    id="filter-status"
                    name="status"
                    class="mt-1 w-full rounded-lg border border-line bg-surface px-3 py-2.5 text-sm text-navy-ink focus:border-navy focus:outline-none dark:focus:border-yellow"
                >
                    <option value="">Semua status</option>
                    <option value="ready" @selected($filters['status'] === 'ready')>Siap Dipakai</option>
                    <option value="draft" @selected($filters['status'] === 'draft')>Draft</option>
                    <option value="archived" @selected($filters['status'] === 'archived')>Diarsipkan</option>
                </select>
            </div>

            <div class="flex flex-wrap items-center gap-2 sm:col-span-2 {{ $lockedSubtest ? 'lg:col-span-4' : 'lg:col-span-5' }}">
                <button
                    type="submit"
                    class="inline-flex min-h-10 items-center justify-center rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:text-navy dark:hover:bg-gold-deep"
                >
                    Terapkan Filter
                </button>
                <a
                    href="{{ $filterAction }}"
                    class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line px-4 py-2 text-sm font-semibold text-heading transition-colors hover:bg-mist"
                >
                    Reset
                </a>
            </div>
        </form>
    </div>

    <x-auth.card
        title="Daftar Soal ({{ $questions->total() }})"
        subtitle="Soal berstatus Draft atau Diarsipkan dapat langsung diubah menjadi Siap Dipakai selama isian soal sudah lengkap."
    >
        @if ($questions->isEmpty())
            <p class="rounded-xl border border-line bg-mist px-4 py-8 text-center text-sm text-slate-body">
                Belum ada soal yang cocok dengan filter saat ini.
            </p>
        @else
            @if ($eligibleOnPage > 0)
                <form
                    id="bulk-selected-questions-form"
                    method="POST"
                    action="{{ route('operator.questions.bulk-mark-ready') }}"
                    data-loading-form
                    data-bulk-select-bar
                    class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line bg-mist px-4 py-3"
                >
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="mode" value="selected">
                    @if ($lockedSubtest)
                        <input type="hidden" name="subtest" value="{{ $lockedSubtest }}">
                    @endif

                    <label class="inline-flex cursor-pointer items-center gap-2.5 text-xs font-semibold text-heading">
                        <input
                            type="checkbox"
                            data-bulk-select-all
                            class="h-4 w-4 rounded border-line"
                        >
                        <span>Pilih semua Draft / Arsip di halaman ini ({{ $eligibleOnPage }})</span>
                    </label>

                    <button
                        type="submit"
                        data-submit-button
                        data-bulk-submit
                        data-loading-text="Memproses..."
                        disabled
                        class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-status-success-border bg-status-success-bg px-3.5 py-1.5 text-xs font-semibold text-status-success-fg transition-opacity hover:opacity-90 disabled:opacity-50"
                    >
                        <span data-button-label>Jadikan Siap Dipakai (<span data-bulk-count>0</span> dipilih)</span>
                    </button>
                </form>
            @endif

            <div class="space-y-4">
                @foreach ($questions as $question)
                    @php
                        $inPublished = $question->packages->contains('status', \App\Models\TryoutPackage::STATUS_PUBLISHED);
                        $canBulkMarkReady = $question->status !== \App\Models\Question::STATUS_READY && ! $inPublished;
                        $excerpt = \Illuminate\Support\Str::limit(trim(strip_tags((string) $question->body)), 180);
                    @endphp
                    <article class="rounded-xl border border-line bg-surface p-4 sm:p-5">
                        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                            <div class="flex min-w-0 flex-1 items-start gap-3">
                                @if ($canBulkMarkReady)
                                    <input
                                        type="checkbox"
                                        form="bulk-selected-questions-form"
                                        name="question_ids[]"
                                        value="{{ $question->id }}"
                                        data-bulk-question-checkbox
                                        aria-label="Pilih soal #{{ $question->id }}"
                                        class="mt-1 h-4 w-4 shrink-0 rounded border-line"
                                    >
                                @endif
                                <div class="min-w-0 flex-1 space-y-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-semibold text-slate-muted tabular-nums">
                                        #{{ $question->id }}
                                    </span>
                                    <span class="inline-flex items-center rounded-md border border-line bg-mist px-2.5 py-0.5 text-xs font-bold text-heading">
                                        {{ $question->subMaterial?->subtestLabel() }}
                                    </span>
                                    <span class="inline-flex items-center rounded-md border border-line bg-surface px-2.5 py-0.5 text-xs font-semibold text-navy-ink">
                                        {{ $question->subMaterial?->name }}
                                    </span>

                                    @if ($question->status === \App\Models\Question::STATUS_READY)
                                        <span class="inline-flex items-center rounded-md border border-status-success-border bg-status-success-bg px-2.5 py-0.5 text-xs font-semibold text-status-success-fg">
                                            Siap Dipakai
                                        </span>
                                    @elseif ($question->status === \App\Models\Question::STATUS_ARCHIVED)
                                        <span class="inline-flex items-center rounded-md border border-line bg-mist px-2.5 py-0.5 text-xs font-semibold text-slate-muted">
                                            Diarsipkan
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-md border border-gold/60 bg-cream px-2.5 py-0.5 text-xs font-semibold text-navy-ink">
                                            Draft
                                        </span>
                                    @endif

                                    @if ($question->packages_count > 0)
                                        <span class="inline-flex items-center rounded-md border border-line bg-ice px-2.5 py-0.5 text-xs font-semibold text-heading tabular-nums">
                                            Dipakai di {{ $question->packages_count }} paket{{ $inPublished ? ' (terbit)' : '' }}
                                        </span>
                                    @endif
                                </div>

                                <p class="text-sm text-navy-ink" data-katex-render>
                                    {{ $excerpt !== '' ? $excerpt : ($question->image ? '[Soal berbasis gambar]' : '[Teks soal belum diisi]') }}
                                </p>

                                <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-muted">
                                    @if ($question->subMaterial?->subtest === \App\Models\SubMaterial::SUBTEST_TKP)
                                        @php
                                            $pointSummary = $question->options
                                                ->map(fn ($o) => "{$o->label}:".($o->tkp_point ?? '-'))
                                                ->implode(' ');
                                        @endphp
                                        <span class="tabular-nums">Poin TKP: <strong class="font-semibold text-navy-ink">{{ $pointSummary ?: '-' }}</strong></span>
                                    @else
                                        @php
                                            $correctOpt = $question->options->firstWhere('is_correct', true);
                                        @endphp
                                        <span>Kunci: <strong class="font-semibold text-navy-ink">{{ $correctOpt?->label ?? 'Belum dipilih' }}</strong></span>
                                    @endif
                                    <span>Diperbarui: {{ $question->updated_at?->copy()->timezone(config('progressio.display_timezone', 'Asia/Jakarta'))->format('d M Y H:i') }} WIB</span>
                                </div>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                @if ($question->status !== \App\Models\Question::STATUS_READY && ! $inPublished)
                                    <form method="POST" action="{{ route('operator.questions.mark-ready', $question) }}" data-loading-form>
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            data-submit-button
                                            data-loading-text="Memproses..."
                                            class="inline-flex min-h-9 items-center justify-center rounded-lg border border-status-success-border bg-status-success-bg px-3 py-1.5 text-xs font-semibold text-status-success-fg transition-opacity hover:opacity-90"
                                        >
                                            <span data-button-label>Jadikan Siap Dipakai</span>
                                        </button>
                                    </form>
                                @endif

                                <a
                                    href="{{ route('operator.questions.preview', $question) }}"
                                    class="inline-flex min-h-9 items-center justify-center rounded-lg border border-line px-3 py-1.5 text-xs font-semibold text-heading transition-colors hover:bg-mist"
                                >
                                    Pratinjau
                                </a>
                                <a
                                    href="{{ route('operator.questions.edit', $question) }}"
                                    class="inline-flex min-h-9 items-center justify-center rounded-lg border border-line px-3 py-1.5 text-xs font-semibold text-heading transition-colors hover:bg-mist"
                                >
                                    {{ $inPublished ? 'Lihat' : 'Ubah' }}
                                </a>

                                @if ($question->status !== \App\Models\Question::STATUS_ARCHIVED && ! $inPublished)
                                    <form method="POST" action="{{ route('operator.questions.archive', $question) }}" data-loading-form>
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            data-submit-button
                                            data-loading-text="Mengarsipkan..."
                                            class="inline-flex min-h-9 items-center justify-center rounded-lg border border-line px-3 py-1.5 text-xs font-semibold text-slate-body transition-colors hover:bg-mist"
                                        >
                                            <span data-button-label>Arsipkan</span>
                                        </button>
                                    </form>
                                @endif

                                @if ($question->packages_count === 0)
                                    <form
                                        method="POST"
                                        action="{{ route('operator.questions.destroy', $question) }}"
                                        onsubmit="return confirm('Hapus soal #{{ $question->id }} secara permanen?');"
                                        data-loading-form
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            data-submit-button
                                            data-loading-text="Menghapus..."
                                            class="inline-flex min-h-9 items-center justify-center rounded-lg border border-status-error-border bg-status-error-bg px-3 py-1.5 text-xs font-semibold text-status-error-fg transition-colors hover:opacity-90"
                                        >
                                            <span data-button-label>Hapus</span>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            @if ($questions->hasPages())
                <div class="mt-6">
                    {{ $questions->links() }}
                </div>
            @endif
        @endif
    </x-auth.card>

    {{-- Modal Ubah Massal Status Draft / Arsip -> Siap Dipakai --}}
    @if ($totalEligibleAll > 0)
        <dialog
            id="modal-bulk-mark-ready"
            closedby="any"
            aria-labelledby="modal-bulk-mark-ready-title"
            class="progressio-modal m-auto w-[min(92vw,32rem)] rounded-2xl border border-line bg-card p-0 text-navy-ink shadow-xl"
        >
            <div class="flex items-center justify-between gap-3 border-b border-line px-6 py-4">
                <div>
                    <h1 id="modal-bulk-mark-ready-title" class="font-display text-lg font-bold text-heading">
                        Ubah Massal ke Siap Dipakai
                    </h1>
                    <p class="mt-0.5 text-xs text-slate-body">
                        Cakupan: {{ $subtestLabel ? "seluruh soal materi {$subtestLabel}" : 'seluruh materi (TWK, TIU, TKP)' }}.
                    </p>
                </div>
                <button
                    type="button"
                    data-modal-close
                    aria-label="Tutup dialog"
                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-line text-heading hover:bg-mist"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M18 6 6 18M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <form method="POST" action="{{ route('operator.questions.bulk-mark-ready') }}" data-loading-form class="space-y-4 p-6">
                @csrf
                @method('PATCH')
                <input type="hidden" name="mode" value="by_status">
                @if ($lockedSubtest)
                    <input type="hidden" name="subtest" value="{{ $lockedSubtest }}">
                @endif

                <fieldset class="space-y-2.5">
                    <legend class="mb-1 text-sm font-semibold text-navy-ink">
                        Pilih status soal yang akan diubah
                    </legend>

                    <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-line bg-surface px-4 py-3 hover:bg-mist">
                        <span class="flex items-center gap-3">
                            <input
                                type="radio"
                                name="target_status"
                                value="draft"
                                @checked(($bulkCounts['draft'] ?? 0) > 0)
                                @disabled(($bulkCounts['draft'] ?? 0) === 0)
                                class="h-4 w-4"
                            >
                            <span class="text-sm font-semibold text-heading">Semua soal berstatus Draft</span>
                        </span>
                        <span class="rounded-md bg-mist px-2 py-0.5 text-xs font-bold text-navy-ink tabular-nums">
                            {{ $bulkCounts['draft'] ?? 0 }} soal
                        </span>
                    </label>

                    <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-line bg-surface px-4 py-3 hover:bg-mist">
                        <span class="flex items-center gap-3">
                            <input
                                type="radio"
                                name="target_status"
                                value="archived"
                                @checked(($bulkCounts['draft'] ?? 0) === 0 && ($bulkCounts['archived'] ?? 0) > 0)
                                @disabled(($bulkCounts['archived'] ?? 0) === 0)
                                class="h-4 w-4"
                            >
                            <span class="text-sm font-semibold text-heading">Semua soal berstatus Diarsipkan</span>
                        </span>
                        <span class="rounded-md bg-mist px-2 py-0.5 text-xs font-bold text-navy-ink tabular-nums">
                            {{ $bulkCounts['archived'] ?? 0 }} soal
                        </span>
                    </label>

                    <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-line bg-surface px-4 py-3 hover:bg-mist">
                        <span class="flex items-center gap-3">
                            <input
                                type="radio"
                                name="target_status"
                                value="both"
                                class="h-4 w-4"
                            >
                            <span class="text-sm font-semibold text-heading">Semua Draft &amp; Diarsipkan</span>
                        </span>
                        <span class="rounded-md bg-mist px-2 py-0.5 text-xs font-bold text-navy-ink tabular-nums">
                            {{ $totalEligibleAll }} soal
                        </span>
                    </label>
                </fieldset>

                <p class="rounded-xl border border-line bg-mist px-3.5 py-2.5 text-xs text-slate-body">
                    Soal yang isiannya belum lengkap (teks/opsi/kunci/poin TKP/pembahasan/KEY MASTER) akan otomatis dilewati dan tetap pada status semula.
                </p>

                <div class="flex flex-wrap items-center justify-end gap-2.5 border-t border-line pt-4">
                    <button
                        type="button"
                        data-modal-close
                        class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line px-4 py-2 text-sm font-semibold text-heading transition-colors hover:bg-mist"
                    >
                        Batal
                    </button>
                    <x-auth.button :full-width="false" loading-text="Memproses...">
                        Ubah ke Siap Dipakai
                    </x-auth.button>
                </div>
            </form>
        </dialog>
    @endif
</x-operator.layout>
