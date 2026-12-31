<x-auth.layout
    title="Masuk Portal Master"
    description="Halaman masuk khusus akun master Progressio Edu Solutions."
    max-width="max-w-md"
>
    <x-auth.card
        title="Masuk Portal Master"
        subtitle="Gunakan username dan password akun master yang diberikan oleh admin untuk mengakses pembahasan paket try out."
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

        <form method="POST" action="{{ route('master.login.store') }}" data-loading-form class="space-y-4">
            @csrf

            <x-auth.input
                name="username"
                label="Username master"
                autocomplete="username"
                placeholder="Masukkan username akun master"
                required
                autofocus
            />

            <x-auth.input
                name="password"
                label="Password"
                type="password"
                autocomplete="current-password"
                placeholder="Masukkan password"
                required
            />

            <div class="pt-1">
                <x-turnstile />
            </div>

            <div class="pt-2">
                <x-auth.button loading-text="Memeriksa akun...">
                    Masuk sebagai Master
                </x-auth.button>
            </div>
        </form>
    </x-auth.card>
</x-auth.layout>
