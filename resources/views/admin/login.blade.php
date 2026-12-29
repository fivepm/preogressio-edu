<x-auth.layout
    title="Masuk Panel Admin"
    description="Halaman masuk khusus administrator Progressio Edu Solutions."
    max-width="max-w-md"
>
    <x-auth.card
        title="Masuk Panel Admin"
        subtitle="Gunakan kredensial administrator untuk mengelola akun operator soal."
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

        <form method="POST" action="{{ route('admin.login.store') }}" data-loading-form class="space-y-4">
            @csrf

            <x-auth.input
                name="username"
                label="Username admin"
                autocomplete="username"
                placeholder="Masukkan username admin"
                required
                autofocus
            />

            <x-auth.input
                name="password"
                label="Password"
                type="password"
                autocomplete="current-password"
                placeholder="Masukkan password admin"
                required
            />

            <div class="pt-1">
                <x-turnstile />
            </div>

            <div class="pt-2">
                <x-auth.button loading-text="Memeriksa akses...">
                    Masuk sebagai Admin
                </x-auth.button>
            </div>
        </form>
    </x-auth.card>
</x-auth.layout>
