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
                    title="Foto Profil"
                    subtitle="Unggah dan potong foto profil kamu agar pas dalam bingkai lingkaran."
                >
                    <div class="flex flex-wrap items-center gap-4">
                        <div class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-full border-2 border-navy/25 bg-ice text-heading dark:border-yellow/50 dark:bg-mist">
                            @if ($photoUrl)
                                <img
                                    src="{{ $photoUrl }}"
                                    alt="{{ $user->name }}"
                                    class="h-full w-full object-cover"
                                >
                            @else
                                <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                    <circle cx="12" cy="7" r="4"/>
                                </svg>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-2.5">
                            <button
                                type="button"
                                data-modal-open="modal-crop-profile-photo"
                                class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
                                    <circle cx="12" cy="13" r="4"/>
                                </svg>
                                <span>{{ $photoUrl ? 'Ganti Foto Profil' : 'Unggah Foto Profil' }}</span>
                            </button>

                            @if ($photoUrl)
                                <form method="POST" action="{{ route('profile.photo.destroy') }}" data-loading-form>
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        data-submit-button
                                        data-loading-text="Menghapus..."
                                        class="inline-flex min-h-10 items-center justify-center rounded-lg border border-status-error-border bg-status-error-bg px-3.5 py-2 text-xs font-semibold text-status-error-fg transition-opacity hover:opacity-90"
                                    >
                                        <span data-button-label>Hapus Foto</span>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                    @error('photo')
                        <p class="mt-3 text-xs font-medium text-status-error-fg">{{ $message }}</p>
                    @enderror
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

    {{-- Modal Upload & Crop Foto Profil --}}
    <dialog
        id="modal-crop-profile-photo"
        closedby="any"
        aria-labelledby="modal-crop-profile-photo-title"
        @if ($errors->has('photo')) data-auto-open="true" @endif
        class="progressio-modal m-auto w-[min(94vw,30rem)] rounded-2xl border border-line bg-card p-0 text-navy-ink shadow-xl"
    >
        <div class="flex items-center justify-between gap-3 border-b border-line px-6 py-4">
            <div>
                <h1 id="modal-crop-profile-photo-title" class="font-display text-lg font-bold text-heading">
                    Unggah &amp; Potong Foto Profil
                </h1>
                <p class="mt-0.5 text-xs text-slate-body">
                    Pilih foto lalu geser dan perbesar agar pas di dalam lingkaran.
                </p>
            </div>
            <button
                type="button"
                data-modal-close
                aria-label="Tutup dialog foto profil"
                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-line text-heading hover:bg-mist"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 6 6 18M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form
            method="POST"
            action="{{ route('profile.photo.update') }}"
            enctype="multipart/form-data"
            data-profile-crop-form
            class="space-y-4 p-6"
        >
            @csrf

            <div class="space-y-1.5">
                <label for="profile-photo-crop-input" class="block text-sm font-semibold text-navy-ink">
                    Pilih gambar (JPG, PNG, atau WebP, maks. 2 MB)
                </label>
                <input
                    id="profile-photo-crop-input"
                    type="file"
                    name="photo"
                    accept="image/jpeg,image/png,image/webp"
                    data-crop-file-input
                    required
                    class="block w-full rounded-lg border border-line bg-surface p-2 text-sm text-slate-body file:mr-3 file:rounded-lg file:border-0 file:bg-navy file:px-3.5 file:py-2 file:text-xs file:font-semibold file:text-white dark:file:bg-yellow dark:file:text-navy"
                >
                <p class="hidden text-xs font-medium text-status-error-fg" data-crop-error></p>
                @error('photo')
                    <p class="text-xs font-medium text-status-error-fg">{{ $message }}</p>
                @enderror
            </div>

            {{-- Area Crop Interaktif --}}
            <div class="hidden space-y-3" data-crop-stage-wrap>
                <div class="relative mx-auto aspect-square w-64 overflow-hidden rounded-2xl border border-line bg-navy-dark sm:w-72">
                    <canvas
                        data-crop-canvas
                        class="h-full w-full cursor-grab touch-none active:cursor-grabbing"
                    ></canvas>
                </div>

                <div class="space-y-1.5 rounded-xl border border-line bg-mist px-4 py-3">
                    <div class="flex items-center justify-between text-xs font-semibold text-heading">
                        <label for="profile-photo-zoom">Perbesar (Zoom)</label>
                        <button
                            type="button"
                            data-crop-reset
                            class="text-xs font-semibold text-slate-muted underline underline-offset-2 hover:text-heading"
                        >
                            Reset Posisi
                        </button>
                    </div>
                    <input
                        id="profile-photo-zoom"
                        type="range"
                        min="1"
                        max="3"
                        step="0.02"
                        value="1"
                        data-crop-zoom
                        class="w-full accent-navy dark:accent-yellow"
                    >
                    <p class="text-[11px] text-slate-muted">
                        Geser gambar langsung pada kotak pratinjau untuk mengatur posisi wajah.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2.5 border-t border-line pt-4">
                <button
                    type="button"
                    data-modal-close
                    class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line px-4 py-2 text-sm font-semibold text-heading transition-colors hover:bg-mist"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    data-crop-submit
                    disabled
                    class="inline-flex min-h-10 items-center justify-center rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-navy-dark disabled:opacity-50 dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                >
                    Simpan Foto Profil
                </button>
            </div>
        </form>
    </dialog>
</x-user.layout>
