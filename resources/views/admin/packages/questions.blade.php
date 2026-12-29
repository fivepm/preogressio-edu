@php
    $subtestTabs = [
        'twk' => ['label' => 'TWK', 'range' => 'Nomor 1-30', 'required' => 30],
        'tiu' => ['label' => 'TIU', 'range' => 'Nomor 31-65', 'required' => 35],
        'tkp' => ['label' => 'TKP', 'range' => 'Nomor 66-110', 'required' => 45],
    ];
    $isPublished = $package->isPublished();
@endphp

<x-auth.layout
    title="Susun Soal: {{ $package->name }}"
    description="Susun 110 soal SKD (30 TWK, 35 TIU, 45 TKP) dan terbitkan paket try out."
    max-width="max-w-6xl"
>
    @push('head')
        @vite(['resources/css/question-editor.css', 'resources/js/question-editor.js'])
    @endpush

    <x-slot:headerActions>
        <a
            href="{{ route('admin.packages.index') }}"
            class="inline-flex min-h-10 items-center rounded-lg border border-line px-3.5 py-2 text-sm font-semibold text-heading transition-colors hover:bg-mist"
        >
            Kembali ke Daftar Paket
        </a>
    </x-slot:headerActions>

    <div class="space-y-6">
        <x-admin.nav active="packages" />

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

        {{-- Ringkasan Komposisi & Aksi Terbit --}}
        <x-auth.card
            title="Susun Soal: {{ $package->name }}"
            subtitle="Target paket SKD: 30 TWK (nomor 1-30), 35 TIU (nomor 31-65), dan 45 TKP (nomor 66-110). Semua soal wajib berstatus Siap Dipakai."
        >
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach ($subtestTabs as $key => $meta)
                    @php($count = $summary['counts'][$key])
                    @php($ok = $count === $meta['required'])
                    <div class="rounded-xl border p-4 {{ $ok ? 'border-status-success-border bg-status-success-bg' : 'border-line bg-mist' }}">
                        <p class="text-xs font-semibold {{ $ok ? 'text-status-success-fg' : 'text-slate-muted' }}">
                            {{ $meta['label'] }} ({{ $meta['range'] }})
                        </p>
                        <p class="mt-1 font-display text-2xl font-bold tabular-nums {{ $ok ? 'text-status-success-fg' : 'text-heading' }}">
                            {{ $count }}/{{ $meta['required'] }}
                        </p>
                    </div>
                @endforeach

                <div class="rounded-xl border p-4 {{ $summary['can_publish'] ? 'border-status-success-border bg-status-success-bg' : 'border-line bg-mist' }}">
                    <p class="text-xs font-semibold {{ $summary['can_publish'] ? 'text-status-success-fg' : 'text-slate-muted' }}">
                        Total Soal
                    </p>
                    <p class="mt-1 font-display text-2xl font-bold tabular-nums {{ $summary['can_publish'] ? 'text-status-success-fg' : 'text-heading' }}">
                        {{ $summary['counts']['total'] }}/110
                    </p>
                </div>
            </div>

            <div class="mt-5 flex flex-col gap-3 rounded-xl border border-line bg-surface p-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="space-y-1 text-sm">
                    <p class="font-semibold text-heading">
                        Status saat ini:
                        @if ($isPublished)
                            <span class="text-status-success-fg">Terbit</span>
                        @else
                            <span class="text-slate-muted">Draft</span>
                        @endif
                    </p>
                    @if ($isPublished)
                        <p class="text-xs text-slate-body">
                            Susunan soal dan isi soal di dalamnya terkunci. Kembalikan paket ke Draft terlebih dahulu jika ingin mengganti soal atau mengubah urutan. Hak akses peserta yang sudah ada tetap aman.
                        </p>
                    @elseif (! $summary['can_publish'])
                        <ul class="list-disc space-y-0.5 pl-4 text-xs text-slate-body">
                            @foreach ($summary['reasons'] as $reason)
                                <li>{{ $reason }}</li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-xs text-status-success-fg">
                            Komposisi 30/35/45 lengkap dan seluruh soal berstatus Siap Dipakai. Paket siap diterbitkan.
                        </p>
                    @endif
                </div>

                <div class="shrink-0">
                    @if ($isPublished)
                        <form method="POST" action="{{ route('admin.packages.unpublish', $package) }}" data-loading-form>
                            @csrf
                            <x-auth.button variant="secondary" :full-width="false" loading-text="Mengembalikan...">
                                Kembalikan ke Draft
                            </x-auth.button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('admin.packages.publish', $package) }}" data-loading-form>
                            @csrf
                            <x-auth.button
                                :full-width="false"
                                :disabled="! $summary['can_publish']"
                                loading-text="Menerbitkan..."
                            >
                                Terbitkan Paket
                            </x-auth.button>
                        </form>
                    @endif
                </div>
            </div>
        </x-auth.card>

        {{-- Tab Subtes --}}
        <div class="flex flex-wrap gap-2 rounded-xl border border-line bg-card p-2">
            @foreach ($subtestTabs as $key => $meta)
                @php($isActive = $activeSubtest === $key)
                <a
                    href="{{ route('admin.packages.questions.edit', ['package' => $package, 'subtest' => $key]) }}"
                    @if ($isActive) aria-current="page" @endif
                    class="inline-flex min-h-10 items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition-colors {{ $isActive ? 'bg-navy text-white dark:bg-yellow dark:text-navy' : 'text-heading hover:bg-mist' }}"
                >
                    <span>{{ $meta['label'] }}</span>
                    <span class="rounded-md px-1.5 py-0.5 text-xs tabular-nums {{ $isActive ? 'bg-white/20 text-white dark:bg-navy/15 dark:text-navy' : 'bg-mist text-slate-muted' }}">
                        {{ $summary['counts'][$key] }}/{{ $meta['required'] }}
                    </span>
                </a>
            @endforeach
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            {{-- Kolom Kiri: Soal Terpilih & Urutan --}}
            <x-auth.card
                title="Soal Terpilih {{ strtoupper($activeSubtest) }} ({{ $selectedQuestions->count() }}/{{ $subtestTabs[$activeSubtest]['required'] }})"
                subtitle="Urutan posisi {{ $subtestTabs[$activeSubtest]['range'] }}."
            >
                @if ($selectedQuestions->isEmpty())
                    <p class="rounded-xl border border-line bg-mist px-4 py-8 text-center text-sm text-slate-body">
                        Belum ada soal {{ strtoupper($activeSubtest) }} yang dipilih untuk paket ini.
                    </p>
                @else
                    <div class="space-y-3">
                        @foreach ($selectedQuestions as $index => $item)
                            @php($excerpt = \Illuminate\Support\Str::limit(trim(strip_tags((string) $item->body)), 120))
                            <div class="rounded-xl border border-line bg-surface p-3.5">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0 flex-1 space-y-1">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="inline-flex min-w-9 items-center justify-center rounded-md bg-navy px-2 py-0.5 font-mono text-xs font-bold text-white tabular-nums dark:bg-yellow dark:text-navy">
                                                #{{ $item->pivot->position }}
                                            </span>
                                            <span class="rounded border border-line bg-mist px-2 py-0.5 text-xs font-semibold text-navy-ink">
                                                {{ $item->subMaterial?->name }}
                                            </span>
                                            @if ($item->status !== \App\Models\Question::STATUS_READY)
                                                <span class="rounded border border-status-error-border bg-status-error-bg px-2 py-0.5 text-xs font-semibold text-status-error-fg">
                                                    {{ $item->statusLabel() }}
                                                </span>
                                            @endif
                                        </div>
                                        <p class="text-xs text-navy-ink" data-katex-render>
                                            {{ $excerpt !== '' ? $excerpt : '[Soal berbasis gambar]' }}
                                        </p>
                                    </div>

                                    @unless ($isPublished)
                                        <div class="flex shrink-0 items-center gap-1">
                                            @if ($index > 0)
                                                <form method="POST" action="{{ route('admin.packages.questions.reorder', $package) }}">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="subtest" value="{{ $activeSubtest }}">
                                                    <input type="hidden" name="move_question_id" value="{{ $item->id }}">
                                                    <input type="hidden" name="direction" value="up">
                                                    <button
                                                        type="submit"
                                                        aria-label="Naikkan urutan soal {{ $item->pivot->position }}"
                                                        class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-line text-xs font-bold text-heading hover:bg-mist"
                                                    >
                                                        &uarr;
                                                    </button>
                                                </form>
                                            @endif

                                            @if ($index < $selectedQuestions->count() - 1)
                                                <form method="POST" action="{{ route('admin.packages.questions.reorder', $package) }}">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="subtest" value="{{ $activeSubtest }}">
                                                    <input type="hidden" name="move_question_id" value="{{ $item->id }}">
                                                    <input type="hidden" name="direction" value="down">
                                                    <button
                                                        type="submit"
                                                        aria-label="Turunkan urutan soal {{ $item->pivot->position }}"
                                                        class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-line text-xs font-bold text-heading hover:bg-mist"
                                                    >
                                                        &darr;
                                                    </button>
                                                </form>
                                            @endif

                                            <form method="POST" action="{{ route('admin.packages.questions.detach', [$package, $item]) }}">
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="subtest" value="{{ $activeSubtest }}">
                                                <button
                                                    type="submit"
                                                    class="inline-flex h-8 items-center rounded-md border border-status-error-border bg-status-error-bg px-2.5 text-xs font-semibold text-status-error-fg hover:opacity-90"
                                                >
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    @endunless
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-auth.card>

            {{-- Kolom Kanan: Pilih Soal Siap Dipakai --}}
            <x-auth.card
                title="Bank Soal Siap Dipakai ({{ strtoupper($activeSubtest) }})"
                subtitle="Hanya menampilkan soal berstatus Siap Dipakai yang belum masuk paket ini."
            >
                <form method="GET" action="{{ route('admin.packages.questions.edit', $package) }}" class="mb-4 grid grid-cols-1 gap-2 sm:grid-cols-3">
                    <input type="hidden" name="subtest" value="{{ $activeSubtest }}">

                    <select
                        name="sub_material_id"
                        class="rounded-lg border border-line bg-surface px-3 py-2 text-xs text-navy-ink focus:border-navy focus:outline-none dark:focus:border-yellow"
                    >
                        <option value="">Semua sub materi</option>
                        @foreach ($subMaterials as $sm)
                            <option value="{{ $sm->id }}" @selected((int) $filters['sub_material_id'] === $sm->id)>
                                {{ $sm->name }}
                            </option>
                        @endforeach
                    </select>

                    <input
                        type="search"
                        name="q"
                        value="{{ $filters['q'] }}"
                        placeholder="Cari teks soal..."
                        class="rounded-lg border border-line bg-surface px-3 py-2 text-xs text-navy-ink placeholder:text-slate-muted focus:border-navy focus:outline-none dark:focus:border-yellow"
                    >

                    <button
                        type="submit"
                        class="inline-flex min-h-9 items-center justify-center rounded-lg border border-line px-3 py-2 text-xs font-semibold text-heading transition-colors hover:bg-mist"
                    >
                        Filter
                    </button>
                </form>

                @if ($availableQuestions->isEmpty())
                    <p class="rounded-xl border border-line bg-mist px-4 py-8 text-center text-sm text-slate-body">
                        Tidak ada soal {{ strtoupper($activeSubtest) }} berstatus Siap Dipakai yang tersedia.
                    </p>
                @else
                    <form method="POST" action="{{ route('admin.packages.questions.attach', $package) }}" class="space-y-3">
                        @csrf
                        <input type="hidden" name="subtest" value="{{ $activeSubtest }}">

                        <div class="space-y-2.5">
                            @foreach ($availableQuestions as $item)
                                @php($excerpt = \Illuminate\Support\Str::limit(trim(strip_tags((string) $item->body)), 130))
                                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-line bg-surface p-3.5 transition-colors hover:bg-mist">
                                    <input
                                        type="checkbox"
                                        name="question_ids[]"
                                        value="{{ $item->id }}"
                                        @disabled($isPublished)
                                        class="mt-0.5 h-4 w-4 rounded border-line"
                                    >
                                    <div class="min-w-0 flex-1 space-y-1">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="font-mono text-xs font-semibold text-slate-muted tabular-nums">#{{ $item->id }}</span>
                                            <span class="rounded border border-line bg-mist px-2 py-0.5 text-xs font-semibold text-navy-ink">
                                                {{ $item->subMaterial?->name }}
                                            </span>
                                        </div>
                                        <p class="text-xs text-navy-ink" data-katex-render>
                                            {{ $excerpt !== '' ? $excerpt : '[Soal berbasis gambar]' }}
                                        </p>
                                    </div>
                                </label>
                            @endforeach
                        </div>

                        @unless ($isPublished)
                            <div class="pt-2">
                                <x-auth.button :full-width="false" loading-text="Menambahkan...">
                                    Tambahkan Soal Terpilih ke Paket
                                </x-auth.button>
                            </div>
                        @endunless
                    </form>

                    @if ($availableQuestions->hasPages())
                        <div class="mt-4">
                            {{ $availableQuestions->links() }}
                        </div>
                    @endif
                @endif
            </x-auth.card>
        </div>
    </div>
</x-auth.layout>
