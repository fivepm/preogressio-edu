@props([
    'title' => 'Portal Peserta',
    'description' => 'Akses akun pembelajaran dan tryout SKD Progressio Edu Solutions.',
    'panelTitle' => 'Belajar terarah menuju sekolah kedinasan impian.',
    'panelSubtitle' => 'Materi TWK, TIU, dan TKP terstruktur dengan simulasi CAT dan evaluasi rutin.',
    'backHref' => null,
    'backLabel' => 'Beranda',
])

@php
    $brand = config('landing.brand');
    $meta = [
        'title' => $title.' | '.$brand['name'],
        'description' => $description,
        'og_image' => $brand['logo_path'],
    ];
    $resolvedBackHref = $backHref ?? route('landing');
@endphp

@extends('layouts.app', [
    'meta' => $meta,
    'brand' => $brand,
])

@section('content')
    <div class="flex min-h-svh flex-col bg-navy text-white dark:bg-surface">
        <header class="border-b border-white/15 dark:border-line">
            <div class="mx-auto flex w-full items-center justify-between gap-4 px-5 py-3.5 sm:px-8 lg:px-12 xl:px-16">
                <a
                    href="{{ route('landing') }}"
                    class="inline-flex shrink-0 items-center rounded-lg bg-white px-2.5 py-1.5 shadow-xs transition-opacity hover:opacity-95"
                    aria-label="{{ $brand['name'] }} - ke beranda"
                >
                    <img
                        src="{{ asset($brand['logo_path']) }}"
                        alt="{{ $brand['name'] }}"
                        width="{{ $brand['logo_width'] }}"
                        height="{{ $brand['logo_height'] }}"
                        class="h-8 w-auto sm:h-9"
                    >
                </a>

                <div class="flex items-center gap-2.5">
                    @isset($headerActions)
                        {{ $headerActions }}
                    @else
                        <a
                            href="{{ $resolvedBackHref }}"
                            class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-white/90 transition-colors hover:bg-white/10 hover:text-white"
                        >
                            {{ $backLabel }}
                        </a>
                    @endisset

                    <button
                        type="button"
                        data-theme-toggle
                        aria-pressed="false"
                        aria-label="Aktifkan tema gelap"
                        class="inline-flex h-11 w-11 items-center justify-center rounded-lg border border-white/25 text-white transition-colors hover:bg-white/10 dark:border-line dark:text-yellow"
                    >
                        <svg data-theme-icon="moon" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79z"/>
                        </svg>
                        <svg data-theme-icon="sun" class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="12" cy="12" r="4"/>
                            <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41"/>
                        </svg>
                    </button>
                </div>
            </div>
        </header>

        <main id="konten-utama" class="mx-auto flex w-full max-w-6xl flex-1 items-center px-5 py-8 sm:px-8 sm:py-10 lg:px-12">
            <div class="grid w-full grid-cols-1 items-center gap-8 lg:grid-cols-12 lg:gap-12">
                {{-- Left Brand Column --}}
                <aside class="lg:col-span-5">
                    <div class="space-y-4 lg:space-y-6">
                        <p class="text-sm font-semibold text-yellow">
                            {{ $brand['tagline'] }}
                        </p>

                        <h2 class="font-display text-2xl leading-tight font-bold text-white sm:text-3xl lg:text-[2rem]">
                            {{ $panelTitle }}
                        </h2>

                        <p class="hidden text-sm leading-relaxed text-white/80 sm:block lg:text-base">
                            {{ $panelSubtitle }}
                        </p>

                        {{-- Brand Motif Visual: Three stepped progress bars + rising gold arrow (desktop) --}}
                        <div class="hidden pt-2 lg:block" aria-hidden="true">
                            <div class="rounded-2xl border border-white/15 bg-navy-dark/70 p-6 dark:border-line dark:bg-card">
                                <svg viewBox="0 0 320 190" fill="none" class="h-auto w-full" xmlns="http://www.w3.org/2000/svg">
                                    {{-- Subtle horizontal guide lines --}}
                                    <line x1="24" y1="158" x2="296" y2="158" stroke="currentColor" stroke-opacity="0.18" stroke-width="1.5"/>
                                    <line x1="24" y1="118" x2="296" y2="118" stroke="currentColor" stroke-opacity="0.1" stroke-width="1" stroke-dasharray="4 6"/>
                                    <line x1="24" y1="78" x2="296" y2="78" stroke="currentColor" stroke-opacity="0.1" stroke-width="1" stroke-dasharray="4 6"/>

                                    {{-- Three stepped progress bars --}}
                                    <rect x="44" y="114" width="48" height="44" rx="8" fill="currentColor" fill-opacity="0.22"/>
                                    <rect x="134" y="84" width="48" height="74" rx="8" fill="currentColor" fill-opacity="0.34"/>
                                    <rect x="224" y="48" width="48" height="110" rx="8" fill="currentColor" fill-opacity="0.5"/>

                                    {{-- Labels below bars --}}
                                    <text x="68" y="176" text-anchor="middle" fill="currentColor" fill-opacity="0.78" font-size="11" font-weight="600">TWK</text>
                                    <text x="158" y="176" text-anchor="middle" fill="currentColor" fill-opacity="0.78" font-size="11" font-weight="600">TIU</text>
                                    <text x="248" y="176" text-anchor="middle" fill="currentColor" fill-opacity="0.78" font-size="11" font-weight="600">TKP</text>

                                    {{-- Rising gold curve arrow --}}
                                    <path
                                        d="M36 132 C 110 124, 178 88, 266 26"
                                        stroke="var(--color-gold)"
                                        stroke-width="4.5"
                                        stroke-linecap="round"
                                    />
                                    <path
                                        d="M250 24 L268 24 L264 42"
                                        stroke="var(--color-gold)"
                                        stroke-width="4.5"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                </svg>

                                <div class="mt-4 grid grid-cols-3 gap-3 border-t border-white/10 pt-4 text-center dark:border-line">
                                    <div>
                                        <p class="font-display text-lg font-bold text-white tabular-nums">110</p>
                                        <p class="text-xs text-white/75">Soal SKD</p>
                                    </div>
                                    <div>
                                        <p class="font-display text-lg font-bold text-white tabular-nums">100</p>
                                        <p class="text-xs text-white/75">Menit CAT</p>
                                    </div>
                                    <div>
                                        <p class="font-display text-lg font-bold text-yellow tabular-nums">3</p>
                                        <p class="text-xs text-white/75">Subtes Inti</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </aside>

                {{-- Right Form Column --}}
                <section class="lg:col-span-7">
                    <div class="rounded-2xl border border-white/15 bg-navy-dark p-6 shadow-xl sm:p-8 dark:border-line dark:bg-card">
                        {{ $slot }}
                    </div>
                </section>
            </div>
        </main>

        <footer class="border-t border-white/15 py-5 dark:border-line">
            <div class="mx-auto flex w-full flex-col items-center justify-between gap-2 px-5 text-center text-xs text-white/70 sm:flex-row sm:px-8 lg:px-12 xl:px-16">
                <p>{{ $brand['name'] }}. {{ $brand['tagline'] }}.</p>
                <p>Persiapan SKD dan Seleksi Sekolah Kedinasan</p>
            </div>
        </footer>
    </div>
@endsection
