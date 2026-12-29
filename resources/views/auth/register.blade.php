<x-auth.layout
    title="Daftar Akun Peserta"
    description="Buat akun peserta Progressio Edu Solutions untuk mengikuti kelas persiapan SKD dan tryout CAT."
    max-width="max-w-lg"
>
    <x-auth.card
        title="Buat Akun Peserta"
        subtitle="Lengkapi data diri berikut. Setelah mendaftar, kami akan mengirim kode OTP ke email kamu untuk verifikasi."
    >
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
                autocomplete="name"
                placeholder="Masukkan nama lengkap sesuai identitas"
                required
            />

            <x-auth.input
                name="email"
                label="Email"
                type="email"
                autocomplete="email"
                placeholder="nama@email.com"
                required
            />

            <x-auth.input
                name="phone"
                label="Nomor WhatsApp"
                type="tel"
                inputmode="tel"
                autocomplete="tel"
                placeholder="081234567890"
                hint="Gunakan nomor aktif. Format 08 atau +62 akan otomatis disimpan sebagai 62."
                required
            />

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-auth.select name="gender" label="Jenis kelamin" required>
                    <option value="">Pilih jenis kelamin</option>
                    <option value="L" @selected(old('gender') === 'L')>Laki-laki</option>
                    <option value="P" @selected(old('gender') === 'P')>Perempuan</option>
                </x-auth.select>

                <x-auth.input
                    name="birth_date"
                    label="Tanggal lahir"
                    type="date"
                    max="{{ now()->subDay()->format('Y-m-d') }}"
                    required
                />
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-auth.input
                    name="password"
                    label="Password"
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

            <div class="pt-1">
                <x-turnstile />
            </div>

            <div class="pt-2">
                <x-auth.button loading-text="Mendaftarkan akun...">
                    Daftar Sekarang
                </x-auth.button>
            </div>
        </form>

        <p class="mt-6 text-center text-sm text-slate-body">
            Sudah punya akun?
            <a href="/login" class="font-semibold text-heading underline decoration-line underline-offset-4 hover:decoration-current">
                Masuk di sini
            </a>
        </p>
    </x-auth.card>
</x-auth.layout>
