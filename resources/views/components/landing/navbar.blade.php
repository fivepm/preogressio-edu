@props(['brand', 'navigation', 'waUrl'])

<header
    id="site-header"
    data-scrolled="false"
    class="fixed inset-x-0 top-0 z-50 border-b border-transparent bg-transparent transition-colors duration-250"
>
    <div class="mx-auto flex w-full items-center justify-between gap-4 px-5 py-3.5 sm:px-8 lg:px-12 xl:px-16">
        <a
            href="#konten-utama"
            data-header-logo-wrap
            class="inline-flex shrink-0 items-center rounded-lg bg-white px-2.5 py-1.5 shadow-xs transition-all duration-250"
            aria-label="{{ $brand['name'] }} - kembali ke atas"
        >
            <img
                src="{{ asset($brand['logo_path']) }}"
                alt="{{ $brand['name'] }}"
                width="{{ $brand['logo_width'] }}"
                height="{{ $brand['logo_height'] }}"
                fetchpriority="high"
                class="h-8 w-auto sm:h-9"
            >
        </a>

        <nav aria-label="Navigasi utama" class="hidden items-center gap-7 md:flex">
            @foreach ($navigation as $item)
                <a
                    href="{{ $item['href'] }}"
                    data-header-link
                    class="py-2 text-sm font-semibold text-white/95 transition-colors hover:text-yellow"
                >
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        <div class="hidden items-center gap-2.5 md:flex">
            <button
                type="button"
                data-theme-toggle
                data-header-icon-btn
                aria-pressed="false"
                aria-label="Aktifkan tema gelap"
                class="inline-flex h-11 w-11 items-center justify-center rounded-lg border border-white/30 text-white transition-colors hover:bg-white/15"
            >
                <svg data-theme-icon="moon" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79z"/>
                </svg>
                <svg data-theme-icon="sun" class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="12" cy="12" r="4"/>
                    <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41"/>
                </svg>
            </button>

            <a
                href="{{ route('register') }}"
                data-header-cta
                class="inline-flex min-h-11 items-center justify-center rounded-lg bg-yellow px-5 py-2.5 text-sm font-bold text-navy transition-colors hover:bg-gold-deep active:translate-y-px"
            >
                Daftar
            </a>
            <a
                href="{{ route('login') }}"
                data-header-login
                class="inline-flex min-h-11 items-center justify-center rounded-lg border border-white/40 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:border-white hover:bg-white/10 active:translate-y-px"
            >
                Masuk
            </a>
        </div>

        <div class="flex items-center gap-2 md:hidden">
            <button
                type="button"
                data-theme-toggle
                data-header-icon-btn
                aria-pressed="false"
                aria-label="Aktifkan tema gelap"
                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-white/30 text-white transition-colors hover:bg-white/15"
            >
                <svg data-theme-icon="moon" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79z"/>
                </svg>
                <svg data-theme-icon="sun" class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="12" cy="12" r="4"/>
                    <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41"/>
                </svg>
            </button>

            <button
                type="button"
                id="mobile-menu-toggle"
                data-header-icon-btn
                aria-expanded="false"
                aria-controls="mobile-nav"
                aria-label="Buka menu navigasi"
                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-white/30 text-white transition-colors hover:bg-white/15"
            >
                <svg data-menu-icon="open" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/>
                </svg>
                <svg data-menu-icon="close" class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/>
                </svg>
            </button>
        </div>
    </div>

    <div id="mobile-nav" class="hidden border-t border-line bg-card md:hidden">
        <nav aria-label="Navigasi mobile" class="mx-auto flex w-full flex-col gap-1 px-5 py-4 sm:px-8">
            @foreach ($navigation as $item)
                <a
                    href="{{ $item['href'] }}"
                    data-mobile-nav-link
                    class="flex min-h-11 items-center rounded-lg px-3 text-base font-semibold text-navy-ink transition-colors hover:bg-mist hover:text-heading"
                >
                    {{ $item['label'] }}
                </a>
            @endforeach

            <div class="mt-3 grid grid-cols-2 gap-2.5">
                <a
                    href="{{ route('register') }}"
                    data-mobile-nav-link
                    class="inline-flex min-h-11 items-center justify-center rounded-lg bg-navy px-4 py-2.5 text-sm font-bold text-white transition-colors hover:bg-navy-dark dark:bg-yellow dark:text-navy dark:hover:bg-gold-deep"
                >
                    Daftar
                </a>
                <a
                    href="{{ route('login') }}"
                    data-mobile-nav-link
                    class="inline-flex min-h-11 items-center justify-center rounded-lg border border-navy bg-transparent px-4 py-2.5 text-sm font-semibold text-heading transition-colors hover:bg-mist dark:border-line"
                >
                    Masuk
                </a>
            </div>
        </nav>
    </div>
</header>
