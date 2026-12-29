<x-auth.split-layout
    title="Masuk Akun Peserta"
    description="Masuk ke akun peserta Progressio Edu Solutions untuk mengakses materi dan tryout SKD."
    panel-title="Lanjutkan progres belajar SKD hari ini."
    panel-subtitle="Masuk untuk membuka materi TWK, TIU, TKP, latihan harian, dan hasil evaluasi tryout CAT milikmu."
>
    <div class="mb-6 space-y-1.5">
        <h1 class="font-display text-2xl font-bold tracking-tight text-white sm:text-[1.65rem]">
            Selamat Datang Kembali
        </h1>
        <p class="text-sm leading-relaxed text-white/80">
            Masuk dengan email terdaftar atau akun Google kamu.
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

    <form method="POST" action="{{ route('login') }}" data-loading-form class="space-y-4">
        @csrf

        <x-auth.input
            name="email"
            label="Email"
            type="email"
            tone="navy"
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
                tone="navy"
                autocomplete="current-password"
                placeholder="Masukkan password"
                required
            />

            <div class="flex justify-end">
                <a
                    href="{{ route('password.request') }}"
                    class="text-xs font-semibold text-yellow underline decoration-yellow/50 underline-offset-4 hover:decoration-yellow"
                >
                    Lupa password?
                </a>
            </div>
        </div>

        <div class="pt-1">
            <x-turnstile theme="dark" tone="navy" />
        </div>

        <div class="pt-1">
            <x-auth.button variant="yellow" loading-text="Memeriksa akun...">
                Masuk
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
        Belum punya akun?
        <a href="{{ route('register') }}" class="font-semibold text-yellow underline decoration-yellow/50 underline-offset-4 hover:decoration-yellow">
            Daftar sekarang
        </a>
    </p>
</x-auth.split-layout>
