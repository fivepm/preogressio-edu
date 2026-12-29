<x-auth.layout
    title="Masuk Operator Soal"
    description="Halaman masuk khusus operator soal Progressio Edu Solutions."
    max-width="max-w-md"
>
    <x-auth.card
        title="Masuk Operator Soal"
        subtitle="Gunakan username dan password operator yang diberikan oleh admin."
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

        <form method="POST" action="{{ route('operator.login.store') }}" data-loading-form class="space-y-4">
            @csrf

            <x-auth.input
                name="username"
                label="Username operator"
                autocomplete="username"
                placeholder="Masukkan username operator"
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
                    Masuk sebagai Operator
                </x-auth.button>
            </div>
        </form>
    </x-auth.card>
</x-auth.layout>
