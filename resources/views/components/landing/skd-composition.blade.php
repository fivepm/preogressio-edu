@props(['skd'])

<section id="komposisi-skd" class="border-b border-gold/25 bg-cream py-14 sm:py-18 lg:py-20">
    <div class="mx-auto w-full px-5 sm:px-8 lg:px-12 xl:px-16">
        <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
            <div class="max-w-3xl">
                <h2 class="text-2xl leading-tight font-bold text-heading sm:text-3xl">
                    {{ $skd['title'] }}
                </h2>
                <p class="mt-3 text-base leading-relaxed text-slate-body">
                    {{ $skd['subtitle'] }}
                </p>
            </div>

            <div class="flex shrink-0 items-baseline gap-6 border-l-4 border-gold pl-4">
                <div>
                    <p class="font-display text-3xl font-bold text-heading tabular-nums">{{ $skd['total_questions'] }}</p>
                    <p class="text-xs font-semibold text-slate-muted">Total soal</p>
                </div>
                <div>
                    <p class="font-display text-3xl font-bold text-heading tabular-nums">{{ $skd['total_minutes'] }}</p>
                    <p class="text-xs font-semibold text-slate-muted">Menit waktu CAT</p>
                </div>
            </div>
        </div>

        <div class="mt-8 rounded-2xl border border-gold/30 bg-card p-5 shadow-xs sm:p-7" data-skd-section>
            <div
                class="flex h-12 w-full overflow-hidden rounded-lg bg-mist sm:h-14"
                role="img"
                aria-label="Proporsi soal SKD: TWK 30 soal, TIU 35 soal, TKP 45 soal dari total 110 soal"
            >
                @foreach ($skd['sections'] as $section)
                    <div
                        data-skd-bar
                        style="width: {{ $section['percentage'] }}%; background-color: {{ $section['bar_color'] }}; color: {{ $section['text_color'] }};"
                        class="flex h-full items-center justify-center px-1.5 text-center text-xs font-bold tracking-tight sm:px-3 sm:text-sm"
                    >
                        <span class="truncate">{{ $section['code'] }} {{ $section['count'] }}</span>
                    </div>
                @endforeach
            </div>

            <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-3 md:gap-8">
                @foreach ($skd['sections'] as $section)
                    <div class="border-t-4 pt-4" style="border-top-color: {{ $section['bar_color'] }};">
                        <div class="flex items-baseline justify-between gap-2">
                            <h3 class="text-lg font-bold text-heading">
                                {{ $section['code'] }}
                            </h3>
                            <span class="text-sm font-bold text-navy-ink tabular-nums">
                                {{ $section['count'] }} soal
                            </span>
                        </div>
                        <p class="mt-0.5 text-xs font-semibold text-slate-muted">
                            {{ $section['name'] }}
                        </p>
                        <p class="mt-2.5 text-sm leading-relaxed text-slate-body">
                            {{ $section['description'] }}
                        </p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>
