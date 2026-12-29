@php
    $photoUrl = $user->profilePhotoUrl();
    $hasPassword = $user->hasPassword();
@endphp

<x-user.layout
    title="Profil Saya"
    description="Lihat dan perbarui detail profil, foto profil, dan password akun peserta."
    active="profile"
    max-width="max-w-5xl"
>
    <div class="space-y-6">
        <div class="space-y-1">
            <h1 class="font-display text-2xl font-bold text-heading sm:text-3xl">
                Profil Saya
            </h1>
            <p class="text-sm text-slate-body">
                Kelola informasi akun, foto profil, dan keamanan password kamu.
            </p>
        </div>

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

        {{-- Kartu Ringkasan Detail Profil --}}
        <section class="rounded-2xl border border-line bg-card p-5 shadow-xs sm:p-6">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
                <div class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-full border-2 border-navy/25 bg-ice text-heading dark:border-yellow/50 dark:bg-mist">
                    @if ($photoUrl)
                        <img
                            src="{{ $photoUrl }}"
                            alt="{{ $user->name }}"
                            class="h-full w-full object-cover"
                        >
                    @else
                        <svg class="h-10 w-10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                            <circle cx="12" cy="7" r="4"/>
                        </svg>
                    @endif
                </div>

                <div class="min-w-0 flex-1 space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="font-display text-xl font-bold text-heading">
                            {{ $user->name }}
                        </h2>
                        @if ($user->google_id)
                            <span class="inline-flex items-center rounded-md border border-line bg-mist px-2.5 py-0.5 text-xs font-semibold text-navy-ink">
                                Terhubung Google
                            </span>
                        @endif
                    </div>
                    <p class="text-sm text-slate-body">{{ $user->email }}</p>
                    <div class="flex flex-wrap gap-x-5 gap-y-1 pt-1 text-xs text-slate-muted">
                        <span>WhatsApp: <strong class="font-semibold text-navy-ink tabular-nums">{{ $user->phone ?: '-' }}</strong></span>
                        <span>Jenis Kelamin: <strong class="font-semibold text-navy-ink">{{ $user->genderLabel() }}</strong></span>
                        <span>Tanggal Lahir: <strong class="font-semibold text-navy-ink tabular-nums">{{ $user->birth_date ? $user->birth_date->translatedFormat('d F Y') : '-' }}</strong></span>
                        <span>Paket Dimiliki: <strong class="font-semibold text-navy-ink tabular-nums">{{ $activePackagesCount }}</strong></span>
                    </div>
                </div>
            </div>
        </section>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
            {{-- Kolom Kiri: Ubah Data Profil --}}
            <div class="lg:col-span-7">
                <x-auth.card
                    title="Ubah Data Profil"
                    subtitle="Perbarui nama lengkap, nomor WhatsApp, jenis kelamin, atau tanggal lahir."
                >
                    <form method="POST" action="{{ route('profile.update') }}" data-loading-form class="space-y-4">
                        @csrf
                        @method('PUT')

                        <x-auth.input
                            name="name"
                            label="Nama lengkap"
                            :value="old('name', $user->name)"
                            required
                        />

                        <div class="space-y-1.5">
                            <label for="profile-email-readonly" class="block text-sm font-semibold text-navy-ink">
                                Email
                            </label>
                            <input
                                id="profile-email-readonly"
                                type="email"
                                value="{{ $user->email }}"
                                disabled
                                class="w-full rounded-lg border border-line bg-mist px-3.5 py-2.5 text-sm text-slate-muted"
                            >
                            <p class="text-xs text-slate-muted">
                                Email akun tidak dapat diubah untuk menjaga keamanan riwayat akses.
                            </p>
                        </div>

                        <x-auth.input
                            name="phone"
                            label="Nomor WhatsApp"
                            type="tel"
                            :value="old('phone', $user->phone)"
                            placeholder="Contoh: 081234567890"
                            hint="Gunakan format 08 atau 62."
                            required
                        />

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <x-auth.select name="gender" label="Jenis kelamin" required>
                                <option value="L" @selected(old('gender', $user->gender) === 'L')>Laki-laki</option>
                                <option value="P" @selected(old('gender', $user->gender) === 'P')>Perempuan</option>
                            </x-auth.select>

                            <x-auth.input
                                name="birth_date"
                                label="Tanggal lahir"
                                type="date"
                                :value="old('birth_date', $user->birth_date?->format('Y-m-d'))"
                                required
                            />
                        </div>

                        <div class="pt-1 sm:w-fit">
                            <x-auth.button :full-width="false" loading-text="Menyimpan profil...">
                                Simpan Perubahan Profil
                            </x-auth.button>
                        </div>
                    </form>
                </x-auth.card>
            </div>

            {{-- Kolom Kanan: Foto Profil & Ganti Password --}}
            <div class="space-y-6 lg:col-span-5">
                <x-auth.card
                    title="Ganti Foto Profil"
                    subtitle="Format JPG, PNG, atau WebP, maksimal 2 MB."
                >
                    <form
                        method="POST"
                        action="{{ route('profile.photo.update') }}"
                        enctype="multipart/form-data"
                        data-loading-form
                        class="space-y-4"
                    >
                        @csrf

                        <div class="space-y-1.5">
                            <label for="profile-photo-input" class="block text-sm font-semibold text-navy-ink">
                                Pilih foto baru
                            </label>
                            <input
                                id="profile-photo-input"
                                type="file"
                                name="photo"
                                accept="image/jpeg,image/png,image/webp"
                                required
                                class="block w-full rounded-lg border border-line bg-surface p-2 text-sm text-slate-body file:mr-3 file:rounded-lg file:border-0 file:bg-navy file:px-3.5 file:py-2 file:text-xs file:font-semibold file:text-white dark:file:bg-yellow dark:file:text-navy"
                            >
                            @error('photo')
                                <p class="text-xs font-medium text-status-error-fg">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex flex-wrap items-center gap-2.5">
                            <x-auth.button :full-width="false" loading-text="Mengunggah foto...">
                                Simpan Foto
                            </x-auth.button>
                        </div>
                    </form>

                    @if ($photoUrl)
                        <form method="POST" action="{{ route('profile.photo.destroy') }}" data-loading-form class="mt-3 border-t border-line pt-3">
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                data-submit-button
                                data-loading-text="Menghapus..."
                                class="inline-flex min-h-9 items-center justify-center rounded-lg border border-status-error-border bg-status-error-bg px-3.5 py-1.5 text-xs font-semibold text-status-error-fg transition-opacity hover:opacity-90"
                            >
                                <span data-button-label>Hapus Foto Profil</span>
                            </button>
                        </form>
                    @endif
                </x-auth.card>

                <x-auth.card
                    :title="$hasPassword ? 'Ganti Password' : 'Buat Password Akun'"
                    :subtitle="$hasPassword ? 'Gunakan kombinasi huruf dan angka minimal 8 karakter.' : 'Akun kamu masuk lewat Google. Kamu dapat membuat password agar juga bisa login dengan email.'"
                >
                    <form method="POST" action="{{ route('profile.password.update') }}" data-loading-form class="space-y-4">
                        @csrf
                        @method('PUT')

                        @if ($hasPassword)
                            <x-auth.input
                                name="current_password"
                                id="current-password"
                                label="Password saat ini"
                                type="password"
                                autocomplete="current-password"
                                placeholder="Masukkan password saat ini"
                                required
                            />
                        @endif

                        <x-auth.input
                            name="new_password"
                            id="new-password"
                            label="Password baru"
                            type="password"
                            autocomplete="new-password"
                            placeholder="Minimal 8 karakter"
                            hint="Kombinasi huruf dan angka, minimal 8 karakter."
                            required
                        />

                        <x-auth.input
                            name="new_password_confirmation"
                            id="new-password-confirmation"
                            label="Konfirmasi password baru"
                            type="password"
                            autocomplete="new-password"
                            placeholder="Ulangi password baru"
                            required
                        />

                        <div class="pt-1 sm:w-fit">
                            <x-auth.button :full-width="false" loading-text="Menyimpan password...">
                                {{ $hasPassword ? 'Simpan Password Baru' : 'Buat Password' }}
                            </x-auth.button>
                        </div>
                    </form>
                </x-auth.card>
            </div>
        </div>
    </div>
</x-user.layout>
