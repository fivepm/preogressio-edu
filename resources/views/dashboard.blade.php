<x-auth.layout
    title="Dashboard Peserta"
    description="Halaman akun peserta Progressio Edu Solutions."
    max-width="max-w-2xl"
>
    <x-slot:headerActions>
        <form method="POST" action="{{ route('logout') }}" data-loading-form>
            @csrf
            <x-auth.button variant="secondary" :full-width="false" loading-text="Keluar...">
                Keluar
            </x-auth.button>
        </form>
    </x-slot:headerActions>

    <x-auth.card
        title="Halo, {{ $user->name }}"
        subtitle="Selamat datang di portal peserta Progressio Edu Solutions."
    >
        @if (session('status'))
            <x-auth.alert type="success" class="mb-5">
                {{ session('status') }}
            </x-auth.alert>
        @endif

        <div class="space-y-3 rounded-xl border border-line bg-mist p-4 text-sm text-slate-body">
            <div class="flex flex-col gap-1 sm:flex-row sm:justify-between">
                <span class="text-slate-muted">Email</span>
                <span class="font-semibold text-navy-ink">{{ $user->email }}</span>
            </div>
            <div class="flex flex-col gap-1 border-t border-line pt-3 sm:flex-row sm:justify-between">
                <span class="text-slate-muted">Nomor WhatsApp</span>
                <span class="font-semibold text-navy-ink tabular-nums">{{ $user->phone }}</span>
            </div>
        </div>

        <p class="mt-5 text-sm leading-relaxed text-slate-body">
            Akun kamu sudah aktif dan terverifikasi. Modul kelas, latihan soal, dan tryout CAT akan tersedia di halaman ini pada fase berikutnya.
        </p>

        <form method="POST" action="{{ route('logout') }}" data-loading-form class="mt-6 sm:w-fit">
            @csrf
            <x-auth.button variant="secondary" :full-width="false" loading-text="Keluar...">
                Keluar dari Akun
            </x-auth.button>
        </form>
    </x-auth.card>
</x-auth.layout>
