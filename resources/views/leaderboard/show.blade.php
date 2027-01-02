@php
    $displayTz = config('progressio.display_timezone', 'Asia/Jakarta');
    $paginator = $data['paginator'];
    $myEntry = $data['my_entry'];
    $isProvisional = $data['is_provisional'];
    $updatedAt = \Illuminate\Support\Carbon::parse($data['updated_at'])->timezone($displayTz);
    $viewerId = (int) auth()->id();
@endphp

<x-user.layout
    title="{{ $title }}"
    description="{{ $subtitle }}"
    active="{{ $activeNav }}"
    max-width="max-w-5xl"
>
    <div class="space-y-6">
        <div>
            <a
                href="{{ $backUrl }}"
                class="inline-flex items-center gap-1.5 text-sm font-semibold text-heading hover:underline"
            >
                <span aria-hidden="true">&larr;</span>
                <span>{{ $backLabel }}</span>
            </a>
        </div>

        <section class="rounded-2xl border border-line bg-card p-5 shadow-sm sm:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($isProvisional)
                            <span class="inline-flex items-center rounded-md border border-gold bg-cream px-2.5 py-0.5 text-xs font-bold text-heading">
                                {{ $data['status_label'] }}
                            </span>
                        @else
                            <span class="inline-flex items-center rounded-md border border-status-success-border bg-status-success-bg px-2.5 py-0.5 text-xs font-bold text-status-success-fg">
                                {{ $data['status_label'] }}
                            </span>
                        @endif
                        <span class="text-xs text-slate-muted tabular-nums">
                            {{ $data['total_participants'] }} peserta dinilai · Diperbarui {{ $updatedAt->format('H:i:s') }} WIB
                        </span>
                    </div>

                    <h1 class="font-display text-2xl font-bold text-heading sm:text-3xl">
                        {{ $title }}
                    </h1>
                    <p class="max-w-2xl text-sm text-slate-body">
                        {{ $subtitle }}
                    </p>
                </div>
            </div>

            {{-- Posisi Peserta Sendiri --}}
            <div class="mt-5 rounded-xl border border-line bg-mist p-4">
                <p class="text-xs font-semibold text-slate-muted">Posisi Kamu</p>
                @if ($myEntry !== null)
                    <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="inline-flex h-11 min-w-11 items-center justify-center rounded-xl bg-navy px-3 font-display text-lg font-bold text-white tabular-nums dark:bg-yellow dark:text-navy">
                                #{{ $myEntry['rank'] }}
                            </span>
                            <div>
                                <p class="text-sm font-bold text-heading">
                                    {{ $myEntry['masked_name'] }}
                                    <span class="ml-1 text-xs font-semibold text-slate-muted">(Kamu)</span>
                                </p>
                                <p class="text-xs text-slate-body tabular-nums">
                                    Durasi: {{ $myEntry['duration_label'] }} ·
                                    <span class="font-semibold {{ $myEntry['passed'] ? 'text-status-success-fg' : 'text-status-error-fg' }}">
                                        {{ $myEntry['passed'] ? 'LULUS' : 'TIDAK LULUS' }}
                                    </span>
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-3 text-xs tabular-nums">
                            <span class="rounded-lg border border-line bg-surface px-2.5 py-1.5">TWK <strong class="text-heading">{{ $myEntry['score_twk'] }}</strong></span>
                            <span class="rounded-lg border border-line bg-surface px-2.5 py-1.5">TIU <strong class="text-heading">{{ $myEntry['score_tiu'] }}</strong></span>
                            <span class="rounded-lg border border-line bg-surface px-2.5 py-1.5">TKP <strong class="text-heading">{{ $myEntry['score_tkp'] }}</strong></span>
                            <span class="rounded-lg bg-navy px-3 py-1.5 font-bold text-white dark:bg-yellow dark:text-navy">Total {{ $myEntry['score_total'] }}</span>
                        </div>
                    </div>
                @else
                    <p class="mt-1 text-sm text-slate-body">
                        Kamu belum menyelesaikan pengerjaan pertama pada paket ini sehingga belum masuk daftar peringkat.
                    </p>
                @endif
            </div>
        </section>

        @if ($paginator->isEmpty())
            <div class="rounded-2xl border border-line bg-card px-6 py-12 text-center">
                <p class="font-display text-base font-bold text-heading">Belum ada peserta di leaderboard</p>
                <p class="mt-1 text-sm text-slate-body">Peringkat akan muncul setelah ada peserta yang menyelesaikan pengerjaan pertama.</p>
            </div>
        @else
            <div tabindex="0" role="region" aria-label="Tabel peringkat peserta" class="overflow-x-auto rounded-2xl border border-line bg-card shadow-sm">
                <table class="w-full border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-line bg-mist text-xs font-semibold text-slate-muted">
                            <th scope="col" class="px-4 py-3">Peringkat</th>
                            <th scope="col" class="px-4 py-3">Peserta</th>
                            <th scope="col" class="px-4 py-3 text-right">TWK</th>
                            <th scope="col" class="px-4 py-3 text-right">TIU</th>
                            <th scope="col" class="px-4 py-3 text-right">TKP</th>
                            <th scope="col" class="px-4 py-3 text-right">Total</th>
                            <th scope="col" class="px-4 py-3 text-right">Durasi</th>
                            <th scope="col" class="px-4 py-3 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($paginator as $row)
                            @php($isMe = (int) $row['user_id'] === $viewerId)
                            <tr class="{{ $isMe ? 'bg-ice/70 font-semibold' : 'hover:bg-mist/50' }}">
                                <td class="whitespace-nowrap px-4 py-3 font-display font-bold text-heading tabular-nums">
                                    #{{ $row['rank'] }}
                                </td>
                                <td class="px-4 py-3 text-navy-ink">
                                    <span>{{ $row['masked_name'] }}</span>
                                    @if ($isMe)
                                        <span class="ml-1.5 inline-flex items-center rounded bg-yellow px-1.5 py-0.5 text-[10px] font-bold text-navy">
                                            Kamu
                                        </span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-slate-body tabular-nums">{{ $row['score_twk'] }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-slate-body tabular-nums">{{ $row['score_tiu'] }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-slate-body tabular-nums">{{ $row['score_tkp'] }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-display font-bold text-heading tabular-nums">{{ $row['score_total'] }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-xs text-slate-muted tabular-nums">{{ $row['duration_label'] }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-center">
                                    @if ($row['passed'])
                                        <span class="inline-flex items-center rounded-md border border-status-success-border bg-status-success-bg px-2 py-0.5 text-xs font-semibold text-status-success-fg">
                                            LULUS
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-md border border-status-error-border bg-status-error-bg px-2 py-0.5 text-xs font-semibold text-status-error-fg">
                                            TIDAK LULUS
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($paginator->hasPages())
                <div>
                    {{ $paginator->links() }}
                </div>
            @endif
        @endif
    </div>
</x-user.layout>
