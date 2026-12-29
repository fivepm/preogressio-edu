@php
    $openCreateModal = $errors->hasAny(['name', 'username', 'password']);
    $openResetModal = $errors->has('new_password');
@endphp

<x-admin.layout
    title="Operator Soal"
    subtitle="Kelola akun operator pembuat dan pengelola bank soal SKD."
    description="Panel admin untuk membuat, menonaktifkan, dan mengatur ulang password operator soal."
    active="operators"
>
    <x-slot:headerActions>
        <button
            type="button"
            data-modal-open="modal-create-operator"
            class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:text-navy dark:hover:bg-gold-deep"
        >
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/>
            </svg>
            <span>Tambah Operator</span>
        </button>
    </x-slot:headerActions>

    @if ($operators->isEmpty())
        <div class="rounded-2xl border border-line bg-card px-6 py-12 text-center">
            <p class="font-display text-base font-bold text-heading">Belum ada akun operator soal</p>
            <p class="mt-1 text-sm text-slate-body">Klik tombol Tambah Operator untuk membuat akun tim pembuat soal pertama.</p>
            <div class="mt-5">
                <button
                    type="button"
                    data-modal-open="modal-create-operator"
                    class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:text-navy dark:hover:bg-gold-deep"
                >
                    Tambah Operator
                </button>
            </div>
        </div>
    @else
        <div tabindex="0" role="region" aria-label="Daftar operator soal" class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Nama Operator</th>
                        <th scope="col">Username</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($operators as $operator)
                        <tr>
                            <td class="font-semibold text-heading">
                                {{ $operator->name }}
                            </td>
                            <td>
                                <code class="rounded bg-mist px-2 py-0.5 text-xs font-semibold text-navy-ink">{{ $operator->username }}</code>
                            </td>
                            <td>
                                @if ($operator->is_active)
                                    <span class="inline-flex items-center rounded-md border border-status-success-border bg-status-success-bg px-2.5 py-0.5 text-xs font-semibold text-status-success-fg">
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-md border border-status-error-border bg-status-error-bg px-2.5 py-0.5 text-xs font-semibold text-status-error-fg">
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td>
                                <div class="flex flex-wrap items-center justify-end gap-2">
                                    <button
                                        type="button"
                                        data-reset-operator-btn
                                        data-action="{{ route('admin.operators.reset-password', $operator) }}"
                                        data-operator-label="{{ $operator->name }} ({{ $operator->username }})"
                                        class="inline-flex min-h-9 items-center justify-center rounded-lg border border-line px-3 py-1.5 text-xs font-semibold text-heading transition-colors hover:bg-mist"
                                    >
                                        Reset Password
                                    </button>

                                    <form method="POST" action="{{ route('admin.operators.toggle', $operator) }}" data-loading-form>
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            data-submit-button
                                            data-loading-text="Memperbarui..."
                                            class="inline-flex min-h-9 items-center justify-center rounded-lg border px-3 py-1.5 text-xs font-semibold transition-colors {{ $operator->is_active ? 'border-status-error-border bg-status-error-bg text-status-error-fg hover:opacity-90' : 'border-line text-heading hover:bg-mist' }}"
                                        >
                                            <span data-button-label>{{ $operator->is_active ? 'Nonaktifkan' : 'Aktifkan Kembali' }}</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- Modal Tambah Operator --}}
    <dialog
        id="modal-create-operator"
        closedby="any"
        aria-labelledby="modal-create-operator-title"
        @if ($openCreateModal) data-auto-open="true" @endif
        class="progressio-modal m-auto w-[min(92vw,34rem)] rounded-2xl border border-line bg-card p-0 text-navy-ink shadow-xl"
    >
        <div class="flex items-center justify-between gap-3 border-b border-line px-6 py-4">
            <div>
                <h1 id="modal-create-operator-title" class="font-display text-lg font-bold text-heading">
                    Tambah Operator Soal
                </h1>
                <p class="mt-0.5 text-xs text-slate-body">
                    Buat akun operator baru untuk tim pembuat dan pengelola soal SKD.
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

        <form method="POST" action="{{ route('admin.operators.store') }}" data-loading-form class="space-y-4 p-6">
            @csrf

            <x-auth.input
                name="name"
                label="Nama operator"
                placeholder="Contoh: Tim Soal TIU"
                required
            />

            <x-auth.input
                name="username"
                label="Username"
                placeholder="Contoh: operator_tiu"
                hint="Huruf, angka, tanda hubung, atau garis bawah."
                required
            />

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-auth.input
                    name="password"
                    label="Password awal"
                    type="password"
                    autocomplete="new-password"
                    placeholder="Minimal 8 karakter"
                    hint="Minimal 8 karakter, kombinasi huruf dan angka."
                    required
                />

                <x-auth.input
                    name="password_confirmation"
                    label="Konfirmasi password"
                    type="password"
                    autocomplete="new-password"
                    placeholder="Ulangi password"
                    required
                />
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2.5 border-t border-line pt-4">
                <button
                    type="button"
                    data-modal-close
                    class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line px-4 py-2 text-sm font-semibold text-heading transition-colors hover:bg-mist"
                >
                    Batal
                </button>
                <x-auth.button :full-width="false" loading-text="Menyimpan operator...">
                    Buat Akun Operator
                </x-auth.button>
            </div>
        </form>
    </dialog>

    {{-- Modal Reset Password Operator --}}
    <dialog
        id="modal-reset-operator-password"
        closedby="any"
        aria-labelledby="modal-reset-operator-title"
        @if ($openResetModal) data-auto-open="true" @endif
        class="progressio-modal m-auto w-[min(92vw,30rem)] rounded-2xl border border-line bg-card p-0 text-navy-ink shadow-xl"
    >
        <div class="flex items-center justify-between gap-3 border-b border-line px-6 py-4">
            <div>
                <h1 id="modal-reset-operator-title" class="font-display text-lg font-bold text-heading">
                    Reset Password Operator
                </h1>
                <p class="mt-0.5 text-xs text-slate-body" data-reset-operator-label>
                    {{ old('_reset_operator_label', '') }}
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

        <form
            method="POST"
            action="{{ old('_reset_operator_action', '#') }}"
            data-loading-form
            class="space-y-4 p-6"
        >
            @csrf
            @method('PATCH')

            <x-auth.input
                name="new_password"
                id="modal-new-password"
                label="Password baru"
                type="password"
                autocomplete="new-password"
                placeholder="Minimal 8 karakter"
                hint="Minimal 8 karakter, kombinasi huruf dan angka."
                required
            />

            <x-auth.input
                name="new_password_confirmation"
                id="modal-new-password-confirm"
                label="Konfirmasi password baru"
                type="password"
                autocomplete="new-password"
                placeholder="Ulangi password baru"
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
                    Simpan Password Baru
                </x-auth.button>
            </div>
        </form>
    </dialog>
</x-admin.layout>
