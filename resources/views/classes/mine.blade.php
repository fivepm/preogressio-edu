<x-user.layout
    title="Kelas Saya"
    description="Daftar kelas offline Progressio Edu Solutions yang sedang atau pernah kamu ikuti."
    active="my-classes"
    max-width="max-w-5xl"
>
    <div class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="font-display text-2xl font-bold text-heading sm:text-3xl">Kelas Saya</h1>
                <p class="mt-1 text-sm text-slate-body">
                    Akses paket try out, video pembelajaran, dan grup diskusi kelas offline yang kamu ikuti.
                </p>
            </div>
            <a
                href="{{ route('classes.index') }}"
                class="inline-flex min-h-10 items-center rounded-lg border border-line bg-card px-4 py-2 text-sm font-semibold text-heading hover:bg-mist"
            >
                Jelajahi Kelas Offline
            </a>
        </div>

        @if ($enrollments->isEmpty())
            <div class="rounded-2xl border border-line bg-card p-10 text-center">
                <p class="text-base font-bold text-heading">Kamu belum terdaftar di kelas offline mana pun.</p>
                <p class="mt-1 text-sm text-slate-muted">Lihat jadwal kelas offline yang tersedia untuk mendaftar.</p>
                <a
                    href="{{ route('classes.index') }}"
                    class="mt-4 inline-flex min-h-10 items-center rounded-lg bg-navy px-5 py-2 text-sm font-semibold text-white dark:bg-yellow dark:font-bold dark:text-navy"
                >
                    Lihat Katalog Kelas
                </a>
            </div>
        @else
            <div class="space-y-4">
                @foreach ($enrollments as $enr)
                    @php($cls = $enr->offlineClass)
                    @if ($cls)
                        <article class="flex flex-col gap-4 rounded-2xl border border-line bg-card p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between">
                            <div class="space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $enr->isActive() ? 'border-status-success-border bg-status-success-bg text-status-success-fg' : 'border-line bg-mist text-slate-muted' }}">
                                        {{ $enr->isActive() ? 'Akses Aktif' : 'Masa Akses Berakhir' }}
                                    </span>
                                    <span class="text-xs tabular-nums text-slate-muted">
                                        Sampai {{ $enr->ends_at->translatedFormat('d M Y H:i') }}
                                    </span>
                                </div>
                                <h2 class="font-display text-lg font-bold text-heading">{{ $cls->name }}</h2>
                                <p class="text-xs text-slate-body">{{ $cls->location }} &middot; {{ $cls->schedule }}</p>
                            </div>

                            <a
                                href="{{ route('classes.show', $cls) }}"
                                class="inline-flex min-h-10 shrink-0 items-center justify-center rounded-lg bg-navy px-4 py-2 text-xs font-semibold text-white hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy"
                            >
                                Buka Kelas
                            </a>
                        </article>
                    @endif
                @endforeach
            </div>
        @endif
    </div>
</x-user.layout>
