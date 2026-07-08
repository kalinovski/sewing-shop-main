<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('shop.name'))</title>
    @hasSection('meta_description')
        <meta name="description" content="@yield('meta_description')">
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,500;9..144,600&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/bss.css') }}">
    <link rel="stylesheet" href="{{ asset('css/girly-theme.css') }}">
    @stack('styles')
</head>
<body>
    <div class="bss-page">
        <x-site-header :active="$activeNav ?? null" />

        <main class="bss-main @yield('main_class')">
            @yield('content')
        </main>

        <x-site-footer />
    </div>

    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
    <script src="{{ asset('js/bss.js') }}"></script>
    @stack('scripts')
</body>
</html>
