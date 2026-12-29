<x-operator.layout
    title="Halo, {{ $operator->name }}"
    subtitle="Kelola bank soal SKD (TWK, TIU, TKP), pembahasan, dan KEY MASTER dari panel ini."
    description="Panel kerja operator soal Progressio Edu Solutions."
    active="dashboard"
>
    <x-slot:headerActions>
        <a
            href="{{ route('operator.questions.create') }}"
            class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:text-navy dark:hover:bg-gold-deep"
        >
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/>
            </svg>
            <span>Tambah Soal</span>
        </a>
    </x-slot:headerActions>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div class="rounded-2xl border border-line bg-card p-5">
            <p class="text-xs font-semibold text-slate-muted">Total Soal</p>
            <p class="mt-1.5 font-display text-3xl font-bold text-heading tabular-nums">{{ $stats['total'] }}</p>
        </div>
        <div class="rounded-2xl border border-status-success-border/50 bg-status-success-bg p-5">
            <p class="text-xs font-semibold text-status-success-fg">Siap Dipakai</p>
            <p class="mt-1.5 font-display text-3xl font-bold text-status-success-fg tabular-nums">{{ $stats['ready'] }}</p>
        </div>
        <div class="rounded-2xl border border-line bg-card p-5">
            <p class="text-xs font-semibold text-slate-muted">Draft</p>
            <p class="mt-1.5 font-display text-3xl font-bold text-heading tabular-nums">{{ $stats['draft'] }}</p>
        </div>
        <div class="rounded-2xl border border-line bg-card p-5">
            <p class="text-xs font-semibold text-slate-muted">Diarsipkan</p>
            <p class="mt-1.5 font-display text-3xl font-bold text-heading tabular-nums">{{ $stats['archived'] }}</p>
        </div>
    </div>

    <x-auth.card
        title="Bank Soal Siap Dipakai per Materi"
        subtitle="Klik salah satu materi untuk langsung mengelola soal di subtes tersebut."
    >
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <a
                href="{{ route('operator.questions.subtest', 'twk') }}"
                class="flex items-center justify-between rounded-xl border border-line bg-surface px-4 py-3.5 transition-colors hover:bg-mist"
            >
                <div>
                    <p class="font-display text-sm font-bold text-heading">Bank Soal TWK</p>
                    <p class="text-xs text-slate-muted">Tes Wawasan Kebangsaan</p>
                </div>
                <span class="rounded-lg bg-mist px-2.5 py-1 text-sm font-bold text-heading tabular-nums">
                    {{ $stats['ready_twk'] }} soal
                </span>
            </a>

            <a
                href="{{ route('operator.questions.subtest', 'tiu') }}"
                class="flex items-center justify-between rounded-xl border border-line bg-surface px-4 py-3.5 transition-colors hover:bg-mist"
            >
                <div>
                    <p class="font-display text-sm font-bold text-heading">Bank Soal TIU</p>
                    <p class="text-xs text-slate-muted">Tes Intelegensi Umum</p>
                </div>
                <span class="rounded-lg bg-mist px-2.5 py-1 text-sm font-bold text-heading tabular-nums">
                    {{ $stats['ready_tiu'] }} soal
                </span>
            </a>

            <a
                href="{{ route('operator.questions.subtest', 'tkp') }}"
                class="flex items-center justify-between rounded-xl border border-line bg-surface px-4 py-3.5 transition-colors hover:bg-mist"
            >
                <div>
                    <p class="font-display text-sm font-bold text-heading">Bank Soal TKP</p>
                    <p class="text-xs text-slate-muted">Tes Karakteristik Pribadi</p>
                </div>
                <span class="rounded-lg bg-mist px-2.5 py-1 text-sm font-bold text-heading tabular-nums">
                    {{ $stats['ready_tkp'] }} soal
                </span>
            </a>
        </div>
    </x-auth.card>
</x-operator.layout>
