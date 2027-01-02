@props([
    'title' => 'Portal Peserta',
    'description' => 'Portal belajar dan try out SKD Progressio Edu Solutions.',
    'active' => 'dashboard',
    'maxWidth' => 'max-w-6xl',
])

@php
    $brand = config('landing.brand');
    $meta = [
        'title' => $title.' | '.$brand['name'],
        'description' => $description,
        'og_image' => $brand['logo_path'],
    ];

    $user = \Illuminate\Support\Facades\Auth::user();
    $photoUrl = $user?->profilePhotoUrl();

    $navItems = [
        [
            'key' => 'dashboard',
            'label' => 'Dashboard',
            'href' => route('dashboard'),
        ],
        [
            'key' => 'packages',
            'label' => 'Katalog Paket',
            'href' => route('packages.index'),
        ],
        [
            'key' => 'bundles',
            'label' => 'Paket Belajar',
            'href' => \Illuminate\Support\Facades\Route::has('bundles.index')
                ? route('bundles.index')
                : '#',
        ],
        [
            'key' => 'akbar',
            'label' => 'Try Out Akbar',
            'href' => \Illuminate\Support\Facades\Route::has('akbar.index')
                ? route('akbar.index')
                : '#',
        ],
        [
            'key' => 'classes',
            'label' => 'Kelas Offline',
            'href' => \Illuminate\Support\Facades\Route::has('classes.index')
                ? route('classes.index')
                : '#',
        ],
        [
            'key' => 'my-packages',
            'label' => 'Paket Try Out Saya',
            'href' => route('packages.mine'),
        ],
    ];
@endphp

@extends('layouts.app', [
    'meta' => $meta,
    'brand' => $brand,
])

