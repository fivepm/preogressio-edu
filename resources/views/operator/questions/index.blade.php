<x-auth.layout
    title="Bank Soal"
    description="Daftar bank soal SKD untuk operator Progressio Edu Solutions."
    max-width="max-w-6xl"
>
    @push('head')
        @vite(['resources/css/question-editor.css', 'resources/js/question-editor.js'])
    @endpush

    <x-slot:headerActions>
        <form method="POST" action="{{ route('operator.logout') }}" data-loading-form>
            @csrf
            <x-auth.button variant="secondary" :full-width="false" loading-text="Keluar...">
                Keluar
            </x-auth.button>
        </form>
    </x-slot:headerActions>

    <div class="space-y-6">
        <x-operator.nav active="questions" />

        @if (session('status'))
            <x-auth.alert type="success">
                {{ session('status') }}
            </x-auth.alert>
        @endif

        @if (session('error'))
            <x-auth.alert type="error">
                {{ session('error') }}
            </x-auth.alert>
        @endif

        <x-auth.card
            title="Filter Bank Soal"
            subtitle="Cari berdasarkan teks soal, pembahasan, atau filter subtes, sub materi, dan status."
        >
            <form method="GET" action="{{ route('operator.questions.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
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

                <div>
                    <label for="filter-sub-material" class="block text-xs font-semibold text-navy-ink">Sub Materi</label>
                    <select
                        id="filter-sub-material"
                        name="sub_material_id"
                        class="mt-1 w-full rounded-lg border border-line bg-surface px-3 py-2.5 text-sm text-navy-ink focus:border-navy focus:outline-none dark:focus:border-yellow"
                    >
                        <option value="">Semua sub materi</option>
                        @foreach ($subMaterials->groupBy('subtest') as $subtestKey => $items)
                            <optgroup label="{{ strtoupper($subtestKey) }}">
                                @foreach ($items as $item)
                                    <option value="{{ $item->id }}" @selected((int) $filters['sub_material_id'] === $item->id)>
                                        {{ $item->name }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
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

                <div class="flex flex-wrap items-center gap-2 sm:col-span-2 lg:col-span-5">
                    <button
                        type="submit"
                        class="inline-flex min-h-10 items-center justify-center rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:text-navy dark:hover:bg-gold-deep"
                    >
                        Terapkan Filter
                    </button>
                    <a
                        href="{{ route('operator.questions.index') }}"
                        class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line px-4 py-2 text-sm font-semibold text-heading transition-colors hover:bg-mist"
                    >
                        Reset
                    </a>
                    <a
                        href="{{ route('operator.questions.create') }}"
                        class="ml-auto inline-flex min-h-10 items-center justify-center rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:text-navy dark:hover:bg-gold-deep"
                    >
                        + Tambah Soal
                    </a>
                </div>
            </form>
        </x-auth.card>

        <x-auth.card
            title="Daftar Soal ({{ $questions->total() }})"
            subtitle="Soal yang sudah masuk paket tidak dapat dihapus dan hanya dapat diarsipkan saat paket berstatus draft."
        >
            @if ($questions->isEmpty())
                <p class="rounded-xl border border-line bg-mist px-4 py-8 text-center text-sm text-slate-body">
                    Belum ada soal yang cocok dengan filter saat ini.
                </p>
            @else
                <div class="space-y-4">
                    @foreach ($questions as $question)
                        @php
                            $inPublished = $question->packages->contains('status', \App\Models\TryoutPackage::STATUS_PUBLISHED);
                            $excerpt = \Illuminate\Support\Str::limit(trim(strip_tags((string) $question->body)), 180);
                        @endphp
                        <article class="rounded-xl border border-line bg-surface p-4 sm:p-5">
                            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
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
                                        <span>Diperbarui: {{ $question->updated_at?->format('d M Y H:i') }}</span>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <a
                                        href="{{ route('operator.questions.preview', $question) }}"
                                        class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line px-3.5 py-2 text-xs font-semibold text-heading transition-colors hover:bg-mist"
                                    >
                                        Pratinjau
                                    </a>
                                    <a
                                        href="{{ route('operator.questions.edit', $question) }}"
                                        class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line px-3.5 py-2 text-xs font-semibold text-heading transition-colors hover:bg-mist"
                                    >
                                        {{ $inPublished ? 'Lihat' : 'Ubah' }}
                                    </a>

                                    @if ($question->status !== \App\Models\Question::STATUS_ARCHIVED && ! $inPublished)
                                        <form method="POST" action="{{ route('operator.questions.archive', $question) }}" data-loading-form>
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line px-3.5 py-2 text-xs font-semibold text-slate-body transition-colors hover:bg-mist"
                                            >
                                                Arsipkan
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
                                                class="inline-flex min-h-10 items-center justify-center rounded-lg border border-status-error-border bg-status-error-bg px-3.5 py-2 text-xs font-semibold text-status-error-fg transition-colors hover:opacity-90"
                                            >
                                                Hapus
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
    </div>
</x-auth.layout>
