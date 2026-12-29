@props(['pricing', 'waUrl'])

<section id="biaya" class="border-b border-line bg-ice py-14 sm:py-18 lg:py-20">
    <div class="mx-auto w-full px-5 sm:px-8 lg:px-12 xl:px-16">
        <div class="max-w-3xl">
            <h2 class="text-2xl leading-tight font-bold text-heading sm:text-3xl">
                {{ $pricing['title'] }}
            </h2>
            <p class="mt-3 text-base leading-relaxed text-slate-body">
                {{ $pricing['subtitle'] }}
            </p>
        </div>

        <div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-3" data-reveal-group>
            @foreach ($pricing['packages'] as $package)
                <article
                    @class([
                        'flex flex-col justify-between overflow-hidden rounded-2xl border bg-card',
                        'border-2 border-navy shadow-md dark:border-gold' => $package['highlighted'],
                        'border-line' => ! $package['highlighted'],
                    ])
                >
                    @if ($package['highlighted'])
                        <div class="h-2 w-full bg-gold" aria-hidden="true"></div>
                    @endif

                    <div class="flex flex-1 flex-col justify-between p-6 sm:p-7">
                        <div>
                            <h3 class="text-xl font-bold text-heading">
                                {{ $package['name'] }}
                            </h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-body">
                                {{ $package['audience'] }}
                            </p>

                            <div class="mt-5 border-y border-line py-4">
                                <p class="font-display text-2xl font-bold text-heading">
                                    {{ $package['price'] }}
                                </p>
                                <p class="mt-1 text-xs font-semibold text-slate-muted">
                                    {{ $package['period'] }}
                                </p>
                            </div>

                            <ul class="mt-5 space-y-3">
                                @foreach ($package['features'] as $feature)
                                    <li class="flex items-start gap-2.5 text-sm leading-relaxed text-navy-ink">
                                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-navy dark:text-yellow" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M16.704 5.29a1 1 0 0 1 .006 1.414l-7.25 7.3a1 1 0 0 1-1.42 0l-3.25-3.27a1 1 0 1 1 1.42-1.41l2.54 2.556 6.54-6.584a1 1 0 0 1 1.414-.006z" clip-rule="evenodd"/>
                                        </svg>
                                        <span>{{ $feature }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="mt-7">
                            <a
                                href="{{ $waUrl($package['wa_message']) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                @class([
                                    'inline-flex min-h-11 w-full items-center justify-center rounded-lg px-4 py-2.5 text-sm font-semibold transition-colors active:translate-y-px',
                                    'bg-navy text-white hover:bg-navy-dark dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep' => $package['highlighted'],
                                    'border border-navy bg-transparent text-navy hover:bg-navy hover:text-white dark:border-yellow dark:text-yellow dark:hover:bg-yellow dark:hover:text-navy' => ! $package['highlighted'],
                                ])
                            >
                                {{ $package['cta_label'] }}
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
