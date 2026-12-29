@props(['faq', 'waUrl'])

<section id="faq" class="bg-surface py-14 sm:py-18 lg:py-20">
    <div class="mx-auto grid w-full grid-cols-1 gap-8 px-5 sm:px-8 lg:grid-cols-12 lg:gap-12 lg:px-12 xl:px-16">
        <div class="lg:col-span-4">
            <h2 class="text-2xl leading-tight font-bold text-heading sm:text-3xl">
                {{ $faq['title'] }}
            </h2>
            <p class="mt-3 text-base leading-relaxed text-slate-body">
                {{ $faq['subtitle'] }}
            </p>
            <a
                href="{{ $waUrl }}"
                target="_blank"
                rel="noopener noreferrer"
                class="mt-5 inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-heading underline decoration-gold decoration-2 underline-offset-4 hover:text-gold"
            >
                <span>Tanya langsung ke admin via WhatsApp</span>
            </a>
        </div>

        <div class="divide-y divide-line border-y border-line lg:col-span-8">
            @foreach ($faq['items'] as $index => $item)
                @php
                    $isFirst = $index === 0;
                    $panelId = 'faq-panel-' . $index;
                    $buttonId = 'faq-trigger-' . $index;
                @endphp
                <div>
                    <h3>
                        <button
                            type="button"
                            id="{{ $buttonId }}"
                            data-faq-trigger
                            aria-expanded="{{ $isFirst ? 'true' : 'false' }}"
                            aria-controls="{{ $panelId }}"
                            class="flex min-h-14 w-full items-center justify-between gap-4 py-4 text-left text-base font-bold text-heading transition-colors hover:text-gold"
                        >
                            <span>{{ $item['question'] }}</span>
                            <svg
                                data-faq-icon
                                class="h-5 w-5 shrink-0 text-heading transition-transform duration-200 {{ $isFirst ? 'rotate-45' : '' }}"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                aria-hidden="true"
                            >
                                <path stroke-linecap="round" d="M12 5v14M5 12h14"/>
                            </svg>
                        </button>
                    </h3>
                    <div
                        id="{{ $panelId }}"
                        role="region"
                        aria-labelledby="{{ $buttonId }}"
                        data-open="{{ $isFirst ? 'true' : 'false' }}"
                        class="faq-panel"
                    >
                        <div>
                            <p class="pb-5 text-sm leading-relaxed text-slate-body sm:text-[0.9375rem]">
                                {{ $item['answer'] }}
                            </p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
