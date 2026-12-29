@props(['flow'])

<section id="alur" class="border-b border-line bg-surface py-14 sm:py-18 lg:py-22" data-learning-flow>
    <div class="mx-auto w-full px-5 sm:px-8 lg:px-12 xl:px-16">
        <div class="max-w-3xl">
            <h2 class="text-2xl leading-tight font-bold text-heading sm:text-3xl">
                {{ $flow['title'] }}
            </h2>
            <p class="mt-3 text-base leading-relaxed text-slate-body">
                {{ $flow['subtitle'] }}
            </p>
        </div>

        {{-- Desktop horizontal arrow path + 5 sequential steps --}}
        <div class="relative mt-10 hidden lg:block">
            <svg
                viewBox="0 0 1120 96"
                fill="none"
                class="h-24 w-full overflow-visible"
                aria-hidden="true"
            >
                <path
                    d="M 40 72 C 170 72, 210 54, 300 54 C 390 54, 450 44, 560 40 C 670 36, 760 28, 860 22 C 940 17, 1020 14, 1094 12"
                    stroke="var(--border-line)"
                    stroke-width="6"
                    stroke-linecap="round"
                />
                <path
                    data-flow-path-desktop
                    d="M 40 72 C 170 72, 210 54, 300 54 C 390 54, 450 44, 560 40 C 670 36, 760 28, 860 22 C 940 17, 1020 14, 1094 12"
                    stroke="#F4A93C"
                    stroke-width="6"
                    stroke-linecap="round"
                />
                <path
                    data-flow-arrowhead-desktop
                    d="M 1076 2 L 1102 12 L 1078 26"
                    stroke="#F4A93C"
                    stroke-width="6"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                />
            </svg>

            <ol class="mt-2 grid grid-cols-5 gap-5">
                @foreach ($flow['steps'] as $step)
                    <li class="rounded-xl border border-line bg-mist p-5">
                        <div class="flex items-center gap-2.5">
                            <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-navy text-xs font-bold text-yellow tabular-nums">
                                {{ $step['number'] }}
                            </span>
                            <h3 class="text-base font-bold text-heading">
                                {{ $step['title'] }}
                            </h3>
                        </div>
                        <p class="mt-3 text-sm leading-relaxed text-slate-body">
                            {{ $step['description'] }}
                        </p>
                    </li>
                @endforeach
            </ol>
        </div>

        {{-- Mobile & tablet vertical golden arrow rail --}}
        <div class="relative mt-8 lg:hidden">
            <svg
                viewBox="0 0 36 560"
                preserveAspectRatio="none"
                fill="none"
                class="pointer-events-none absolute top-2 bottom-2 left-2.5 h-[calc(100%-1rem)] w-6"
                aria-hidden="true"
            >
                <path
                    d="M 18 8 L 18 542"
                    stroke="var(--border-line)"
                    stroke-width="4"
                    stroke-linecap="round"
                />
                <path
                    data-flow-path-mobile
                    d="M 18 8 L 18 542"
                    stroke="#F4A93C"
                    stroke-width="4"
                    stroke-linecap="round"
                />
                <path
                    data-flow-arrowhead-mobile
                    d="M 8 532 L 18 548 L 28 532"
                    stroke="#F4A93C"
                    stroke-width="4"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                />
            </svg>

            <ol class="space-y-4 pl-11">
                @foreach ($flow['steps'] as $step)
                    <li class="rounded-xl border border-line bg-mist p-4 sm:p-5">
                        <div class="flex items-center gap-2.5">
                            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-navy text-xs font-bold text-yellow tabular-nums">
                                {{ $step['number'] }}
                            </span>
                            <h3 class="text-base font-bold text-heading">
                                {{ $step['title'] }}
                            </h3>
                        </div>
                        <p class="mt-2.5 text-sm leading-relaxed text-slate-body">
                            {{ $step['description'] }}
                        </p>
                    </li>
                @endforeach
            </ol>
        </div>
    </div>
</section>
