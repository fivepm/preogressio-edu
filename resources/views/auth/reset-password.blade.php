<x-auth.layout
    title="Atur Ulang Password"
    description="Masukkan kode OTP dan password baru untuk akun Progressio Edu Solutions."
    max-width="max-w-md"
    :back-href="route('login')"
    back-label="Kembali ke masuk"
>
    <x-auth.card
        title="Atur Ulang Password"
        subtitle="Masukkan kode OTP 6 digit yang dikirim ke {{ $email }} beserta password baru."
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

        <form method="POST" action="{{ route('password.reset.update') }}" data-loading-form class="space-y-4">
            @csrf

            <x-auth.input
                name="code"
                label="Kode OTP (6 digit)"
                inputmode="numeric"
                autocomplete="one-time-code"
                maxlength="6"
                placeholder="000000"
                class="text-center text-lg font-bold tracking-[0.35em] tabular-nums"
                required
                autofocus
            />

            <x-auth.input
                name="password"
                label="Password baru"
                type="password"
                autocomplete="new-password"
                placeholder="Minimal 8 karakter"
                hint="Minimal 8 karakter, kombinasi huruf dan angka."
                required
            />

            <x-auth.input
                name="password_confirmation"
                label="Konfirmasi password baru"
                type="password"
                autocomplete="new-password"
                placeholder="Ulangi password baru"
                required
            />

            <div class="pt-2">
                <x-auth.button loading-text="Menyimpan password...">
                    Simpan Password Baru
                </x-auth.button>
            </div>
        </form>

        <p class="mt-6 text-center text-sm text-slate-body">
            Perlu kirim ulang kode?
            <a href="{{ route('password.request') }}" class="font-semibold text-heading underline decoration-line underline-offset-4 hover:decoration-current">
                Minta kode OTP lagi
            </a>
        </p>
    </x-auth.card>
</x-auth.layout>
