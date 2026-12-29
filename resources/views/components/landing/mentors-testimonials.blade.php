@props(['data'])

<section id="pengajar-testimoni" class="border-b border-gold/25 bg-cream py-14 sm:py-18 lg:py-20">
    <div class="mx-auto w-full px-5 sm:px-8 lg:px-12 xl:px-16">
        <div class="max-w-3xl">
            <h2 class="text-2xl leading-tight font-bold text-heading sm:text-3xl">
                {{ $data['title'] }}
            </h2>
            <p class="mt-3 text-base leading-relaxed text-slate-body">
                {{ $data['subtitle'] }}
            </p>
        </div>

        <div class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-12" data-reveal-group>
            <div class="lg:col-span-7">
                <h3 class="text-lg font-bold text-heading">Pengajar</h3>
                <div class="mt-4 divide-y divide-line rounded-2xl border border-gold/25 bg-card">
                    @foreach ($data['mentors'] as $mentor)
                        <div class="flex items-start gap-4 p-5">
                            <div
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-navy text-sm font-bold text-yellow"
                                aria-hidden="true"
                            >
                                {{ $mentor['initials'] }}
                            </div>
                            <div class="min-w-0">
                                <p class="text-base font-bold text-heading">
                                    {{ $mentor['name'] }}
                                </p>
                                <p class="text-xs font-semibold text-slate-muted">
                                    {{ $mentor['role'] }}
                                </p>
                                <p class="mt-2 text-sm leading-relaxed text-slate-body">
                                    {{ $mentor['bio'] }}
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="lg:col-span-5">
                <h3 class="text-lg font-bold text-heading">Testimoni Peserta</h3>
                <div class="mt-4 space-y-4">
                    @foreach ($data['testimonials'] as $item)
                        <figure class="rounded-2xl border border-gold/25 bg-card p-5">
                            <blockquote class="text-sm leading-relaxed text-navy-ink">
                                "{{ $item['quote'] }}"
                            </blockquote>
                            <figcaption class="mt-4 border-t border-line pt-3">
                                <p class="text-sm font-bold text-heading">{{ $item['author'] }}</p>
                                <p class="text-xs text-slate-muted">{{ $item['context'] }}</p>
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>
