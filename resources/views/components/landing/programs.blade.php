@props(['programs', 'waUrl'])

@php
    $featured = collect($programs['items'])->firstWhere('featured', true);
    $others = collect($programs['items'])->where('featured', false)->values();
@endphp

<section id="program" class="border-b border-line bg-ice py-14 sm:py-18 lg:py-20">
    <div class="mx-auto w-full px-5 sm:px-8 lg:px-12 xl:px-16">
        <div class="max-w-3xl">
            <h2 class="text-2xl leading-tight font-bold text-heading sm:text-3xl">
                {{ $programs['title'] }}
            </h2>
            <p class="mt-3 text-base leading-relaxed text-slate-body">
                {{ $programs['subtitle'] }}
            </p>
        </div>

        <div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-12" data-reveal-group>
            @if ($featured)
                <article class="flex flex-col justify-between rounded-2xl border border-transparent bg-navy p-6 text-white sm:p-8 lg:col-span-7 dark:border-gold/35">
                    <div>
                        <div class="inline-flex items-center gap-2 text-xs font-bold text-yellow">
                            <span class="h-2.5 w-2.5 rounded-full bg-yellow" aria-hidden="true"></span>
                            <span>Program Utama</span>
                        </div>

                        <h3 class="mt-3 text-2xl font-bold text-white">
                            {{ $featured['title'] }}
                        </h3>

                        <p class="mt-3 text-base leading-relaxed text-white/90">
                            {{ $featured['summary'] }}
                        </p>

                        <ul class="mt-6 space-y-3">
                            @foreach ($featured['highlights'] as $point)
                                <li class="flex items-start gap-3 text-sm leading-relaxed text-white/95 sm:text-[0.9375rem]">
                                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-yellow" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M16.704 5.29a1 1 0 0 1 .006 1.414l-7.25 7.3a1 1 0 0 1-1.42 0l-3.25-3.27a1 1 0 1 1 1.42-1.41l2.54 2.556 6.54-6.584a1 1 0 0 1 1.414-.006z" clip-rule="evenodd"/>
                                    </svg>
                                    <span>{{ $point }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="mt-8 pt-4">
                        <a
                            href="{{ $waUrl($featured['wa_message']) }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-11 items-center justify-center rounded-lg bg-yellow px-5 py-2.5 text-sm font-bold text-navy transition-colors hover:bg-gold-deep active:translate-y-px"
                        >
                            {{ $featured['cta_label'] }}
                        </a>
                    </div>
                </article>
            @endif

            <div class="flex flex-col gap-6 lg:col-span-5">
                @foreach ($others as $item)
                    <article class="flex flex-1 flex-col justify-between rounded-2xl border border-line bg-card p-6">
                        <div>
                            <h3 class="text-xl font-bold text-heading">
                                {{ $item['title'] }}
                            </h3>
                            <p class="mt-2.5 text-sm leading-relaxed text-slate-body">
                                {{ $item['summary'] }}
                            </p>
                            <ul class="mt-4 space-y-2">
                                @foreach ($item['highlights'] as $point)
                                    <li class="flex items-start gap-2.5 text-sm text-navy-ink">
                                        <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-gold-deep" aria-hidden="true"></span>
                                        <span>{{ $point }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="mt-6">
                            <a
                                href="{{ $waUrl($item['wa_message']) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex min-h-11 items-center justify-center rounded-lg border border-navy bg-transparent px-4 py-2 text-sm font-semibold text-navy transition-colors hover:bg-navy hover:text-white dark:border-yellow dark:text-yellow dark:hover:bg-yellow dark:hover:text-navy"
                            >
                                {{ $item['cta_label'] }}
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </div>
</section>
