@php
    $openCreateModal = $errors->hasAny(['subtest', 'name']) && old('_form') === 'create_sub_material';
    $subtestTabs = [
        '' => ['label' => 'Semua', 'count' => $countsBySubtest['all']],
        'twk' => ['label' => 'TWK', 'count' => $countsBySubtest['twk']],
        'tiu' => ['label' => 'TIU', 'count' => $countsBySubtest['tiu']],
        'tkp' => ['label' => 'TKP', 'count' => $countsBySubtest['tkp']],
    ];
@endphp

<x-admin.layout
    title="Sub Materi"
    subtitle="Kelola daftar sub materi TWK, TIU, dan TKP untuk bank soal dan penyusunan paket."
    description="Panel admin untuk menambah, mengubah, dan menghapus sub materi SKD."
    active="sub-materials"
>
    <x-slot:headerActions>
        <button
            type="button"
            data-modal-open="modal-create-sub-material"
            class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:text-navy dark:hover:bg-gold-deep"
        >
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/>
            </svg>
            <span>Tambah Sub Materi</span>
        </button>
    </x-slot:headerActions>

    @if ($errors->any() && old('_form') !== 'create_sub_material')
        <x-auth.alert type="error">
            {{ $errors->first() }}
        </x-auth.alert>
    @endif

    <div class="flex flex-col gap-3 rounded-2xl border border-line bg-card p-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap items-center gap-1.5">
            @foreach ($subtestTabs as $key => $tab)
                @php($isActive = $filters['subtest'] === $key)
                <a
                    href="{{ route('admin.sub-materials.index', array_filter(['subtest' => $key, 'q' => $filters['q']])) }}"
                    @if ($isActive) aria-current="page" @endif
                    class="inline-flex min-h-9 items-center gap-2 rounded-lg px-3 py-1.5 text-xs font-semibold transition-colors {{ $isActive ? 'bg-navy text-white dark:bg-yellow dark:text-navy' : 'border border-line text-heading hover:bg-mist' }}"
                >
                    <span>{{ $tab['label'] }}</span>
                    <span class="rounded px-1.5 py-0.5 text-[11px] tabular-nums {{ $isActive ? 'bg-white/20 text-white dark:bg-navy/15 dark:text-navy' : 'bg-mist text-slate-muted' }}">
                        {{ $tab['count'] }}
                    </span>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.sub-materials.index') }}" class="flex items-center gap-2">
            @if ($filters['subtest'] !== '')
                <input type="hidden" name="subtest" value="{{ $filters['subtest'] }}">
            @endif
            <input
                type="search"
                name="q"
                value="{{ $filters['q'] }}"
                placeholder="Cari nama sub materi..."
                class="min-h-9 w-full rounded-lg border border-line bg-surface px-3 py-1.5 text-xs text-navy-ink placeholder:text-slate-muted focus:border-navy focus:outline-none sm:w-56 dark:focus:border-yellow"
            >
            <button
                type="submit"
                class="inline-flex min-h-9 shrink-0 items-center justify-center rounded-lg border border-line px-3 py-1.5 text-xs font-semibold text-heading transition-colors hover:bg-mist"
            >
                Cari
            </button>
        </form>
    </div>

    @if ($subMaterials->isEmpty())
        <div class="rounded-2xl border border-line bg-card px-6 py-12 text-center">
            <p class="font-display text-base font-bold text-heading">Belum ada sub materi yang cocok</p>
            <p class="mt-1 text-sm text-slate-body">Tambahkan sub materi baru atau ubah filter pencarian.</p>
        </div>
    @else
        <div tabindex="0" role="region" aria-label="Daftar sub materi" class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Subtes</th>
                        <th scope="col">Nama Sub Materi</th>
                        <th scope="col">Jumlah Soal</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($subMaterials as $sm)
                        <tr>
                            <td class="whitespace-nowrap">
                                <span class="inline-flex items-center rounded-md border border-line bg-mist px-2.5 py-0.5 text-xs font-bold text-heading">
                                    {{ $sm->subtestLabel() }}
                                </span>
                            </td>
                            <td class="font-semibold text-heading">
                                {{ $sm->name }}
                            </td>
                            <td class="whitespace-nowrap text-xs text-slate-body tabular-nums">
                                {{ $sm->questions_count }} soal
                            </td>
                            <td class="whitespace-nowrap">
                                <div class="flex items-center justify-end gap-2">
                                    <button
                                        type="button"
                                        data-edit-submaterial-btn
                                        data-action="{{ route('admin.sub-materials.update', $sm) }}"
                                        data-subtest="{{ $sm->subtest }}"
                                        data-name="{{ $sm->name }}"
                                        data-questions-count="{{ $sm->questions_count }}"
                                        class="inline-flex min-h-9 items-center justify-center rounded-lg border border-line px-3 py-1.5 text-xs font-semibold text-heading transition-colors hover:bg-mist"
                                    >
                                        Ubah
                                    </button>

                                    @if ($sm->questions_count === 0)
                                        <form method="POST" action="{{ route('admin.sub-materials.destroy', $sm) }}" data-loading-form>
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                data-submit-button
                                                data-loading-text="Menghapus..."
                                                class="inline-flex min-h-9 items-center justify-center rounded-lg border border-status-error-border bg-status-error-bg px-3 py-1.5 text-xs font-semibold text-status-error-fg transition-opacity hover:opacity-90"
                                            >
                                                <span data-button-label>Hapus</span>
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-muted" title="Sub materi masih digunakan oleh soal">
                                            Dipakai
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- Modal Tambah Sub Materi --}}
    <dialog
        id="modal-create-sub-material"
        closedby="any"
        aria-labelledby="modal-create-sub-material-title"
        @if ($openCreateModal) data-auto-open="true" @endif
        class="progressio-modal m-auto w-[min(92vw,30rem)] rounded-2xl border border-line bg-card p-0 text-navy-ink shadow-xl"
    >
        <div class="flex items-center justify-between gap-3 border-b border-line px-6 py-4">
            <div>
                <h1 id="modal-create-sub-material-title" class="font-display text-lg font-bold text-heading">
                    Tambah Sub Materi
                </h1>
                <p class="mt-0.5 text-xs text-slate-body">
                    Sub materi baru akan langsung tersedia di editor soal operator dan penyusunan paket.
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

        <form method="POST" action="{{ route('admin.sub-materials.store') }}" data-loading-form class="space-y-4 p-6">
            @csrf
            <input type="hidden" name="_form" value="create_sub_material">

            <x-auth.select name="subtest" label="Subtes" required>
                <option value="twk" @selected(old('subtest', $filters['subtest'] ?: 'twk') === 'twk')>TWK</option>
                <option value="tiu" @selected(old('subtest', $filters['subtest']) === 'tiu')>TIU</option>
                <option value="tkp" @selected(old('subtest', $filters['subtest']) === 'tkp')>TKP</option>
            </x-auth.select>

            <x-auth.input
                name="name"
                label="Nama sub materi"
                placeholder="Contoh: Penalaran Logis"
                required
            />

            <div class="flex flex-wrap items-center justify-end gap-2.5 border-t border-line pt-4">
                <button
                    type="button"
                    data-modal-close
                    class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line px-4 py-2 text-sm font-semibold text-heading transition-colors hover:bg-mist"
                >
                    Batal
                </button>
                <x-auth.button :full-width="false" loading-text="Menyimpan...">
                    Simpan Sub Materi
                </x-auth.button>
            </div>
        </form>
    </dialog>

    {{-- Modal Ubah Sub Materi --}}
    <dialog
        id="modal-edit-sub-material"
        closedby="any"
        aria-labelledby="modal-edit-sub-material-title"
        class="progressio-modal m-auto w-[min(92vw,30rem)] rounded-2xl border border-line bg-card p-0 text-navy-ink shadow-xl"
    >
        <div class="flex items-center justify-between gap-3 border-b border-line px-6 py-4">
            <div>
                <h1 id="modal-edit-sub-material-title" class="font-display text-lg font-bold text-heading">
                    Ubah Sub Materi
                </h1>
                <p class="mt-0.5 text-xs text-slate-body">
                    Perubahan nama akan langsung berlaku pada seluruh soal terkait.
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

        <form method="POST" action="#" data-loading-form class="space-y-4 p-6">
            @csrf
            @method('PUT')
            <input type="hidden" name="subtest" value="" data-subtest-hidden disabled>

            <div class="space-y-1.5">
                <label for="edit-submaterial-subtest" class="block text-sm font-semibold text-navy-ink">
                    Subtes
                </label>
                <select
                    id="edit-submaterial-subtest"
                    name="subtest"
                    required
                    class="w-full rounded-lg border border-line bg-surface px-3.5 py-2.5 text-sm text-navy-ink focus:border-navy focus:outline-none disabled:opacity-60 dark:focus:border-yellow"
                >
                    <option value="twk">TWK</option>
                    <option value="tiu">TIU</option>
                    <option value="tkp">TKP</option>
                </select>
                <p class="hidden text-xs text-slate-muted" data-subtest-lock-note>
                    Subtes dikunci karena sub materi ini sudah digunakan pada bank soal.
                </p>
            </div>

            <x-auth.input
                name="name"
                id="edit-submaterial-name"
                label="Nama sub materi"
                required
            />

            <div class="flex flex-wrap items-center justify-end gap-2.5 border-t border-line pt-4">
                <button
                    type="button"
                    data-modal-close
                    class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line px-4 py-2 text-sm font-semibold text-heading transition-colors hover:bg-mist"
                >
                    Batal
                </button>
                <x-auth.button :full-width="false" loading-text="Menyimpan...">
                    Simpan Perubahan
                </x-auth.button>
            </div>
        </form>
    </dialog>
</x-admin.layout>
