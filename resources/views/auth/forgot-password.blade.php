<x-auth.layout
    title="Lupa Password"
    description="Minta kode OTP untuk mengatur ulang password akun Progressio Edu Solutions."
    max-width="max-w-md"
    :back-href="route('login')"
    back-label="Kembali ke masuk"
>
    <x-auth.card
        title="Lupa Password"
        subtitle="Masukkan email akunmu. Jika terdaftar, kami akan mengirim kode OTP 6 digit untuk reset password."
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

        <form method="POST" action="{{ route('password.email') }}" data-loading-form class="space-y-4">
            @csrf

            <x-auth.input
                name="email"
                label="Email"
                type="email"
                autocomplete="email"
                placeholder="nama@email.com"
                required
                autofocus
            />

            <div class="pt-1">
                <x-turnstile />
            </div>

            <div class="pt-2">
                <x-auth.button loading-text="Mengirim kode OTP...">
                    Kirim Kode OTP
                </x-auth.button>
            </div>
        </form>

        <p class="mt-6 text-center text-sm text-slate-body">
            Ingat password kamu?
            <a href="{{ route('login') }}" class="font-semibold text-heading underline decoration-line underline-offset-4 hover:decoration-current">
                Masuk kembali
            </a>
        </p>
    </x-auth.card>
</x-auth.layout>
