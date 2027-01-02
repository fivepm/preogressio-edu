@props([
    'videos',
    'progressMap',
    'source' => 'paket',
    'refSlug' => '',
    'title' => 'Video Pembelajaran Bonus',
])

@if ($videos->isNotEmpty())
    <section class="rounded-2xl border border-line bg-card p-5 shadow-sm sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-display text-lg font-bold text-heading">{{ $title }}</h2>
                <p class="mt-0.5 text-xs text-slate-muted">
                    {{ $videos->count() }} video tersedia untuk akses aktif kamu.
                </p>
            </div>
        </div>

        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
            @foreach ($videos as $video)
                @php
                    $prog = $progressMap->get($video->id);
                    $pct = $prog ? $prog->progressPercent() : 0;
                    $done = $prog ? $prog->isCompleted() : false;
                @endphp
                <a
                    href="{{ route('videos.show', ['video' => $video, 'sumber' => $source, 'ref' => $refSlug]) }}"
                    class="group flex flex-col justify-between gap-3 rounded-xl border border-line bg-surface p-4 transition-colors hover:border-navy hover:bg-mist dark:hover:border-yellow"
                >
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between gap-2 text-xs text-slate-muted">
                            <span class="font-semibold text-heading">
                                {{ $video->subtestLabel() }}
                                @if ($video->subMaterial)
                                    &middot; {{ $video->subMaterial->name }}
                                @endif
                            </span>
                            <span class="tabular-nums">{{ $video->formattedDuration() }}</span>
                        </div>
                        <p class="text-sm font-bold text-heading group-hover:underline">
                            {{ $video->title }}
                        </p>
                    </div>

                    <div class="space-y-1">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-slate-muted">Progres</span>
                            <span class="font-semibold tabular-nums {{ $done ? 'text-status-success-fg' : 'text-heading' }}">
                                {{ $done ? 'Selesai' : $pct.'%' }}
                            </span>
                        </div>
                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-mist">
                            <div
                                class="h-full rounded-full {{ $done ? 'bg-status-success-fg' : 'bg-navy dark:bg-yellow' }}"
                                style="width: {{ $pct }}%"
                            ></div>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    </section>
@endif
