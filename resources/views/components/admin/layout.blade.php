@props([
    'title' => 'Panel Admin',
    'subtitle' => null,
    'description' => 'Panel administrasi Progressio Edu Solutions.',
    'active' => 'operators',
])

@php
    $brand = config('landing.brand');
    $meta = [
        'title' => $title.' | Admin '.$brand['name'],
        'description' => $description,
        'og_image' => $brand['logo_path'],
    ];

    $adminName = trim((string) config('progressio.admin.name', 'Administrator')) ?: 'Administrator';

    $navItems = [
        [
            'key' => 'operators',
            'label' => 'Operator Soal',
            'href' => route('admin.operators.index'),
            'icon' => 'users',
        ],
        [
            'key' => 'masters',
            'label' => 'Akun Master',
            'href' => \Illuminate\Support\Facades\Route::has('admin.masters.index')
                ? route('admin.masters.index')
                : '#',
            'icon' => 'award',
        ],
        [
            'key' => 'packages',
            'label' => 'Paket Try Out',
            'href' => route('admin.packages.index'),
            'icon' => 'package',
        ],
        [
            'key' => 'bundles',
            'label' => 'Paket Belajar',
            'href' => \Illuminate\Support\Facades\Route::has('admin.bundles.index')
                ? route('admin.bundles.index')
                : '#',
            'icon' => 'layers',
        ],
        [
            'key' => 'akbars',
            'label' => 'Try Out Akbar',
            'href' => \Illuminate\Support\Facades\Route::has('admin.akbars.index')
                ? route('admin.akbars.index')
                : '#',
            'icon' => 'award',
        ],
        [
            'key' => 'videos',
            'label' => 'Video Belajar',
            'href' => \Illuminate\Support\Facades\Route::has('admin.videos.index')
                ? route('admin.videos.index')
                : '#',
            'icon' => 'video',
        ],
        [
            'key' => 'classes',
            'label' => 'Kelas Offline',
            'href' => \Illuminate\Support\Facades\Route::has('admin.classes.index')
                ? route('admin.classes.index')
                : '#',
            'icon' => 'users',
        ],
        [
            'key' => 'package-exports',
            'label' => 'Export PDF',
            'href' => \Illuminate\Support\Facades\Route::has('admin.package-exports.index')
                ? route('admin.package-exports.index')
                : '#',
            'icon' => 'printer',
        ],
        [
            'key' => 'sub-materials',
            'label' => 'Sub Materi',
            'href' => \Illuminate\Support\Facades\Route::has('admin.sub-materials.index')
                ? route('admin.sub-materials.index')
                : '#',
            'icon' => 'layers',
        ],
        [
            'key' => 'promo-codes',
            'label' => 'Kode Promo',
            'href' => \Illuminate\Support\Facades\Route::has('admin.promo-codes.index')
                ? route('admin.promo-codes.index')
                : '#',
            'icon' => 'tag',
        ],
        [
            'key' => 'banners',
            'label' => 'Banner Promo',
            'href' => \Illuminate\Support\Facades\Route::has('admin.banners.index')
                ? route('admin.banners.index')
                : '#',
            'icon' => 'image',
        ],
        [
            'key' => 'transactions',
            'label' => 'Transaksi',
            'href' => route('admin.transactions.index'),
            'icon' => 'receipt',
        ],
        [
            'key' => 'entitlements',
            'label' => 'Hak Akses',
            'href' => \Illuminate\Support\Facades\Route::has('admin.entitlements.index')
                ? route('admin.entitlements.index')
                : route('admin.transactions.index'),
            'icon' => 'key',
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
            aria-label="Navigasi panel admin"
            class="hidden lg:sticky lg:top-0 lg:flex lg:h-svh lg:w-64 lg:shrink-0 lg:flex-col lg:border-r lg:border-line lg:bg-surface"
        >
            <div class="flex items-center justify-between gap-2 border-b border-line px-4 py-4">
                <a
                    href="{{ route('admin.operators.index') }}"
                    class="inline-flex shrink-0 items-center rounded-lg py-0.5 transition-colors dark:bg-white dark:px-2 dark:py-1"
                    aria-label="{{ $brand['name'] }} Panel Admin"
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
                    Admin
                </span>
            </div>

            <nav aria-label="Menu utama admin" class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
                @foreach ($navItems as $item)
                    @php($isActive = $active === $item['key'])
                    <a
                        href="{{ $item['href'] }}"
                        @if ($isActive) aria-current="page" @endif
                        class="flex min-h-11 items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-semibold transition-colors {{ $isActive ? 'bg-navy text-white dark:bg-yellow dark:text-navy' : 'text-heading hover:bg-mist' }}"
                    >
                        @switch($item['icon'])
                            @case('users')
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                    <circle cx="9" cy="7" r="4"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
                                </svg>
                                @break
                            @case('award')
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <circle cx="12" cy="8" r="6"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>
                                </svg>
                                @break
                            @case('package')
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m3.3 7 8.7 5 8.7-5M12 22V12"/>
                                </svg>
                                @break
                            @case('printer')
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <polyline points="6 9 6 2 18 2 18 9"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                                    <rect width="12" height="8" x="6" y="14"/>
                                </svg>
                                @break
                            @case('layers')
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83Z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m22 12.65-9.17 4.16a2 2 0 0 1-1.66 0L2 12.65"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m22 17.65-9.17 4.16a2 2 0 0 1-1.66 0L2 17.65"/>
                                </svg>
                                @break
                            @case('tag')
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/>
                                    <circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/>
                                </svg>
                                @break
                            @case('image')
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <rect width="18" height="18" x="3" y="3" rx="2" ry="2"/>
                                    <circle cx="9" cy="9" r="2"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>
                                </svg>
                                @break
                            @case('receipt')
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h8M8 11h8M8 15h5"/>
                                </svg>
                                @break
                            @case('key')
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <circle cx="7.5" cy="15.5" r="4.5"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 2-9.6 9.6M15.5 7.5l3 3L22 7l-3-3"/>
                                </svg>
                                @break
                            @case('video')
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m16 13 5.223 3.482a.5.5 0 0 0 .777-.416V7.87a.5.5 0 0 0-.752-.432L16 10.5"/>
                                    <rect width="14" height="12" x="2" y="6" rx="2"/>
                                </svg>
                                @break
                        @endswitch
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="mt-auto border-t border-line p-3 space-y-2.5">
                <div class="rounded-lg bg-mist px-3 py-2">
                    <p class="text-[11px] font-medium text-slate-muted">Masuk sebagai</p>
                    <p class="truncate text-xs font-bold text-heading">{{ $adminName }}</p>
                </div>

                <form method="POST" action="{{ route('admin.logout') }}" data-loading-form>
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
                        <span data-button-label>Keluar Admin</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Mobile Drawer (<dialog> top layer) --}}
        <dialog
            id="admin-mobile-drawer"
            aria-label="Menu navigasi admin"
            class="progressio-drawer m-0 h-svh max-h-none w-72 max-w-[82vw] border-r border-line bg-surface p-0 text-navy-ink lg:hidden"
        >
            <div class="flex h-full flex-col">
                <div class="flex items-center justify-between gap-2 border-b border-line px-4 py-3.5">
                    <a
                        href="{{ route('admin.operators.index') }}"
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
                        data-admin-drawer-close
                        autofocus
                        aria-label="Tutup menu navigasi"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-line text-heading hover:bg-mist"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 6 6 18M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <nav aria-label="Menu utama admin" class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
                    @foreach ($navItems as $item)
                        @php($isActive = $active === $item['key'])
                        <a
                            href="{{ $item['href'] }}"
                            @if ($isActive) aria-current="page" @endif
                            class="flex min-h-11 items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-semibold transition-colors {{ $isActive ? 'bg-navy text-white dark:bg-yellow dark:text-navy' : 'text-heading hover:bg-mist' }}"
                        >
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </nav>

                <div class="mt-auto border-t border-line p-3 space-y-2.5">
                    <div class="rounded-lg bg-mist px-3 py-2">
                        <p class="text-[11px] font-medium text-slate-muted">Masuk sebagai</p>
                        <p class="truncate text-xs font-bold text-heading">{{ $adminName }}</p>
                    </div>

                    <form method="POST" action="{{ route('admin.logout') }}" data-loading-form>
                        @csrf
                        <button
                            type="submit"
                            data-submit-button
                            data-loading-text="Keluar..."
                            class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg border border-status-error-border bg-status-error-bg px-3.5 py-2 text-sm font-semibold text-status-error-fg transition-opacity hover:opacity-90"
                        >
                            <span data-button-label>Keluar Admin</span>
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
                        data-admin-drawer-open
                        aria-controls="admin-mobile-drawer"
                        aria-expanded="false"
                        aria-label="Buka menu navigasi admin"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-line text-heading hover:bg-mist"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>

                    <a
                        href="{{ route('admin.operators.index') }}"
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
