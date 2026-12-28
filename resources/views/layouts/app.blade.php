<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $meta['title'] ?? 'Progressio Edu Solutions' }}</title>
    <meta name="description" content="{{ $meta['description'] ?? '' }}">
    <meta name="theme-color" content="#003461">
    <link rel="icon" type="image/png" href="{{ asset($brand['icon_path'] ?? 'images/icon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset($brand['icon_path'] ?? 'images/icon.png') }}">

    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    <meta property="og:site_name" content="{{ $brand['name'] ?? 'Progressio Edu Solutions' }}">
    <meta property="og:title" content="{{ $meta['title'] ?? 'Progressio Edu Solutions' }}">
    <meta property="og:description" content="{{ $meta['description'] ?? '' }}">
    <meta property="og:url" content="{{ url()->current() }}">
    @if (! empty($meta['og_image']))
        <meta property="og:image" content="{{ asset($meta['og_image']) }}">
    @endif

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $meta['title'] ?? 'Progressio Edu Solutions' }}">
    <meta name="twitter:description" content="{{ $meta['description'] ?? '' }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white text-navy-ink antialiased selection:bg-yellow/40 selection:text-navy">
    <a
        href="#konten-utama"
        class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:rounded-md focus:bg-navy focus:px-4 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-white"
    >
        Langsung ke konten utama
    </a>

    @yield('content')
</body>
</html>