@section('content')
    <div class="user-portal-bg flex min-h-svh flex-col text-navy-ink">
        <header class="user-portal-header sticky top-0 z-30 text-white">
            <div class="mx-auto flex w-full max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 md:grid md:grid-cols-[1fr_auto_1fr] lg:px-8">
                <div class="flex items-center">
                    <a
                        href="{{ route('dashboard') }}"
                        class="inline-flex shrink-0 items-center rounded-lg bg-white px-2.5 py-1.5 shadow-xs transition-opacity hover:opacity-95"
                        aria-label="{{ $brand['name'] }} - ke dashboard"
                    >
                        <img
                            src="{{ asset($brand['logo_path']) }}"
                            alt="{{ $brand['name'] }}"
                            width="{{ $brand['logo_width'] }}"
                            height="{{ $brand['logo_height'] }}"
                            class="h-7 w-auto sm:h-8"
                        >
                    </a>
                </div>

                <nav aria-label="Menu utama peserta" class="hidden items-center justify-center gap-1.5 md:flex">
                    @foreach ($navItems as $item)
                        @php($isActive = $active === $item['key'])
                        <a
                            href="{{ $item['href'] }}"
                            @if ($isActive) aria-current="page" @endif
                            class="inline-flex min-h-10 items-center rounded-lg px-4 py-2 text-sm font-semibold transition-colors {{ $isActive ? 'bg-yellow font-bold text-navy shadow-xs' : 'text-white/95 hover:bg-white/15 hover:text-white' }}"
                        >
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </nav>

                <div class="flex items-center justify-end gap-2.5">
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

                    {{-- Menu Profil Lingkaran (Foto / Ikon Orang) --}}
                    <div class="relative" data-profile-menu-root>
                        <button
                            type="button"
                            data-profile-menu-toggle
                            aria-haspopup="menu"
                            aria-expanded="false"
                            aria-controls="user-profile-dropdown"
                            aria-label="Menu akun peserta"
                            class="inline-flex h-10 w-10 items-center justify-center overflow-hidden rounded-full border-2 border-white/75 bg-white/15 text-white shadow-xs transition-transform hover:scale-105 hover:border-yellow"
                        >
                            @if ($photoUrl)
                                <img
                                    src="{{ $photoUrl }}"
                                    alt="{{ $user->name }}"
                                    class="h-full w-full object-cover"
                                >
                            @else
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                    <circle cx="12" cy="7" r="4"/>
                                </svg>
                            @endif
                        </button>

                        <div
                            id="user-profile-dropdown"
                            role="menu"
                            class="hidden absolute right-0 mt-2.5 w-60 origin-top-right overflow-hidden rounded-xl border border-line bg-card text-navy-ink shadow-xl"
                        >
                            @if ($user)
                                <div class="border-b border-line bg-mist px-4 py-3">
                                    <p class="truncate text-sm font-bold text-heading">{{ $user->name }}</p>
                                    <p class="truncate text-xs text-slate-muted">{{ $user->email }}</p>
                                </div>
                            @endif

                            <div class="p-1.5">
                                <a
                                    href="{{ route('profile.show') }}"
                                    role="menuitem"
                                    class="flex min-h-10 items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-semibold transition-colors {{ $active === 'profile' ? 'bg-ice text-heading' : 'text-navy-ink hover:bg-mist' }}"
                                >
                                    <svg class="h-4 w-4 shrink-0 text-slate-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                        <circle cx="12" cy="7" r="4"/>
                                    </svg>
                                    <span>Profil</span>
                                </a>

                                <a
                                    href="{{ route('orders.index') }}"
                                    role="menuitem"
                                    class="flex min-h-10 items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-semibold transition-colors {{ $active === 'orders' ? 'bg-ice text-heading' : 'text-navy-ink hover:bg-mist' }}"
                                >
                                    <svg class="h-4 w-4 shrink-0 text-slate-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/>
                                    </svg>
                                    <span>Transaksi</span>
                                </a>

                                @if (\Illuminate\Support\Facades\Route::has('classes.mine'))
                                    <a
                                        href="{{ route('classes.mine') }}"
                                        role="menuitem"
                                        class="flex min-h-10 items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-semibold transition-colors {{ $active === 'my-classes' ? 'bg-ice text-heading' : 'text-navy-ink hover:bg-mist' }}"
                                    >
                                        <svg class="h-4 w-4 shrink-0 text-slate-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                            <circle cx="9" cy="7" r="4"/>
                                        </svg>
                                        <span>Kelas Saya</span>
                                    </a>
                                @endif
                            </div>

                            <div class="border-t border-line p-1.5">
                                <form method="POST" action="{{ route('logout') }}" data-loading-form>
                                    @csrf
                                    <button
                                        type="submit"
                                        role="menuitem"
                                        data-submit-button
                                        data-loading-text="Keluar..."
                                        class="flex min-h-10 w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-sm font-semibold text-status-error-fg transition-colors hover:bg-status-error-bg"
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
                        </div>
                    </div>

                    <button
                        type="button"
                        data-user-nav-toggle
                        aria-controls="user-mobile-nav"
                        aria-expanded="false"
                        aria-label="Buka menu navigasi"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-white/25 bg-white/10 text-white transition-colors hover:bg-white/20 md:hidden"
                    >
                        <svg data-user-nav-icon="open" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                        <svg data-user-nav-icon="close" class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 6 6 18M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>

            {{-- Menu Mobile Dropdown di Header --}}
            <div id="user-mobile-nav" class="hidden border-t border-white/15 px-4 py-3 md:hidden">
                <nav aria-label="Menu mobile peserta" class="flex flex-col gap-1.5">
                    @foreach ($navItems as $item)
                        @php($isActive = $active === $item['key'])
                        <a
                            href="{{ $item['href'] }}"
                            @if ($isActive) aria-current="page" @endif
                            class="inline-flex min-h-11 items-center rounded-lg px-3.5 py-2 text-sm font-semibold transition-colors {{ $isActive ? 'bg-yellow font-bold text-navy' : 'text-white/95 hover:bg-white/15' }}"
                        >
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </nav>
            </div>
        </header>

        <main id="konten-utama" class="flex-1 px-4 py-7 sm:px-6 sm:py-9 lg:px-8">
            <div class="mx-auto w-full {{ $maxWidth }}">
                {{ $slot }}
            </div>
        </main>

        <footer class="border-t border-line bg-surface/90 py-5 backdrop-blur-xs">
            <div class="mx-auto flex w-full max-w-7xl flex-col items-center justify-between gap-2 px-4 text-center text-xs text-slate-muted sm:flex-row sm:px-6 lg:px-8">
                <p>{{ $brand['name'] }}. {{ $brand['tagline'] }}.</p>
                <p>Persiapan SKD dan Seleksi Sekolah Kedinasan</p>
            </div>
        </footer>
    </div>
@endsection
