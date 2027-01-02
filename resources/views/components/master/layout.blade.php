@props([
    'title' => 'Portal Master',
    'subtitle' => null,
    'description' => 'Portal pembahasan paket try out SKD khusus akun master Progressio Edu Solutions.',
    'active' => 'packages',
])

@php
    $brand = config('landing.brand');
    $meta = [
        'title' => $title.' | Master '.$brand['name'],
        'description' => $description,
        'og_image' => $brand['logo_path'],
    ];

    $master = \Illuminate\Support\Facades\Auth::guard('master')->user();
    $masterName = $master?->name ?? 'Master';
    $masterUsername = $master?->username ?? 'master';

    $isPackagesActive = in_array($active, ['packages', 'packages-cpns', 'packages-kedinasan'], true);

    $packageTypeItems = [
        [
            'key' => 'packages',
            'label' => 'Semua Paket Terbit',
            'short' => 'ALL',
            'href' => route('master.packages.index'),
        ],
        [
            'key' => 'packages-cpns',
            'label' => 'Paket CPNS',
            'short' => 'CPNS',
            'href' => route('master.packages.index', ['type' => 'cpns']),
        ],
        [
            'key' => 'packages-kedinasan',
            'label' => 'Sekolah Kedinasan',
            'short' => 'KDN',
            'href' => route('master.packages.index', ['type' => 'kedinasan']),
        ],
    ];
@endphp

@extends('layouts.app', [
    'meta' => $meta,
    'brand' => $brand,
])

