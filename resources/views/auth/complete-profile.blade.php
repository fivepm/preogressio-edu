<x-auth.layout
    title="Lengkapi Profil"
    description="Lengkapi nomor WhatsApp, jenis kelamin, dan tanggal lahir untuk mulai menggunakan akun Progressio Edu."
    max-width="max-w-lg"
>
    <x-auth.card
        title="Lengkapi Profil Peserta"
        subtitle="Satu langkah lagi sebelum masuk ke dashboard, {{ $user->name }}."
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

        <form method="POST" action="{{ route('profile.complete.store') }}" data-loading-form class="space-y-4">
            @csrf

            <x-auth.input
                name="phone"
                label="Nomor WhatsApp"
                type="tel"
                inputmode="tel"
                autocomplete="tel"
                placeholder="081234567890"
                hint="Format 08 atau +62 akan otomatis disimpan sebagai 62."
                required
                autofocus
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

            <div class="pt-2">
                <x-auth.button loading-text="Menyimpan profil...">
                    Simpan dan Lanjutkan
                </x-auth.button>
            </div>
        </form>
    </x-auth.card>
</x-auth.layout>
