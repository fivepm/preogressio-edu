@php
    $openCreateModal = $errors->hasAny(['name', 'username', 'password']);
    $openResetModal = $errors->has('new_password');
@endphp

<x-admin.layout
    title="Akun Master"
    subtitle="Kelola akun master (pengajar/mentor) untuk mengakses pembahasan paket try out terbit."
    description="Panel admin untuk membuat, menonaktifkan, dan mengatur ulang password akun master."
    active="masters"
>
    <x-slot:headerActions>
        <button
            type="button"
            data-modal-open="modal-create-master"
            class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:text-navy dark:hover:bg-gold-deep"
        >
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/>
            </svg>
            <span>Tambah Akun Master</span>
        </button>
    </x-slot:headerActions>

    @if ($masters->isEmpty())
        <div class="rounded-2xl border border-line bg-card px-6 py-12 text-center">
            <p class="font-display text-base font-bold text-heading">Belum ada akun master</p>
            <p class="mt-1 text-sm text-slate-body">Klik tombol Tambah Akun Master untuk membuat akun pengajar atau mentor pertama.</p>
            <div class="mt-5">
                <button
                    type="button"
                    data-modal-open="modal-create-master"
                    class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:text-navy dark:hover:bg-gold-deep"
                >
                    Tambah Akun Master
                </button>
            </div>
        </div>
    @else
        <div tabindex="0" role="region" aria-label="Daftar akun master" class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Nama Akun Master</th>
                        <th scope="col">Username</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($masters as $master)
                        <tr>
                            <td class="font-semibold text-heading">
                                {{ $master->name }}
                            </td>
                            <td>
                                <code class="rounded bg-mist px-2 py-0.5 text-xs font-semibold text-navy-ink">{{ $master->username }}</code>
                            </td>
                            <td>
                                @if ($master->is_active)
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
                                        data-reset-master-btn
                                        data-action="{{ route('admin.masters.reset-password', $master) }}"
                                        data-master-label="{{ $master->name }} ({{ $master->username }})"
                                        class="inline-flex min-h-9 items-center justify-center rounded-lg border border-line px-3 py-1.5 text-xs font-semibold text-heading transition-colors hover:bg-mist"
                                    >
                                        Reset Password
                                    </button>

                                    <form method="POST" action="{{ route('admin.masters.toggle', $master) }}" data-loading-form>
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            data-submit-button
                                            data-loading-text="Memperbarui..."
                                            class="inline-flex min-h-9 items-center justify-center rounded-lg border px-3 py-1.5 text-xs font-semibold transition-colors {{ $master->is_active ? 'border-status-error-border bg-status-error-bg text-status-error-fg hover:opacity-90' : 'border-line text-heading hover:bg-mist' }}"
                                        >
                                            <span data-button-label>{{ $master->is_active ? 'Nonaktifkan' : 'Aktifkan Kembali' }}</span>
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

    {{-- Modal Tambah Akun Master --}}
    <dialog
        id="modal-create-master"
        closedby="any"
        aria-labelledby="modal-create-master-title"
        @if ($openCreateModal) data-auto-open="true" @endif
        class="progressio-modal m-auto w-[min(92vw,34rem)] rounded-2xl border border-line bg-card p-0 text-navy-ink shadow-xl"
    >
        <div class="flex items-center justify-between gap-3 border-b border-line px-6 py-4">
            <div>
                <h2 id="modal-create-master-title" class="font-display text-lg font-bold text-heading">
                    Tambah Akun Master
                </h2>
                <p class="mt-0.5 text-xs text-slate-body">
                    Buat akun master baru untuk mengakses pembahasan paket try out terbit.
                </p>
            </div>
            <button
                type="button"
                data-modal-close
                aria-label="Tutup modal"
                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-line text-heading hover:bg-mist"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 6 6 18M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form method="POST" action="{{ route('admin.masters.store') }}" data-loading-form class="space-y-4 px-6 py-5">
            @csrf

            <x-auth.input
                name="name"
                label="Nama lengkap"
                placeholder="Contoh: Mentor SKD Progressio"
                :value="$openCreateModal ? old('name') : ''"
                required
            />

            <x-auth.input
                name="username"
                label="Username"
                placeholder="Contoh: master_twk"
                hint="Huruf kecil, angka, tanda hubung (-), atau garis bawah (_)."
                :value="$openCreateModal ? old('username') : ''"
                required
            />

            <x-auth.input
                name="password"
                label="Password awal"
                type="password"
                placeholder="Minimal 8 karakter, huruf dan angka"
                required
            />

            <x-auth.input
                name="password_confirmation"
                label="Ulangi password"
                type="password"
                placeholder="Ketik ulang password awal"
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
                    Buat Akun Master
                </x-auth.button>
            </div>
        </form>
    </dialog>

    {{-- Modal Reset Password Akun Master --}}
    <dialog
        id="modal-reset-master-password"
        closedby="any"
        aria-labelledby="modal-reset-master-title"
        @if ($openResetModal) data-auto-open="true" @endif
        class="progressio-modal m-auto w-[min(92vw,30rem)] rounded-2xl border border-line bg-card p-0 text-navy-ink shadow-xl"
    >
        <div class="flex items-center justify-between gap-3 border-b border-line px-6 py-4">
            <div>
                <h2 id="modal-reset-master-title" class="font-display text-lg font-bold text-heading">
                    Reset Password Akun Master
                </h2>
                <p data-reset-master-label class="mt-0.5 text-xs font-semibold text-slate-body">
                    Atur ulang password akun master
                </p>
            </div>
            <button
                type="button"
                data-modal-close
                aria-label="Tutup modal"
                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-line text-heading hover:bg-mist"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 6 6 18M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form method="POST" action="#" data-loading-form class="space-y-4 px-6 py-5">
            @csrf
            @method('PATCH')

            <x-auth.input
                name="new_password"
                label="Password baru"
                type="password"
                placeholder="Minimal 8 karakter, huruf dan angka"
                required
            />

            <x-auth.input
                name="new_password_confirmation"
                label="Ulangi password baru"
                type="password"
                placeholder="Ketik ulang password baru"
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
