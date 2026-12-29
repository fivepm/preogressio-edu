<x-auth.layout
    title="Masuk Akun Peserta"
    description="Masuk ke akun peserta Progressio Edu Solutions untuk mengakses materi dan tryout SKD."
    max-width="max-w-md"
>
    <x-auth.card
        title="Masuk ke Progressio"
        subtitle="Gunakan email dan password akun peserta yang sudah terdaftar."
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

        <form method="POST" action="{{ route('login') }}" data-loading-form class="space-y-4">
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

            <div class="space-y-1.5">
                <x-auth.input
                    name="password"
                    label="Password"
                    type="password"
                    autocomplete="current-password"
                    placeholder="Masukkan password"
                    required
                />

                <div class="flex justify-end">
                    <a
                        href="{{ route('password.request') }}"
                        class="text-xs font-semibold text-heading underline decoration-line underline-offset-4 hover:decoration-current"
                    >
                        Lupa password?
                    </a>
                </div>
            </div>

            <div class="pt-1">
                <x-turnstile />
            </div>

            <div class="pt-2">
                <x-auth.button loading-text="Memeriksa akun...">
                    Masuk
                </x-auth.button>
            </div>
        </form>

        <p class="mt-6 text-center text-sm text-slate-body">
            Belum punya akun?
            <a href="{{ route('register') }}" class="font-semibold text-heading underline decoration-line underline-offset-4 hover:decoration-current">
                Daftar di sini
            </a>
        </p>
    </x-auth.card>
</x-auth.layout>
