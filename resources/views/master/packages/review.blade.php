@php
    $reviewPayload = [
        'items' => $reviewItems,
        'subtestCounts' => $subtestCounts,
    ];
@endphp

<x-master.layout
    title="Pembahasan: {{ $package->name }}"
    description="Pembahasan lengkap TWK, TIU, TKP dan KEY MASTER untuk paket {{ $package->name }}."
    max-width="max-w-7xl"
>
    @push('head')
        @vite(['resources/css/exam.css', 'resources/js/exam.js'])
    @endpush

    <script type="application/json" id="master-review-state">@json($reviewPayload)</script>

    <div x-data="masterReview" class="space-y-5">
        {{-- Kartu Ringkasan Paket --}}
        <section class="rounded-2xl border border-line bg-card p-4 shadow-xs sm:p-6">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="min-w-0 flex-1">
                    <a
                        href="{{ route('master.packages.index') }}"
                        class="inline-flex items-center gap-1.5 text-sm font-semibold text-heading transition-colors hover:opacity-80"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/>
                        </svg>
                        Kembali ke Daftar Paket
                    </a>

                    <h1 class="mt-2 truncate font-display text-lg font-bold text-heading sm:text-xl">
                        Pembahasan: {{ $package->name }}
                    </h1>
                    <div class="mt-1.5 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs text-slate-body tabular-nums">
                        <span class="font-semibold text-navy-ink">{{ $package->typeLabel() }}</span>
                        <span class="text-slate-muted">|</span>
                        <span>Total {{ count($reviewItems) }} soal (TWK {{ $subtestCounts['twk'] }}, TIU {{ $subtestCounts['tiu'] }}, TKP {{ $subtestCounts['tkp'] }})</span>
                        <span class="text-slate-muted">|</span>
                        <span>Ambang Batas: TWK {{ $package->passing_twk }} · TIU {{ $package->passing_tiu }} · TKP {{ $package->passing_tkp }}</span>
                    </div>
                </div>

                <div class="flex shrink-0 items-center lg:hidden">
                    <button
                        type="button"
                        @click="openDrawer()"
                        aria-label="Buka daftar soal"
                        class="inline-flex min-h-10 items-center gap-1.5 rounded-lg border border-line bg-mist px-3.5 text-xs font-semibold text-heading transition-colors hover:bg-ice"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <rect x="3" y="3" width="7" height="7" rx="1"/>
                            <rect x="14" y="3" width="7" height="7" rx="1"/>
                            <rect x="3" y="14" width="7" height="7" rx="1"/>
                            <rect x="14" y="14" width="7" height="7" rx="1"/>
                        </svg>
                        <span>Daftar Soal</span>
                    </button>
                </div>
            </div>
        </section>

        @if (empty($reviewItems))
            <x-auth.card title="Belum Ada Soal di Paket Ini">
                <p class="text-sm text-slate-body">Paket ini belum memiliki soal untuk ditampilkan.</p>
            </x-auth.card>
        @else
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
                {{-- Kolom Kiri: 1 Soal Aktif + Pembahasan + KEY MASTER --}}
                <section
                    x-ref="reviewStage"
                    aria-label="Detail soal dan pembahasan"
                    class="rounded-2xl border border-line bg-card p-5 shadow-xs sm:p-7 lg:col-span-8"
                >
                    <template x-if="currentItem">
                        <div class="space-y-6">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line pb-4">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center rounded-md bg-navy px-2.5 py-1 font-display text-xs font-bold text-white dark:bg-yellow dark:text-navy tabular-nums">
                                        Soal <span class="ml-1" x-text="currentItem.position"></span>
                                    </span>
                                    <span
                                        class="inline-flex items-center rounded-md border border-line bg-mist px-2.5 py-1 text-xs font-bold text-heading"
                                        x-text="currentItem.subtest_label"
                                    ></span>
                                    <span
                                        x-show="currentItem.sub_material_name"
                                        class="text-xs font-medium text-slate-muted"
                                        x-text="currentItem.sub_material_name"
                                    ></span>
                                </div>

                                <span
                                    x-show="correctOptionSummary(currentItem)"
                                    class="inline-flex items-center rounded-md border border-status-success-border bg-status-success-bg px-2.5 py-1 text-xs font-bold text-status-success-fg"
                                    x-text="correctOptionSummary(currentItem)"
                                ></span>
                            </div>

                            {{-- Isi Soal --}}
                            <div class="space-y-4">
                                <div
                                    x-show="currentItem.body"
                                    x-html="currentItem.body"
                                    class="exam-prose text-base leading-relaxed text-navy-ink"
                                ></div>

                                <template x-if="currentItem.image_url">
                                    <div class="overflow-hidden rounded-xl border border-line bg-mist p-2">
                                        <img
                                            :src="currentItem.image_url"
                                            :alt="'Gambar soal nomor ' + currentItem.position"
                                            class="mx-auto max-h-96 rounded-lg object-contain"
                                        >
                                    </div>
                                </template>
                            </div>

                            {{-- Opsi A-E --}}
                            <div class="space-y-2.5">
                                <template x-for="opt in currentItem.options" :key="currentItem.position + '-' + opt.label">
                                    <div
                                        :class="{
                                            'border-status-success-border bg-status-success-bg/70': (!currentItem.is_tkp && opt.is_correct) || (currentItem.is_tkp && opt.tkp_point === 5),
                                            'border-line bg-surface': !((!currentItem.is_tkp && opt.is_correct) || (currentItem.is_tkp && opt.tkp_point === 5)),
                                        }"
                                        class="flex items-start gap-3 rounded-xl border p-3.5 sm:p-4"
                                    >
                                        <span
                                            :class="{
                                                'bg-status-success-border text-white': (!currentItem.is_tkp && opt.is_correct) || (currentItem.is_tkp && opt.tkp_point === 5),
                                                'bg-navy text-white dark:bg-yellow dark:text-navy': !((!currentItem.is_tkp && opt.is_correct) || (currentItem.is_tkp && opt.tkp_point === 5)),
                                            }"
                                            class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md font-display text-xs font-bold"
                                            x-text="opt.label"
                                        ></span>

                                        <div class="min-w-0 flex-1 space-y-2">
                                            <div
                                                x-show="opt.body"
                                                x-html="opt.body"
                                                class="exam-prose text-sm leading-relaxed text-navy-ink"
                                            ></div>
                                            <template x-if="opt.image_url">
                                                <img
                                                    :src="opt.image_url"
                                                    :alt="'Gambar opsi ' + opt.label"
                                                    class="max-h-48 rounded-lg border border-line object-contain"
                                                >
                                            </template>
                                        </div>

                                        <div class="shrink-0">
                                            <template x-if="currentItem.is_tkp && opt.tkp_point !== null">
                                                <span
                                                    :class="opt.tkp_point === 5 ? 'bg-yellow text-navy font-bold' : 'bg-mist text-slate-body border border-line font-semibold'"
                                                    class="inline-flex items-center rounded-md px-2.5 py-0.5 text-xs tabular-nums"
                                                    x-text="'Poin ' + opt.tkp_point"
                                                ></span>
                                            </template>
                                            <template x-if="!currentItem.is_tkp && opt.is_correct">
                                                <span class="inline-flex items-center rounded-md bg-status-success-border px-2.5 py-0.5 text-xs font-bold text-white">
                                                    Kunci
                                                </span>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            {{-- Card Pembahasan & KEY MASTER --}}
                            <div class="space-y-4 rounded-2xl border border-line bg-mist p-4 sm:p-5">
                                <div class="space-y-2">
                                    <h2 class="font-display text-sm font-bold text-heading">Pembahasan</h2>
                                    <template x-if="currentItem.explanation">
                                        <div
                                            x-html="currentItem.explanation"
                                            class="exam-prose text-sm leading-relaxed text-slate-body"
                                        ></div>
                                    </template>
                                    <template x-if="!currentItem.explanation && !currentItem.explanation_image_url">
                                        <p class="text-sm italic text-slate-muted">Pembahasan belum diisi.</p>
                                    </template>
                                    <template x-if="currentItem.explanation_image_url">
                                        <img
                                            :src="currentItem.explanation_image_url"
                                            :alt="'Gambar pembahasan soal nomor ' + currentItem.position"
                                            class="mt-2 max-h-80 rounded-xl border border-line bg-surface object-contain"
                                        >
                                    </template>
                                </div>

                                <template x-if="currentItem.key_master">
                                    <div class="rounded-xl border border-gold bg-cream p-4">
                                        <h3 class="font-display text-xs font-bold tracking-wide text-heading">
                                            KEY MASTER
                                        </h3>
                                        <div
                                            x-html="currentItem.key_master"
                                            class="exam-prose mt-1.5 text-sm leading-relaxed text-navy-ink"
                                        ></div>
                                    </div>
                                </template>
                            </div>

                            {{-- Navigasi Sebelumnya / Selanjutnya --}}
                            <div class="flex items-center justify-between gap-3 border-t border-line pt-4">
                                <button
                                    type="button"
                                    @click="prevQuestion()"
                                    :disabled="!hasPrev"
                                    class="inline-flex min-h-10 items-center gap-1.5 rounded-lg border border-line px-4 py-2 text-sm font-semibold text-heading transition-colors hover:bg-mist disabled:cursor-not-allowed disabled:opacity-45"
                                >
                                    <span>&larr; Sebelumnya</span>
                                </button>

                                <span class="text-xs font-semibold text-slate-muted tabular-nums">
                                    <span x-text="currentItem.position"></span> / <span x-text="items.length"></span>
                                </span>

                                <button
                                    type="button"
                                    @click="nextQuestion()"
                                    :disabled="!hasNext"
                                    class="inline-flex min-h-10 items-center gap-1.5 rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-navy-dark disabled:cursor-not-allowed disabled:opacity-45 dark:bg-yellow dark:font-bold dark:text-navy dark:hover:bg-gold-deep"
                                >
                                    <span>Selanjutnya &rarr;</span>
                                </button>
                            </div>
                        </div>
                    </template>
                </section>

                {{-- Kolom Kanan (Desktop): Dropdown Subtes & Grid 5 Kolom --}}
                <aside class="hidden space-y-4 rounded-2xl border border-line bg-card p-5 shadow-xs lg:sticky lg:top-24 lg:col-span-4 lg:block">
                    <div class="space-y-2">
                        <label for="master-subtest-select" class="block text-xs font-bold text-heading">
                            Pilih Materi Subtes
                        </label>
                        <select
                            id="master-subtest-select"
                            :value="activeSubtest"
                            @change="onSubtestChange($event.target.value)"
                            class="w-full rounded-lg border border-line bg-surface px-3 py-2 text-sm font-semibold text-navy-ink focus:border-navy focus:outline-none dark:focus:border-yellow"
                        >
                            <option value="twk">TWK ({{ $subtestCounts['twk'] }} soal)</option>
                            <option value="tiu">TIU ({{ $subtestCounts['tiu'] }} soal)</option>
                            <option value="tkp">TKP ({{ $subtestCounts['tkp'] }} soal)</option>
                        </select>
                    </div>

                    <div class="grid max-h-[60vh] grid-cols-5 gap-2 overflow-y-auto pr-1">
                        <template x-for="item in subtestItems" :key="'desk-' + item.index">
                            <button
                                type="button"
                                @click="goTo(item.index)"
                                :aria-current="currentIndex === item.index ? 'step' : null"
                                :class="currentIndex === item.index
                                    ? 'border-navy bg-navy text-white ring-2 ring-gold dark:border-yellow dark:bg-yellow dark:text-navy'
                                    : 'border-line bg-surface text-heading hover:bg-mist'"
                                class="flex h-10 items-center justify-center rounded-lg border text-xs font-bold tabular-nums transition-colors"
                                x-text="item.position"
                            ></button>
                        </template>
                    </div>
                </aside>
            </div>

            {{-- Laci Daftar Soal Mobile (<dialog>) --}}
            <dialog
                x-ref="drawerDialog"
                aria-label="Daftar nomor soal"
                class="progressio-drawer m-0 ml-auto h-svh max-h-none w-80 max-w-[86vw] border-l border-line bg-card p-0 text-navy-ink lg:hidden"
            >
                <div class="flex h-full flex-col">
                    <div class="flex items-center justify-between border-b border-line px-4 py-3.5">
                        <h2 class="font-display text-sm font-bold text-heading">Daftar Nomor Soal</h2>
                        <button
                            type="button"
                            @click="closeDrawer()"
                            aria-label="Tutup daftar soal"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-line text-heading hover:bg-mist"
                        >
                            &times;
                        </button>
                    </div>

                    <div class="space-y-4 overflow-y-auto p-4">
                        <select
                            :value="activeSubtest"
                            @change="onSubtestChange($event.target.value)"
                            class="w-full rounded-lg border border-line bg-surface px-3 py-2 text-sm font-semibold text-navy-ink"
                        >
                            <option value="twk">TWK ({{ $subtestCounts['twk'] }} soal)</option>
                            <option value="tiu">TIU ({{ $subtestCounts['tiu'] }} soal)</option>
                            <option value="tkp">TKP ({{ $subtestCounts['tkp'] }} soal)</option>
                        </select>

                        <div class="grid grid-cols-5 gap-2">
                            <template x-for="item in subtestItems" :key="'mob-' + item.index">
                                <button
                                    type="button"
                                    @click="goTo(item.index)"
                                    :class="currentIndex === item.index
                                        ? 'border-navy bg-navy text-white ring-2 ring-gold dark:border-yellow dark:bg-yellow dark:text-navy'
                                        : 'border-line bg-surface text-heading hover:bg-mist'"
                                    class="flex h-10 items-center justify-center rounded-lg border text-xs font-bold tabular-nums transition-colors"
                                    x-text="item.position"
                                ></button>
                            </template>
                        </div>
                    </div>
                </div>
            </dialog>
        @endif
    </div>
</x-master.layout>
