@props([
    'title' => 'Portal Master',
    'description' => 'Portal pembahasan paket try out SKD khusus akun master Progressio Edu Solutions.',
    'maxWidth' => 'max-w-7xl',
])

@php
    $brand = config('landing.brand');
    $meta = [
        'title' => $title.' | Master '.$brand['name'],
        'description' => $description,
        'og_image' => $brand['logo_path'],
    ];
    $master = \Illuminate\Support\Facades\Auth::guard('master')->user();
@endphp

@extends('layouts.app', [
    'meta' => $meta,
    'brand' => $brand,
])

@section('content')
    <div class="user-portal-bg flex min-h-svh flex-col text-navy-ink">
        <header class="user-portal-header sticky top-0 z-30 text-white">
            <div class="mx-auto flex w-full max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
                <div class="flex items-center gap-3">
                    <a
                        href="{{ route('master.packages.index') }}"
                        class="inline-flex shrink-0 items-center rounded-lg bg-white px-2.5 py-1.5 shadow-xs transition-opacity hover:opacity-95"
                        aria-label="{{ $brand['name'] }} - Portal Master"
                    >
                        <img
                            src="{{ asset($brand['logo_path']) }}"
                            alt="{{ $brand['name'] }}"
                            width="{{ $brand['logo_width'] }}"
                            height="{{ $brand['logo_height'] }}"
                            class="h-7 w-auto sm:h-8"
                        >
                    </a>
                    <span class="rounded-md bg-yellow px-2.5 py-0.5 text-xs font-bold text-navy">
                        Master
                    </span>
                </div>

                <div class="flex items-center gap-2.5">
                    @if ($master)
                        <span class="hidden text-xs font-semibold text-white/90 sm:inline">
                            {{ $master->name }}
                        </span>
                    @endif

                    <button
                        type="button"
                        data-theme-toggle
                        aria-pressed="false"
                        aria-label="Aktifkan tema gelap"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-white/25 bg-white/10 text-white transition-colors hover:bg-white/20"
                    >
                        <svg data-theme-icon="moon" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79z"/>
                        </svg>
                        <svg data-theme-icon="sun" class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="12" cy="12" r="4"/>
                            <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41"/>
                        </svg>
                    </button>

                    <form method="POST" action="{{ route('master.logout') }}" data-loading-form>
                        @csrf
                        <button
                            type="submit"
                            data-submit-button
                            data-loading-text="Keluar..."
                            class="inline-flex min-h-10 items-center gap-1.5 rounded-lg border border-white/25 bg-white/10 px-3.5 py-2 text-xs font-semibold text-white transition-colors hover:bg-white/20"
                        >
                            <span data-button-label>Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <main id="konten-utama" class="flex-1 px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
            <div class="mx-auto w-full {{ $maxWidth }} space-y-6">
                @if (session('status'))
                    <x-auth.alert type="success">
                        {{ session('status') }}
                    </x-auth.alert>
                @endif

                @if (session('error'))
                    <x-auth.alert type="error">
                        {{ session('error') }}
                    </x-auth.alert>
                @endif

                {{ $slot }}
            </div>
        </main>

        <footer class="border-t border-line bg-surface/90 py-5 backdrop-blur-xs">
            <div class="mx-auto flex w-full max-w-7xl flex-col items-center justify-between gap-2 px-4 text-center text-xs text-slate-muted sm:flex-row sm:px-6 lg:px-8">
                <p>{{ $brand['name'] }} · Portal Master Pembahasan</p>
                <p>Persiapan SKD dan Seleksi Sekolah Kedinasan</p>
            </div>
        </footer>
    </div>
@endsection
