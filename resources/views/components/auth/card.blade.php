@props([
    'title' => null,
    'subtitle' => null,
])

<section {{ $attributes->merge(['class' => 'rounded-2xl border border-line bg-card p-6 shadow-sm sm:p-8']) }}>
    @if ($title || $subtitle)
        <div class="mb-6 space-y-2">
            @if ($title)
                <h1 class="font-display text-2xl font-bold tracking-tight text-heading sm:text-[1.65rem]">
                    {{ $title }}
                </h1>
            @endif

            @if ($subtitle)
                <p class="text-sm leading-relaxed text-slate-body">
                    {{ $subtitle }}
                </p>
            @endif
        </div>
    @endif

    {{ $slot }}
</section>
