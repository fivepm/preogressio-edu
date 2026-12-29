<x-auth.layout
    title="Kelola Operator Soal"
    description="Panel admin untuk membuat, menonaktifkan, dan mengatur ulang password operator soal."
    max-width="max-w-4xl"
>
    <x-slot:headerActions>
        <form method="POST" action="{{ route('admin.logout') }}" data-loading-form>
            @csrf
            <x-auth.button variant="secondary" :full-width="false" loading-text="Keluar...">
                Keluar Admin
            </x-auth.button>
        </form>
    </x-slot:headerActions>

    <div class="space-y-6">
        <x-admin.nav active="operators" />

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
            title="Tambah Operator Soal"
            subtitle="Buat akun operator baru untuk tim pembuat dan pengelola soal SKD."
        >
            <form method="POST" action="{{ route('admin.operators.store') }}" data-loading-form class="space-y-4">
                @csrf

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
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
                </div>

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

                <div class="pt-1 sm:w-fit">
                    <x-auth.button :full-width="false" loading-text="Menyimpan operator...">
                        Buat Akun Operator
                    </x-auth.button>
                </div>
            </form>
        </x-auth.card>

        <x-auth.card
            title="Daftar Operator Soal"
            subtitle="Aktifkan, nonaktifkan, atau atur ulang password akun operator yang terdaftar."
        >
            @if ($operators->isEmpty())
                <p class="rounded-xl border border-line bg-mist px-4 py-6 text-center text-sm text-slate-body">
                    Belum ada akun operator soal yang dibuat.
                </p>
            @else
                <div class="space-y-4">
                    @foreach ($operators as $operator)
                        <div class="rounded-xl border border-line bg-surface p-4 sm:p-5">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h2 class="font-display text-base font-bold text-heading">
                                            {{ $operator->name }}
                                        </h2>
                                        @if ($operator->is_active)
                                            <span class="inline-flex items-center rounded-md border border-status-success-border bg-status-success-bg px-2.5 py-0.5 text-xs font-semibold text-status-success-fg">
                                                Aktif
                                            </span>
                                        @else
                                            <span class="inline-flex items-center rounded-md border border-status-error-border bg-status-error-bg px-2.5 py-0.5 text-xs font-semibold text-status-error-fg">
                                                Nonaktif
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-sm text-slate-muted">
                                        Username: <span class="font-semibold text-navy-ink">{{ $operator->username }}</span>
                                    </p>
                                </div>

                                <form method="POST" action="{{ route('admin.operators.toggle', $operator) }}" data-loading-form>
                                    @csrf
                                    @method('PATCH')
                                    <x-auth.button
                                        :variant="$operator->is_active ? 'danger' : 'secondary'"
                                        :full-width="false"
                                        loading-text="Memperbarui..."
                                    >
                                        {{ $operator->is_active ? 'Nonaktifkan' : 'Aktifkan Kembali' }}
                                    </x-auth.button>
                                </form>
                            </div>

                            <details class="mt-4 border-t border-line pt-3">
                                <summary class="text-sm font-semibold text-heading hover:underline">
                                    Reset password operator ini
                                </summary>

                                <form
                                    method="POST"
                                    action="{{ route('admin.operators.reset-password', $operator) }}"
                                    data-loading-form
                                    class="mt-4 space-y-3"
                                >
                                    @csrf
                                    @method('PATCH')

                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        <x-auth.input
                                            name="new_password"
                                            id="new-password-{{ $operator->id }}"
                                            label="Password baru"
                                            type="password"
                                            autocomplete="new-password"
                                            placeholder="Minimal 8 karakter"
                                            required
                                        />

                                        <x-auth.input
                                            name="new_password_confirmation"
                                            id="new-password-confirm-{{ $operator->id }}"
                                            label="Konfirmasi password baru"
                                            type="password"
                                            autocomplete="new-password"
                                            placeholder="Ulangi password baru"
                                            required
                                        />
                                    </div>

                                    <div class="sm:w-fit">
                                        <x-auth.button :full-width="false" loading-text="Menyimpan...">
                                            Simpan Password Baru
                                        </x-auth.button>
                                    </div>
                                </form>
                            </details>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-auth.card>
    </div>
</x-auth.layout>
