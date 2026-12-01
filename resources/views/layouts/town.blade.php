{{--
    Bare shell for a town's branded "Xplore [Town]" page. Unlike layouts.public it renders no
    XploreSmithers header, footer or site-wide modals: the page brings the town's own header and
    footer so the town reads as its own brand.
--}}
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>[x-cloak]{display:none !important;}</style>
    {{-- Lets reveal-on-scroll styles apply only when JavaScript runs, so nothing stays hidden without it. --}}
    <script>document.documentElement.classList.add('js');</script>

    <title>@yield('title')</title>
    <meta name="description" content="@yield('meta_description')">
    <link rel="canonical" href="@yield('canonical', url()->current())">
    @hasSection('robots')
        <meta name="robots" content="@yield('robots')">
    @endif
    @hasSection('favicon')
        <link rel="icon" href="@yield('favicon')">
    @else
        <link rel="icon" type="image/png" href="{{ asset(setting('footer_logo_path')) }}">
    @endif
    @stack('meta')

    @if (app()->isProduction() && config('services.google_analytics.measurement_id'))
        @php($gaMeasurementId = config('services.google_analytics.measurement_id'))
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $gaMeasurementId }}"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', @json($gaMeasurementId));
        </script>
    @endif

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=outfit:400,500,600,700|playfair-display:500,600,700,500i&display=swap" rel="stylesheet">

    {{-- The apps' WebViews keep numeric trail URLs (see layouts.public). --}}
    <script>window.IS_NATIVE_APP = @json(\App\Support\AppClient::isApp());</script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="font-sans antialiased bg-white text-gray-800">
    @yield('content')
    @stack('scripts')
</body>
</html>
