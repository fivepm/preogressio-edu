@php
    $displayTz = config('progressio.display_timezone', 'Asia/Jakarta');
@endphp

<x-user.layout
    title="Try Out Akbar"
    description="Ikuti Try Out Akbar serentak dengan jadwal resmi dan peringkat nasional."
    active="akbar"
    max-width="max-w-6xl"
>
    <div class="space-y-6">
        <div class="space-y-1">
            <h1 class="font-display text-2xl font-bold text-heading sm:text-3xl">
                Try Out Akbar
            </h1>
            <p class="text-sm text-slate-body">
                Simulasi SKD serentak satu kali pengerjaan dengan soal eksklusif dan leaderboard peserta.
            </p>
        </div>

        @if ($akbars->isEmpty())
            <x-auth.card title="Belum Ada Try Out Akbar Terjadwal">
                <p class="text-sm text-slate-body">
                    Jadwal Try Out Akbar berikutnya sedang disiapkan oleh tim Progressio. Pantau halaman ini secara berkala.
                </p>
            </x-auth.card>
        @else
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($akbars as $akbar)
                    @php($isRegistered = in_array($akbar->id, $registeredAkbarIds, true))
                    <article class="flex flex-col justify-between overflow-hidden rounded-2xl border border-line bg-card shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md">
                        <div class="space-y-3 p-5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="inline-flex items-center rounded-md border border-line bg-mist px-2.5 py-0.5 text-xs font-semibold text-heading">
                                    {{ $akbar->scheduleStatusLabel() }}
                                </span>
                                @if ($isRegistered)
                                    <span class="inline-flex items-center rounded-md border border-status-success-border bg-status-success-bg px-2.5 py-0.5 text-xs font-semibold text-status-success-fg">
                                        Terdaftar
                                    </span>
                                @endif
                            </div>

                            <h2 class="font-display text-lg font-bold text-heading">
                                {{ $akbar->name }}
                            </h2>

                            @if ($akbar->description)
                                <p class="line-clamp-3 text-sm leading-relaxed text-slate-body">
                                    {{ $akbar->description }}
                                </p>
                            @endif

                            <dl class="space-y-1 border-t border-line pt-3 text-xs text-slate-body tabular-nums">
                                <div class="flex justify-between gap-2">
                                    <dt class="text-slate-muted">Mulai</dt>
                                    <dd class="font-semibold text-navy-ink">{{ $akbar->starts_at->copy()->timezone($displayTz)->translatedFormat('d M Y, H:i') }} WIB</dd>
                                </div>
                                <div class="flex justify-between gap-2">
                                    <dt class="text-slate-muted">Selesai</dt>
                                    <dd class="font-semibold text-navy-ink">{{ $akbar->ends_at->copy()->timezone($displayTz)->translatedFormat('d M Y, H:i') }} WIB</dd>
                                </div>
                                <div class="flex justify-between gap-2">
                                    <dt class="text-slate-muted">Tutup Daftar</dt>
                                    <dd class="font-semibold text-navy-ink">{{ $akbar->registrationClosesAt()->timezone($displayTz)->translatedFormat('d M Y, H:i') }} WIB</dd>
                                </div>
                            </dl>
                        </div>

                        <div class="border-t border-line bg-mist/60 p-5">
                            <div class="mb-3 flex items-baseline justify-between gap-2">
                                <div>
                                    @if ($akbar->hasDiscount())
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-xs text-slate-muted line-through tabular-nums">{{ $akbar->formattedOriginalPrice() }}</span>
                                            <span class="rounded bg-status-error-bg px-1.5 py-0.5 text-[11px] font-bold text-status-error-fg tabular-nums">-{{ $akbar->discountPercentage() }}%</span>
                                        </div>
                                    @endif
                                    <p class="font-display text-xl font-bold text-heading tabular-nums">
                                        {{ $akbar->formattedPrice() }}
                                    </p>
                                </div>
                                <span class="text-xs text-slate-muted tabular-nums">
                                    {{ $akbar->registrants_count }} pendaftar
                                </span>
                            </div>

                            <a
                                href="{{ route('akbar.show', $akbar) }}"
                                class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-navy px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                            >
                                {{ $isRegistered ? 'Buka Try Out Akbar' : 'Lihat Detail & Daftar' }}
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</x-user.layout>
