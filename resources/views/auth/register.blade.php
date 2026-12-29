<x-auth.split-layout
    title="Daftar Akun Peserta"
    description="Buat akun peserta Progressio Edu Solutions untuk mengikuti kelas persiapan SKD dan tryout CAT."
    panel-title="Mulai persiapan SKD yang terukur dari sekarang."
    panel-subtitle="Daftar akun peserta untuk mengakses tes awal, materi terstruktur, drilling soal, dan tryout CAT berkala."
>
    <div class="mb-6 space-y-1.5">
        <h1 class="font-display text-2xl font-bold tracking-tight text-white sm:text-[1.65rem]">
            Buat Akun Peserta
        </h1>
        <p class="text-sm leading-relaxed text-white/80">
            Isi data diri di bawah ini atau daftar lebih cepat dengan akun Google.
        </p>
    </div>

    @if (session('status'))
        <x-auth.alert type="success" class="mb-5">
            {{ session('status') }}
        </x-auth.alert>
    @endif

    @if (session('error'))
        <x-auth.alert type="error" class="mb-5">
            {{ session('error') }}
        </x-auth.alert>
    @endif

    <form method="POST" action="{{ route('register') }}" data-loading-form class="space-y-4">
        @csrf

        <x-auth.input
            name="name"
            label="Nama lengkap"
            tone="navy"
            autocomplete="name"
            placeholder="Masukkan nama lengkap sesuai identitas"
            required
        />

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <x-auth.input
                name="email"
                label="Email"
                type="email"
                tone="navy"
                autocomplete="email"
                placeholder="nama@email.com"
                required
            />

            <x-auth.input
                name="phone"
                label="Nomor WhatsApp"
                type="tel"
                tone="navy"
                inputmode="tel"
                autocomplete="tel"
                placeholder="081234567890"
                hint="Format 08 atau +62 otomatis disimpan sebagai 62."
                required
            />
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <x-auth.select name="gender" label="Jenis kelamin" tone="navy" required>
                <option value="">Pilih jenis kelamin</option>
                <option value="L" @selected(old('gender') === 'L')>Laki-laki</option>
                <option value="P" @selected(old('gender') === 'P')>Perempuan</option>
            </x-auth.select>

            <x-auth.input
                name="birth_date"
                label="Tanggal lahir"
                type="date"
                tone="navy"
                max="{{ now()->subDay()->format('Y-m-d') }}"
                required
            />
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <x-auth.input
                name="password"
                label="Password"
                type="password"
                tone="navy"
                autocomplete="new-password"
                placeholder="Minimal 8 karakter"
                hint="Minimal 8 karakter, huruf dan angka."
                required
            />

            <x-auth.input
                name="password_confirmation"
                label="Konfirmasi password"
                type="password"
                tone="navy"
                autocomplete="new-password"
                placeholder="Ulangi password"
                required
            />
        </div>

        <div class="pt-1">
            <x-turnstile theme="dark" tone="navy" />
        </div>

        <div class="pt-1">
            <x-auth.button variant="yellow" loading-text="Mendaftarkan akun...">
                Daftar Sekarang
            </x-auth.button>
        </div>
    </form>

    <div class="my-5 flex items-center gap-3" aria-hidden="true">
        <span class="h-px flex-1 bg-white/20 dark:bg-line"></span>
        <span class="text-xs font-medium text-white/75">atau</span>
        <span class="h-px flex-1 bg-white/20 dark:bg-line"></span>
    </div>

    <x-auth.google-button>
        Masuk dengan Google
    </x-auth.google-button>

    <p class="mt-6 text-center text-sm text-white/80">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="font-semibold text-yellow underline decoration-yellow/50 underline-offset-4 hover:decoration-yellow">
            Masuk di sini
        </a>
    </p>
</x-auth.split-layout>
