@props([
    'title' => 'Portal Progressio Edu Solutions',
    'description' => 'Akses akun pembelajaran dan persiapan SKD Progressio Edu Solutions.',
    'maxWidth' => 'max-w-md',
    'backHref' => null,
    'backLabel' => 'Kembali ke beranda',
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
    <div class="flex min-h-svh flex-col bg-mist text-navy-ink">
        <header class="border-b border-line bg-surface">
            <div class="mx-auto flex w-full items-center justify-between gap-4 px-5 py-3.5 sm:px-8 lg:px-12 xl:px-16">
                <a
                    href="{{ route('landing') }}"
                    class="inline-flex shrink-0 items-center rounded-lg py-1 transition-colors dark:bg-white dark:px-2.5 dark:py-1.5"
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
                            class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-heading transition-colors hover:bg-mist"
                        >
                            {{ $backLabel }}
                        </a>
                    @endisset

                    <button
                        type="button"
                        data-theme-toggle
                        aria-pressed="false"
                        aria-label="Aktifkan tema gelap"
                        class="inline-flex h-11 w-11 items-center justify-center rounded-lg border border-line text-heading transition-colors hover:bg-mist"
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

        <main id="konten-utama" class="flex flex-1 items-center justify-center px-4 py-8 sm:px-6 sm:py-12">
            <div class="w-full {{ $maxWidth }}">
                {{ $slot }}
            </div>
        </main>

        <footer class="border-t border-line bg-surface py-5">
            <div class="mx-auto flex w-full flex-col items-center justify-between gap-2 px-5 text-center text-xs text-slate-muted sm:flex-row sm:px-8 lg:px-12 xl:px-16">
                <p>{{ $brand['name'] }}. {{ $brand['tagline'] }}.</p>
                <p>Persiapan SKD dan Seleksi Sekolah Kedinasan</p>
            </div>
        </footer>
    </div>
@endsection
