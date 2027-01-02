<x-user.layout
    :title="$video->title"
    :description="$video->description ?: 'Video pembelajaran SKD Progressio Edu Solutions.'"
    active="my-packages"
    max-width="max-w-6xl"
>
    @push('scripts')
        @vite(['resources/js/video-player.js'])
    @endpush

    @php
        $percent = $currentProgress ? $currentProgress->progressPercent() : 0;
        $lastPosition = $currentProgress ? (int) $currentProgress->last_position_seconds : 0;
        $isCompleted = $currentProgress ? $currentProgress->isCompleted() : false;
    @endphp

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a
                href="{{ $backUrl }}"
                class="inline-flex items-center gap-1.5 text-sm font-semibold text-heading hover:underline"
            >
                <span aria-hidden="true">&larr;</span>
                <span>Kembali ke {{ $contextLabel }}</span>
            </a>

            <span class="inline-flex items-center rounded-md border border-line bg-surface px-2.5 py-1 text-xs font-semibold text-slate-muted">
                {{ $video->subtestLabel() }}
                @if ($video->subMaterial)
                    &middot; {{ $video->subMaterial->name }}
                @endif
            </span>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            {{-- Pemutar Video Responsif --}}
            <div class="space-y-4 lg:col-span-8">
                <div class="overflow-hidden rounded-2xl border border-line bg-card shadow-sm">
                    @if ($embedUrl)
                        <div class="relative aspect-video w-full bg-navy-dark">
                            <iframe
                                id="bunny-stream-player"
                                data-bunny-player-iframe
                                data-progress-url="{{ route('videos.progress.store', $video) }}"
                                data-last-position="{{ $lastPosition }}"
                                data-duration-seconds="{{ $video->duration_seconds }}"
                                data-is-completed="{{ $isCompleted ? '1' : '0' }}"
                                src="{{ $embedUrl }}"
                                title="{{ $video->title }}"
                                loading="lazy"
                                class="absolute inset-0 h-full w-full border-0"
                                allow="accelerometer; gyroscope; autoplay; encrypted-media; picture-in-picture; fullscreen"
                                allowfullscreen
                            ></iframe>
                        </div>
                    @else
                        <div class="flex aspect-video items-center justify-center bg-mist p-6 text-center">
                            <div class="max-w-md space-y-2">
                                <p class="text-base font-bold text-heading">Pemutar video belum tersedia</p>
                                <p class="text-sm text-slate-muted">{{ $embedError ?: 'Konfigurasi pemutar video sedang disiapkan.' }}</p>
                            </div>
                        </div>
                    @endif

                    <div class="space-y-3 p-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h1 class="font-display text-xl font-bold text-heading sm:text-2xl">
                                    {{ $video->title }}
                                </h1>
                                <p class="mt-1 text-xs text-slate-muted tabular-nums">
                                    Durasi: {{ $video->formattedDuration() }}
                                </p>
                            </div>
                            <span
                                data-player-save-status
                                class="inline-flex items-center rounded-full border border-line bg-mist px-3 py-1 text-xs font-semibold text-heading"
                            >
                                {{ $isCompleted ? 'Selesai ditonton' : ($percent > 0 ? 'Sedang ditonton' : 'Belum ditonton') }}
                            </span>
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between text-xs font-semibold text-slate-muted">
                                <span>Progres tontonan</span>
                                <span data-player-progress-percent class="tabular-nums text-heading">{{ $percent }}%</span>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-mist">
                                <div
                                    data-player-progress-bar
                                    class="h-full rounded-full bg-navy transition-all dark:bg-yellow"
                                    style="width: {{ $percent }}%"
                                ></div>
                            </div>
                        </div>

                        @if ($video->description)
                            <div class="border-t border-line pt-3">
                                <p class="whitespace-pre-line text-sm leading-relaxed text-slate-body">{{ $video->description }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Daftar Video Terkait --}}
            <aside class="lg:col-span-4">
                <div class="rounded-2xl border border-line bg-card p-4 shadow-sm sm:p-5">
                    <h2 class="font-display text-base font-bold text-heading">
                        Daftar Video ({{ $playlist->count() }})
                    </h2>
                    <p class="mt-0.5 text-xs text-slate-muted">{{ $contextLabel }}</p>

                    <div class="mt-4 space-y-2">
                        @foreach ($playlist as $item)
                            @php
                                $itemProgress = $progressMap->get($item->id);
                                $itemPercent = $itemProgress ? $itemProgress->progressPercent() : 0;
                                $isActive = $item->id === $video->id;
                            @endphp
                            <a
                                href="{{ route('videos.show', array_merge(['video' => $item], $contextQuery)) }}"
                                @if ($isActive) aria-current="page" @endif
                                class="block rounded-xl border p-3 transition-colors {{ $isActive ? 'border-navy bg-ice dark:border-yellow dark:bg-navy-dark/60' : 'border-line bg-surface hover:bg-mist' }}"
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <p class="text-sm font-semibold text-heading">{{ $item->title }}</p>
                                    <span class="shrink-0 text-xs tabular-nums text-slate-muted">{{ $item->formattedDuration() }}</span>
                                </div>
                                <div class="mt-1.5 flex items-center justify-between gap-2 text-xs text-slate-muted">
                                    <span>{{ $item->subtestLabel() }}@if ($item->subMaterial) &middot; {{ $item->subMaterial->name }} @endif</span>
                                    <span class="font-semibold tabular-nums {{ $itemPercent >= 100 ? 'text-status-success-fg' : 'text-heading' }}">
                                        {{ $itemPercent >= 100 ? 'Selesai' : $itemPercent.'%' }}
                                    </span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            </aside>
        </div>
    </div>
</x-user.layout>