@section('content')
    <div class="flex min-h-svh flex-col bg-mist text-navy-ink lg:flex-row">
        {{-- Sidebar Desktop --}}
        <aside
            aria-label="Navigasi portal master"
            class="hidden lg:sticky lg:top-0 lg:flex lg:h-svh lg:w-64 lg:shrink-0 lg:flex-col lg:border-r lg:border-line lg:bg-surface"
        >
            <div class="flex items-center justify-between gap-2 border-b border-line px-4 py-4">
                <a
                    href="{{ route('master.packages.index') }}"
                    class="inline-flex shrink-0 items-center rounded-lg py-0.5 transition-colors dark:bg-white dark:px-2 dark:py-1"
                    aria-label="{{ $brand['name'] }} Portal Master"
                >
                    <img
                        src="{{ asset($brand['logo_path']) }}"
                        alt="{{ $brand['name'] }}"
                        width="{{ $brand['logo_width'] }}"
                        height="{{ $brand['logo_height'] }}"
                        class="h-7 w-auto"
                    >
                </a>
                <span class="rounded-md border border-line bg-mist px-2 py-0.5 text-[11px] font-semibold text-slate-muted">
                    Master
                </span>
            </div>

            <nav aria-label="Menu utama master" class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
                {{-- Dropdown Pembahasan Paket --}}
                <details class="group" @if ($isPackagesActive) open @endif>
                    <summary
                        class="flex min-h-11 list-none items-center justify-between gap-2 rounded-lg px-3.5 py-2.5 text-sm font-semibold transition-colors {{ $isPackagesActive ? 'bg-mist text-heading' : 'text-heading hover:bg-mist' }} [&::-webkit-details-marker]:hidden"
                    >
                        <span class="flex items-center gap-3">
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>
                            </svg>
                            <span>Pembahasan Paket</span>
                        </span>
                        <svg class="h-4 w-4 shrink-0 text-slate-muted transition-transform duration-200 group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                        </svg>
                    </summary>

                    <div class="mt-1 space-y-1 pl-4">
                        @foreach ($packageTypeItems as $item)
                            @php($isActive = $active === $item['key'])
                            <a
                                href="{{ $item['href'] }}"
                                @if ($isActive) aria-current="page" @endif
                                class="flex min-h-10 items-center justify-between gap-2 rounded-lg px-3 py-2 text-sm font-semibold transition-colors {{ $isActive ? 'bg-navy text-white dark:bg-yellow dark:text-navy' : 'text-slate-body hover:bg-mist hover:text-heading' }}"
                            >
                                <span>{{ $item['label'] }}</span>
                                <span class="rounded px-1.5 py-0.5 text-[10px] font-bold {{ $isActive ? 'bg-white/20 text-white dark:bg-navy/15 dark:text-navy' : 'bg-mist text-slate-muted' }}">
                                    {{ $item['short'] }}
                                </span>
                            </a>
                        @endforeach
                    </div>
                </details>

                {{-- Hasil Peserta --}}
                <a
                    href="{{ route('master.results.index') }}"
                    @if ($active === 'results') aria-current="page" @endif
                    class="flex min-h-11 items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-semibold transition-colors {{ $active === 'results' ? 'bg-navy text-white dark:bg-yellow dark:text-navy' : 'text-heading hover:bg-mist' }}"
                >
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18h18"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="m19 9-5 5-4-4-3 3"/>
                    </svg>
                    <span>Hasil Peserta</span>
                </a>
            </nav>

            <div class="mt-auto space-y-2.5 border-t border-line p-3">
                <div class="rounded-lg bg-mist px-3 py-2">
                    <p class="truncate text-xs font-bold text-heading">{{ $masterName }}</p>
                    <p class="truncate text-[11px] font-medium text-slate-muted">{{ $masterUsername }}</p>
                </div>

                <form method="POST" action="{{ route('master.logout') }}" data-loading-form>
                    @csrf
                    <button
                        type="submit"
                        data-submit-button
                        data-loading-text="Keluar..."
                        class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg border border-status-error-border bg-status-error-bg px-3.5 py-2 text-sm font-semibold text-status-error-fg transition-opacity hover:opacity-90"
                    >
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                            <polyline points="16 17 21 12 16 7"/>
                            <line x1="21" y1="12" x2="9" y2="12"/>
                        </svg>
                        <span data-button-label>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Mobile Drawer (<dialog> top layer) --}}
        <dialog
            id="master-mobile-drawer"
            data-sidebar-drawer
            aria-label="Menu navigasi master"
            class="progressio-drawer m-0 h-svh max-h-none w-72 max-w-[82vw] border-r border-line bg-surface p-0 text-navy-ink lg:hidden"
        >
            <div class="flex h-full flex-col">
                <div class="flex items-center justify-between gap-2 border-b border-line px-4 py-3.5">
                    <a
                        href="{{ route('master.packages.index') }}"
                        class="inline-flex shrink-0 items-center rounded-lg py-0.5 dark:bg-white dark:px-2 dark:py-1"
                    >
                        <img
                            src="{{ asset($brand['logo_path']) }}"
                            alt="{{ $brand['name'] }}"
                            width="{{ $brand['logo_width'] }}"
                            height="{{ $brand['logo_height'] }}"
                            class="h-7 w-auto"
                        >
                    </a>
                    <button
                        type="button"
                        data-drawer-close="master-mobile-drawer"
                        autofocus
                        aria-label="Tutup menu navigasi"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-line text-heading hover:bg-mist"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 6 6 18M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <nav aria-label="Menu utama master" class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
                    <details class="group" @if ($isPackagesActive) open @endif>
                        <summary
                            class="flex min-h-11 list-none items-center justify-between gap-2 rounded-lg px-3.5 py-2.5 text-sm font-semibold transition-colors {{ $isPackagesActive ? 'bg-mist text-heading' : 'text-heading hover:bg-mist' }} [&::-webkit-details-marker]:hidden"
                        >
                            <span>Pembahasan Paket</span>
                            <svg class="h-4 w-4 shrink-0 text-slate-muted transition-transform duration-200 group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                            </svg>
                        </summary>
                        <div class="mt-1 space-y-1 pl-4">
                            @foreach ($packageTypeItems as $item)
                                @php($isActive = $active === $item['key'])
                                <a
                                    href="{{ $item['href'] }}"
                                    @if ($isActive) aria-current="page" @endif
                                    class="flex min-h-10 items-center justify-between gap-2 rounded-lg px-3 py-2 text-sm font-semibold transition-colors {{ $isActive ? 'bg-navy text-white dark:bg-yellow dark:text-navy' : 'text-slate-body hover:bg-mist hover:text-heading' }}"
                                >
                                    <span>{{ $item['label'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    </details>

                    <a
                        href="{{ route('master.results.index') }}"
                        @if ($active === 'results') aria-current="page" @endif
                        class="flex min-h-11 items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-semibold transition-colors {{ $active === 'results' ? 'bg-navy text-white dark:bg-yellow dark:text-navy' : 'text-heading hover:bg-mist' }}"
                    >
                        <span>Hasil Peserta</span>
                    </a>
                </nav>

                <div class="mt-auto space-y-2.5 border-t border-line p-3">
                    <div class="rounded-lg bg-mist px-3 py-2">
                        <p class="truncate text-xs font-bold text-heading">{{ $masterName }}</p>
                        <p class="truncate text-[11px] font-medium text-slate-muted">{{ $masterUsername }}</p>
                    </div>

                    <form method="POST" action="{{ route('master.logout') }}" data-loading-form>
                        @csrf
                        <button
                            type="submit"
                            data-submit-button
                            data-loading-text="Keluar..."
                            class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg border border-status-error-border bg-status-error-bg px-3.5 py-2 text-sm font-semibold text-status-error-fg transition-opacity hover:opacity-90"
                        >
                            <span data-button-label>Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        </dialog>

        {{-- Kolom Konten Utama --}}
        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Topbar Mobile --}}
            <header class="sticky top-0 z-30 flex items-center justify-between gap-3 border-b border-line bg-surface px-4 py-3 lg:hidden">
                <div class="flex items-center gap-2.5">
                    <button
                        type="button"
                        data-drawer-open="master-mobile-drawer"
                        aria-controls="master-mobile-drawer"
                        aria-expanded="false"
                        aria-label="Buka menu navigasi master"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-line text-heading hover:bg-mist"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>

                    <a
                        href="{{ route('master.packages.index') }}"
                        class="inline-flex shrink-0 items-center rounded-lg py-0.5 dark:bg-white dark:px-2 dark:py-1"
                    >
                        <img
                            src="{{ asset($brand['logo_path']) }}"
                            alt="{{ $brand['name'] }}"
                            width="{{ $brand['logo_width'] }}"
                            height="{{ $brand['logo_height'] }}"
                            class="h-7 w-auto"
                        >
                    </a>
                </div>

                <button
                    type="button"
                    data-theme-toggle
                    aria-pressed="false"
                    aria-label="Aktifkan tema gelap"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-line text-heading transition-colors hover:bg-mist"
                >
                    <svg data-theme-icon="moon" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79z"/>
                    </svg>
                    <svg data-theme-icon="sun" class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="4"/>
                        <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41"/>
                    </svg>
                </button>
            </header>

            {{-- Header Halaman --}}
            <div class="border-b border-line bg-surface px-4 py-4 sm:px-6 lg:px-8">
                <div class="mx-auto flex w-full max-w-7xl flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <h1 class="font-display text-xl font-bold tracking-tight text-heading sm:text-2xl">
                            {{ $title }}
                        </h1>
                        @if ($subtitle)
                            <p class="mt-0.5 text-sm text-slate-body">
                                {{ $subtitle }}
                            </p>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        @isset($headerActions)
                            {{ $headerActions }}
                        @endisset

                        <button
                            type="button"
                            data-theme-toggle
                            aria-pressed="false"
                            aria-label="Aktifkan tema gelap"
                            class="hidden h-10 w-10 items-center justify-center rounded-lg border border-line text-heading transition-colors hover:bg-mist lg:inline-flex"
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
            </div>

            {{-- Konten --}}
            <main id="konten-utama" class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                <div class="mx-auto w-full max-w-7xl space-y-6">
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
        </div>
    </div>
@endsection
