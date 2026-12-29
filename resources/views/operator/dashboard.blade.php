<x-auth.layout
    title="Panel Operator Soal"
    description="Panel kerja operator soal Progressio Edu Solutions."
    max-width="max-w-5xl"
>
    <x-slot:headerActions>
        <form method="POST" action="{{ route('operator.logout') }}" data-loading-form>
            @csrf
            <x-auth.button variant="secondary" :full-width="false" loading-text="Keluar...">
                Keluar
            </x-auth.button>
        </form>
    </x-slot:headerActions>

    <div class="space-y-6">
        <x-operator.nav active="dashboard" />

        <x-auth.card
            title="Halo, {{ $operator->name }}"
            subtitle="Kelola bank soal SKD (TWK, TIU, TKP), pembahasan, dan KEY MASTER dari panel ini."
        >
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div class="rounded-xl border border-line bg-mist p-4">
                    <p class="text-xs font-semibold text-slate-muted">Total Soal</p>
                    <p class="mt-1 font-display text-2xl font-bold text-heading tabular-nums">{{ $stats['total'] }}</p>
                </div>
                <div class="rounded-xl border border-status-success-border/40 bg-status-success-bg p-4">
                    <p class="text-xs font-semibold text-status-success-fg">Siap Dipakai</p>
                    <p class="mt-1 font-display text-2xl font-bold text-status-success-fg tabular-nums">{{ $stats['ready'] }}</p>
                </div>
                <div class="rounded-xl border border-line bg-mist p-4">
                    <p class="text-xs font-semibold text-slate-muted">Draft</p>
                    <p class="mt-1 font-display text-2xl font-bold text-heading tabular-nums">{{ $stats['draft'] }}</p>
                </div>
                <div class="rounded-xl border border-line bg-mist p-4">
                    <p class="text-xs font-semibold text-slate-muted">Diarsipkan</p>
                    <p class="mt-1 font-display text-2xl font-bold text-heading tabular-nums">{{ $stats['archived'] }}</p>
                </div>
            </div>

            <div class="mt-5 rounded-xl border border-line bg-surface p-4">
                <h2 class="font-display text-sm font-bold text-heading">Soal Siap Dipakai per Subtes</h2>
                <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="flex items-center justify-between rounded-lg border border-line bg-mist px-3.5 py-2.5 text-sm">
                        <span class="font-semibold text-navy-ink">TWK</span>
                        <span class="font-bold text-heading tabular-nums">{{ $stats['ready_twk'] }} soal</span>
                    </div>
                    <div class="flex items-center justify-between rounded-lg border border-line bg-mist px-3.5 py-2.5 text-sm">
                        <span class="font-semibold text-navy-ink">TIU</span>
                        <span class="font-bold text-heading tabular-nums">{{ $stats['ready_tiu'] }} soal</span>
                    </div>
                    <div class="flex items-center justify-between rounded-lg border border-line bg-mist px-3.5 py-2.5 text-sm">
                        <span class="font-semibold text-navy-ink">TKP</span>
                        <span class="font-bold text-heading tabular-nums">{{ $stats['ready_tkp'] }} soal</span>
                    </div>
                </div>
            </div>

            <div class="mt-6 flex flex-wrap gap-3">
                <a
                    href="{{ route('operator.questions.create') }}"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg bg-navy px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:text-navy dark:hover:bg-gold-deep"
                >
                    Tambah Soal Baru
                </a>
                <a
                    href="{{ route('operator.questions.index') }}"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg border border-line px-5 py-2.5 text-sm font-semibold text-heading transition-colors hover:bg-mist"
                >
                    Buka Daftar Bank Soal
                </a>
            </div>
        </x-auth.card>
    </div>
</x-auth.layout>
