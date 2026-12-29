<x-auth.split-layout
    title="Lengkapi Profil"
    description="Lengkapi nomor WhatsApp, jenis kelamin, dan tanggal lahir untuk mulai menggunakan akun Progressio Edu."
    panel-title="Satu langkah lagi sebelum mulai belajar."
    panel-subtitle="Data ini membantu tim pengajar Progressio menyiapkan jadwal, info tryout, dan laporan progres belajarmu."
>
    <x-slot:headerActions>
        <form method="POST" action="{{ route('logout') }}" data-loading-form>
            @csrf
            <x-auth.button variant="secondary-navy" :full-width="false" loading-text="Keluar...">
                Keluar
            </x-auth.button>
        </form>
    </x-slot:headerActions>

    <div class="mb-6 space-y-1.5">
        <h1 class="font-display text-2xl font-bold tracking-tight text-white sm:text-[1.65rem]">
            Halo, {{ $user->name }}
        </h1>
        <p class="text-sm leading-relaxed text-white/80">
            Lengkapi nomor WhatsApp, jenis kelamin, dan tanggal lahir untuk membuka dashboard peserta.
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

    <form method="POST" action="{{ route('profile.complete.store') }}" data-loading-form class="space-y-4">
        @csrf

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
            autofocus
        />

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

        <div class="pt-2">
            <x-auth.button variant="yellow" loading-text="Menyimpan profil...">
                Simpan dan Lanjutkan
            </x-auth.button>
        </div>
    </form>
</x-auth.split-layout>
