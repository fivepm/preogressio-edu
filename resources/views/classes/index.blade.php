<x-user.layout
    title="Kelas Offline"
    description="Daftar kelas tatap muka SKD Progressio Edu Solutions beserta paket try out dan video pembelajaran."
    active="classes"
    max-width="max-w-6xl"
>
    <div class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="font-display text-2xl font-bold text-heading sm:text-3xl">Kelas Offline</h1>
                <p class="mt-1 text-sm text-slate-body">
                    Belajar tatap muka terarah bersama pengajar Progressio lengkap dengan bonus paket try out dan video pembelajaran.
                </p>
            </div>
            <a
                href="{{ route('classes.mine') }}"
                class="inline-flex min-h-10 items-center rounded-lg border border-line bg-card px-4 py-2 text-sm font-semibold text-heading hover:bg-mist"
            >
                Kelas Saya
            </a>
        </div>

        @if ($classes->isEmpty())
            <div class="rounded-2xl border border-line bg-card p-10 text-center">
                <p class="text-base font-bold text-heading">Belum ada jadwal kelas offline yang dibuka.</p>
                <p class="mt-1 text-sm text-slate-muted">Pantau terus halaman ini untuk jadwal kelas terbaru.</p>
            </div>
        @else
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                @foreach ($classes as $cls)
                    @php
                        $isMine = in_array($cls->id, $myClassIds, true);
                        $remaining = $cls->remainingSeats();
                    @endphp
                    <article class="flex flex-col justify-between gap-4 rounded-2xl border border-line bg-card p-5 shadow-sm">
                        <div class="space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="inline-flex items-center rounded-md border border-line bg-mist px-2.5 py-0.5 text-xs font-semibold text-heading tabular-nums">
                                    Sisa {{ $remaining }} / {{ $cls->quota }} kursi
                                </span>
                                @if ($isMine)
                                    <span class="inline-flex items-center rounded-md border border-status-success-border bg-status-success-bg px-2.5 py-0.5 text-xs font-semibold text-status-success-fg">
                                        Terdaftar
                                    </span>
                                @elseif ($cls->hasEnded())
                                    <span class="inline-flex items-center rounded-md border border-line bg-mist px-2.5 py-0.5 text-xs font-semibold text-slate-muted">
                                        Selesai
                                    </span>
                                @endif
                            </div>

                            <h2 class="font-display text-lg font-bold text-heading">{{ $cls->name }}</h2>

                            <div class="space-y-1 text-xs text-slate-body">
                                <p><strong class="text-heading">Lokasi:</strong> {{ $cls->location }}</p>
                                <p><strong class="text-heading">Jadwal:</strong> {{ $cls->schedule }}</p>
                                <p class="tabular-nums">
                                    <strong class="text-heading">Periode:</strong>
                                    {{ $cls->starts_at->translatedFormat('d M Y') }} s/d {{ $cls->ends_at->translatedFormat('d M Y') }}
                                </p>
                                <p class="tabular-nums text-slate-muted">
                                    Termasuk {{ $cls->packages_count }} paket try out &middot; {{ $cls->videos_count }} video pembelajaran
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-3 border-t border-line pt-4">
                            <p class="font-display text-xl font-bold tabular-nums text-heading">{{ $cls->formattedPrice() }}</p>
                            <a
                                href="{{ route('classes.show', $cls) }}"
                                class="inline-flex min-h-10 items-center rounded-lg bg-navy px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                            >
                                {{ $isMine ? 'Buka Kelas' : 'Lihat Detail' }}
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</x-user.layout>
