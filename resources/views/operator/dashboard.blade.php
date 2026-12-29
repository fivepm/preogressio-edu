<x-auth.layout
    title="Panel Operator Soal"
    description="Panel kerja operator soal Progressio Edu Solutions."
    max-width="max-w-2xl"
>
    <x-slot:headerActions>
        <form method="POST" action="{{ route('operator.logout') }}" data-loading-form>
            @csrf
            <x-auth.button variant="secondary" :full-width="false" loading-text="Keluar...">
                Keluar
            </x-auth.button>
        </form>
    </x-slot:headerActions>

    <x-auth.card
        title="Halo, {{ $operator->name }}"
        subtitle="Kamu masuk sebagai operator soal Progressio Edu Solutions."
    >
        <div class="rounded-xl border border-line bg-mist p-4 text-sm text-slate-body">
            <p>
                Username aktif: <span class="font-semibold text-navy-ink">{{ $operator->username }}</span>
            </p>
            <p class="mt-2">
                Modul bank soal dan pengelolaan paket tryout akan ditambahkan pada fase berikutnya.
            </p>
        </div>

        <form method="POST" action="{{ route('operator.logout') }}" data-loading-form class="mt-6 sm:w-fit">
            @csrf
            <x-auth.button variant="secondary" :full-width="false" loading-text="Keluar...">
                Keluar dari Panel Operator
            </x-auth.button>
        </form>
    </x-auth.card>
</x-auth.layout>
