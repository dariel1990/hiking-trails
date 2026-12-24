<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- XploreSmithers Pro: web entitlement flag consumed by the gating helpers.
         When the subscriptions switch is off, every web visitor is treated as
         entitled so all Pro features are unlocked and the paywall never shows. --}}
    <script>
        window.xsWeb = {
            subscriptionsEnabled: {{ subscriptions_enabled() ? 'true' : 'false' }},
            entitled: {{ ! subscriptions_enabled() || (auth()->check() && auth()->user()->hasActiveProEntitlement()) ? 'true' : 'false' }},
            loggedIn: {{ auth()->check() ? 'true' : 'false' }},
            proUrl: @json(route('pro.show'))
        };
        window.xsAppDownloadUrl = @json(config('services.android_app.play_store_url'));
        window.xsIosAppDownloadUrl = @json(config('services.ios_app.app_store_url'));

        {{-- Review prompt: which store/listing this visitor should be sent to, and
             the engagement thresholds before they are asked. See
             partials/review-prompt-modal.blade.php. --}}
        window.xsReview = {
            enabled: {{ setting('review_prompt_enabled') ? 'true' : 'false' }},
            channel: @json(review_channel()),
            url: @json(review_url()),
            {{-- All three, so the native bridge can correct a mis-sniffed User-Agent. --}}
            urls: {
                ios: @json(review_url('ios')),
                android: @json(review_url('android')),
                web: @json(review_url('web'))
            },
            eventUrl: @json(url('/api/review-prompt/event')),
            minPageViews: {{ (int) setting('review_prompt_min_page_views') }},
            minSessions: {{ (int) setting('review_prompt_min_sessions') }},
            minDays: {{ (int) setting('review_prompt_min_days') }},
            snoozeDays: {{ (int) setting('review_prompt_snooze_days') }}
        };
</script>
    <style>[x-cloak]{display:none !important;}</style>

    <title>@yield('title', setting('default_page_title'))</title>
    <!-- Meta Tags Stack -->
    @stack('meta')
    @if (app()->isProduction() && config('services.google_analytics.measurement_id'))
        @php $gaMeasurementId = config('services.google_analytics.measurement_id'); @endphp
        <!-- Google tag (gtag.js) -->
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $gaMeasurementId }}"></script>
        <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());

        gtag('config', @json($gaMeasurementId));
        </script>
    @endif
    <link rel="icon" type="image/png" href="{{ asset(setting('footer_logo_path')) }}">

    {{-- SEO Meta Tags. Pages override these by defining the matching section. --}}
    <meta name="description" content="@yield('meta_description', setting('meta_description'))">
    <meta name="keywords" content="@yield('meta_keywords', setting('meta_keywords'))">
    <link rel="canonical" href="@yield('canonical', url()->current())">
    @hasSection('robots')
        <meta name="robots" content="@yield('robots')">
    @endif

    <!-- Fonts - Using Inter like XploreSmithers -->
    <link href="https://fonts.bunny.net/css?family=Inter:300,400,500,600,700,800" rel="stylesheet">
    
    <!-- Additional design fonts for headings -->
    <link href="https://fonts.bunny.net/css?family=Playfair+Display:400,500,600,700" rel="stylesheet">

    {{-- Trail page links: browsers get /trails/{slug}; the native apps' WebViews keep /trails/{id}, which they parse for favorites and offline downloads. --}}
    <script>
        window.IS_NATIVE_APP = @json(\App\Support\AppClient::isApp());
        window.trailUrl = function (trail) {
            if (!trail) { return '/trails'; }
            var key = (!window.IS_NATIVE_APP && trail.slug) ? trail.slug : trail.id;
            return '/trails/' + encodeURIComponent(key);
        };
        // A ?trail= value may be an ID (apps, old links) or a slug (browsers).
        window.trailMatchesKey = function (trail, key) {
            if (!trail || key === null || key === undefined || key === '') { return false; }
            return String(trail.id) === String(key) || (!!trail.slug && trail.slug === String(key));
        };
    </script>

    <!-- Scripts -->
    @include('partials.upload-limits-meta')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    @stack('styles')
</head>
<body class="font-sans antialiased bg-gray-50">
    @unless(request()->routeIs('login', 'register'))
    <!-- Navigation - Enhanced with XploreSmithers styling -->
    <nav id="site-nav" data-town-brand="@yield('nav_town')" class="fixed top-0 w-full bg-white/95 backdrop-blur-md shadow-lg z-50 transition-all duration-300 {{ request()->routeIs('map') ? 'max-md:hidden' : '' }}">
        <div class="w-full px-4">
            <div class="flex justify-between items-center h-20">
                <!-- Logo - Enhanced with brand elements -->
                <a href="{{ setting('main_site_url') ?: url('/') }}" class="flex items-center space-x-2 {{ request()->routeIs('map') ? 'hidden md:flex' : 'flex' }}">
                    <div class="relative">
                        <img src="{{ asset(setting('header_logo_path')) }}"
                            alt="{{ setting('site_name') }} Logo"
                            class="w-12 h-12 object-contain transition-all duration-300 group-hover:scale-105">
                    </div>
                    <div class="flex flex-col">
                        <span class="text-2xl font-bold text-gray-900 tracking-tight">{{ setting('site_name') }}</span>
                        <span class="text-xs text-accent-600 font-medium tracking-wider uppercase">{{ setting('tagline') }}</span>
                    </div>
                </a>

                

                @php
                    $contestLinks = collect(config('contests'))
                        ->filter(fn (array $contest, string $type) => \App\Models\LightsContest::hasCurrent($type))
                        ->map(fn (array $contest) => ['icon' => $contest['menu_icon'], 'label' => $contest['menu_label'], 'url' => route($contest['route']), 'active' => request()->routeIs($contest['route'], $contest['route'].'.*'), 'badge' => 'Live'])
                        ->values()
                        ->all();
                    $navGroups = [
                        [
                            'label' => 'Xplore',
                            'items' => [
                                ['icon' => 'fa-person-hiking', 'label' => 'Hiking Trails', 'url' => route('trails.index'), 'active' => request()->routeIs('trails.index')],
                                ['icon' => 'fa-fish', 'label' => 'Fishing Lakes', 'url' => route('fishing-lakes.index'), 'active' => request()->routeIs('fishing-lakes.index')],
                                ['icon' => 'fa-person-skiing-nordic', 'label' => 'Ski Trails', 'url' => route('trail-networks.index', ['type' => 'ski']), 'active' => request()->routeIs('trail-networks.index') && request()->query('type') === 'ski'],
                                ['icon' => 'fa-person-biking', 'label' => 'Mountain Bike Trails', 'url' => route('trail-networks.index', ['type' => 'mountain_biking']), 'active' => request()->routeIs('trail-networks.index') && request()->query('type') === 'mountain_biking'],
                            ],
                        ],
                        [
                            'label' => 'Things to Do',
                            'items' => [
                                ['icon' => 'fa-route', 'label' => 'Tours', 'url' => route('tours.index'), 'active' => request()->routeIs('tours.*')],
                                ['icon' => 'fa-calendar-days', 'label' => 'Events', 'url' => route('local-events.index'), 'active' => request()->routeIs('local-events.*', 'christmas-parade')],
                                ...$contestLinks,
                            ],
                        ],
                    ];
                    foreach ($navGroups as $navGroupIndex => $navGroup) {
                        $navGroups[$navGroupIndex]['active'] = collect($navGroup['items'])->contains('active', true);
                    }
                    $navLocalGroup = [
                        'label' => 'Local',
                        'items' => [
                            ['icon' => 'fa-store', 'label' => 'Local Businesses', 'url' => route('businesses.public.index'), 'active' => request()->routeIs('businesses.public.*')],
                            ['icon' => 'fa-city', 'label' => 'Explore by Town', 'url' => route('towns.index'), 'active' => request()->routeIs('towns.*')],
                        ],
                    ];
                    $navLinkClass = 'relative whitespace-nowrap text-forest-700 hover:text-accent-600 font-medium transition-all duration-300 py-2 group text-[clamp(0.875rem,0.55rem+0.45vw,1rem)]';
                @endphp

                <!-- Desktop Navigation -->
                <div class="hidden lg:flex items-center gap-[clamp(1rem,0.2rem+1.4vw,2rem)]">
                    <a href="{{ route('home') }}"
                       class="{{ $navLinkClass }} {{ request()->routeIs('home') ? 'text-accent-700' : '' }}">
                        <span>Home</span>
                        <div class="absolute bottom-0 left-0 w-0 h-0.5 bg-accent-600 group-hover:w-full transition-all duration-300 {{ request()->routeIs('home') ? 'w-full' : '' }}"></div>
                    </a>

                    @foreach($navGroups as $navGroup)
                        <div class="relative" x-data="{ open: false }"
                             @mouseenter="open = true" @mouseleave="open = false"
                             @keydown.escape="open = false; $refs.trigger.focus()"
                             @focusout="if (! $el.contains($event.relatedTarget)) open = false">
                            <button type="button" x-ref="trigger" @click="open = !open"
                                    :aria-expanded="open" aria-haspopup="true"
                                    class="{{ $navLinkClass }} inline-flex items-center gap-1 {{ $navGroup['active'] ? 'text-accent-700' : '' }}">
                                <span>{{ $navGroup['label'] }}</span>
                                <svg class="h-4 w-4 transition-transform duration-200" :class="open && 'rotate-180'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                <div class="absolute bottom-0 left-0 w-0 h-0.5 bg-accent-600 group-hover:w-full transition-all duration-300 {{ $navGroup['active'] ? 'w-full' : '' }}"></div>
                            </button>

                            <div x-show="open" x-cloak
                                 x-transition:enter="transition ease-out duration-150"
                                 x-transition:enter-start="opacity-0 -translate-y-1"
                                 x-transition:enter-end="opacity-100 translate-y-0"
                                 x-transition:leave="transition ease-in duration-100"
                                 x-transition:leave-start="opacity-100 translate-y-0"
                                 x-transition:leave-end="opacity-0 -translate-y-1"
                                 class="absolute left-0 top-full pt-2 z-50">
                                <div class="flex w-56 flex-col gap-0.5 overflow-hidden rounded-2xl bg-white p-2 shadow-xl ring-1 ring-black/5">
                                    @foreach($navGroup['items'] as $navItem)
                                        <a href="{{ $navItem['url'] }}"
                                           @if($navItem['active']) aria-current="page" @endif
                                           class="flex items-center justify-between gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition-colors {{ $navItem['active'] ? 'bg-accent-50 text-accent-700' : 'text-forest-700 hover:bg-gray-50 hover:text-accent-600' }}">
                                            <span>{{ $navItem['label'] }}</span>
                                            @if(! empty($navItem['badge']))
                                                <span class="rounded-full bg-red-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-red-700">{{ $navItem['badge'] }}</span>
                                            @endif
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endforeach

                    <a href="{{ route('businesses.public.index') }}"
                       class="{{ $navLinkClass }} {{ request()->routeIs('businesses.public.*') ? 'text-accent-700' : '' }}">
                        <span>Local Businesses</span>
                        <div class="absolute bottom-0 left-0 w-0 h-0.5 bg-accent-600 group-hover:w-full transition-all duration-300 {{ request()->routeIs('businesses.public.*') ? 'w-full' : '' }}"></div>
                    </a>
                    <a href="{{ route('towns.index') }}"
                       class="{{ $navLinkClass }} {{ request()->routeIs('towns.*') ? 'text-accent-700' : '' }}">
                        <span>Towns</span>
                        <div class="absolute bottom-0 left-0 w-0 h-0.5 bg-accent-600 group-hover:w-full transition-all duration-300 {{ request()->routeIs('towns.*') ? 'w-full' : '' }}"></div>
                    </a>

                    <a href="{{ route('map') }}"
                       class="inline-flex items-center gap-2 whitespace-nowrap rounded-full px-4 py-2 font-medium shadow-sm transition-all duration-300 text-[clamp(0.875rem,0.55rem+0.45vw,1rem)] bg-accent-500 text-white hover:brightness-95 {{ request()->routeIs('map') ? 'ring-2 ring-accent-200' : '' }}">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
                        <span>Map</span>
                    </a>

                    @guest
                        <a href="{{ route('login') }}"
                           class="inline-flex items-center gap-2 bg-forest-700 hover:bg-forest-800 text-white font-medium px-5 py-2 rounded-lg shadow-sm transition-all duration-300">
                            <span>Sign in</span>
                        </a>
                    @endguest

                    @auth
                        @php($navUser = auth()->user())
                        @php($navIsPro = $navUser->hasActiveProEntitlement())
                        <div class="relative" x-data="{ open: false }">
                            <button type="button" @click="open = !open" @keydown.escape.window="open = false"
                                    :aria-expanded="open" aria-haspopup="true"
                                    class="relative flex items-center gap-2.5 rounded-full pl-1 pr-2.5 py-1 hover:bg-gray-100 transition-colors focus:outline-none focus:ring-2 focus:ring-forest-600/20">
                                <span class="relative flex h-9 w-9 items-center justify-center rounded-full bg-gradient-to-br from-forest-600 to-forest-800 text-white text-sm font-semibold shadow-sm overflow-hidden">
                                    @if($navUser->avatar_url)
                                        <img src="{{ $navUser->avatar_url }}" alt="" class="h-full w-full object-cover">
                                    @else
                                        {{ $navUser->initials }}
                                    @endif
                                    @if($navIsPro)
                                        <span class="absolute -bottom-0.5 -right-0.5 h-3.5 w-3.5 rounded-full bg-accent-500 ring-2 ring-white" title="XploreSmithers Pro"></span>
                                    @endif
                                </span>
                                @if(! empty($pendingLegalTitles))
                                    <span class="absolute left-8 top-0.5 h-3 w-3 rounded-full bg-red-500 ring-2 ring-white" data-legal-notice-dot></span>
                                    <span class="sr-only">You have a policy update to review</span>
                                @endif
                                <span class="hidden 2xl:block text-sm font-medium text-forest-700 max-w-[120px] truncate">{{ $navUser->name }}</span>
                                <svg class="h-4 w-4 text-gray-400 transition-transform duration-200" :class="open && 'rotate-180'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>

                            <div x-show="open" x-cloak @click.away="open = false"
                                 x-transition:enter="transition ease-out duration-200"
                                 x-transition:enter-start="opacity-0 -translate-y-1 scale-95"
                                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                 x-transition:leave="transition ease-in duration-150"
                                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                 x-transition:leave-end="opacity-0 -translate-y-1 scale-95"
                                 class="absolute right-0 mt-2 w-64 origin-top-right rounded-2xl bg-white shadow-xl ring-1 ring-black/5 overflow-hidden z-50">
                                <div class="flex items-center gap-3 px-4 py-4 bg-gray-50 border-b border-gray-100">
                                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-gradient-to-br from-forest-600 to-forest-800 text-white text-sm font-semibold overflow-hidden">
                                        @if($navUser->avatar_url)
                                            <img src="{{ $navUser->avatar_url }}" alt="" class="h-full w-full object-cover">
                                        @else
                                            {{ $navUser->initials }}
                                        @endif
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-gray-900 truncate">{{ $navUser->name }}</p>
                                        <p class="text-xs text-gray-500 truncate">{{ $navUser->email }}</p>
                                    </div>
                                </div>

                                <div class="py-1.5">
                                    @if(! empty($pendingLegalTitles))
                                        @include('legal._account_notice', ['class' => 'flex items-start gap-3 px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 transition-colors'])
                                        <div class="my-1.5 border-t border-gray-100"></div>
                                    @endif
                                    @if(subscriptions_enabled())
                                        @if($navIsPro)
                                            <p class="flex items-center gap-2 px-4 pt-2 pb-1 text-[11px] font-semibold uppercase tracking-wide text-accent-600">
                                                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.957a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.368 2.447a1 1 0 00-.364 1.118l1.287 3.957c.3.921-.755 1.688-1.54 1.118l-3.367-2.447a1 1 0 00-1.176 0l-3.367 2.447c-.784.57-1.838-.197-1.539-1.118l1.286-3.957a1 1 0 00-.363-1.118L2.07 9.384c-.783-.57-.38-1.81.588-1.81h4.163a1 1 0 00.95-.69l1.286-3.957z"/></svg>
                                                XploreSmithers Pro
                                            </p>
                                            <a href="{{ route('pro.portal') }}" class="flex items-center gap-3 px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 transition-colors">
                                                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10.343 3.94c.09-.542.56-.94 1.11-.94h1.093c.55 0 1.02.398 1.11.94l.149.894c.07.424.384.764.78.93.398.164.855.142 1.205-.108l.737-.527a1.125 1.125 0 011.45.12l.773.774c.39.389.44 1.002.12 1.45l-.527.737c-.25.35-.272.806-.107 1.204.165.397.505.71.93.78l.893.15c.543.09.94.56.94 1.109v1.094c0 .55-.397 1.02-.94 1.11l-.893.149c-.425.07-.765.383-.93.78-.165.398-.143.854.107 1.204l.527.738c.32.447.27 1.06-.12 1.45l-.774.773a1.125 1.125 0 01-1.449.12l-.738-.527c-.35-.25-.806-.272-1.203-.107-.397.165-.71.505-.781.929l-.149.894c-.09.542-.56.94-1.11.94h-1.094c-.55 0-1.019-.398-1.11-.94l-.148-.894c-.071-.424-.384-.764-.781-.93-.398-.164-.854-.142-1.204.108l-.738.527c-.447.32-1.06.27-1.45-.12l-.773-.774a1.125 1.125 0 01-.12-1.45l.527-.737c.25-.35.273-.806.108-1.204-.165-.397-.505-.71-.93-.78l-.894-.15c-.542-.09-.94-.56-.94-1.109v-1.094c0-.55.398-1.02.94-1.11l.894-.149c.424-.07.765-.383.93-.78.165-.398.143-.854-.108-1.204l-.526-.738a1.125 1.125 0 01.12-1.45l.773-.773a1.125 1.125 0 011.45-.12l.737.527c.35.25.807.272 1.204.107.397-.165.71-.505.78-.929l.15-.894z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                                Manage subscription
                                            </a>
                                        @else
                                            <button type="button" onclick="window.xsShowProModal()" class="w-full flex items-center gap-3 px-4 py-2.5 text-sm font-medium text-accent-600 hover:bg-accent-50 transition-colors">
                                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.957a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.368 2.447a1 1 0 00-.364 1.118l1.287 3.957c.3.921-.755 1.688-1.54 1.118l-3.367-2.447a1 1 0 00-1.176 0l-3.367 2.447c-.784.57-1.838-.197-1.539-1.118l1.286-3.957a1 1 0 00-.363-1.118L2.07 9.384c-.783-.57-.38-1.81.588-1.81h4.163a1 1 0 00.95-.69l1.286-3.957z"/></svg>
                                                Go Pro
                                            </button>
                                        @endif
                                        <div class="my-1.5 border-t border-gray-100"></div>
                                    @endif

                                    <a href="{{ route('settings.profile') }}" class="flex items-center gap-3 px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 transition-colors">
                                        <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10.343 3.94c.09-.542.56-.94 1.11-.94h1.093c.55 0 1.02.398 1.11.94l.149.894c.07.424.384.764.78.93.398.164.855.142 1.205-.108l.737-.527a1.125 1.125 0 011.45.12l.773.774c.39.389.44 1.002.12 1.45l-.527.737c-.25.35-.272.806-.107 1.204.165.397.505.71.93.78l.893.15c.543.09.94.56.94 1.109v1.094c0 .55-.397 1.02-.94 1.11l-.893.149c-.425.07-.765.383-.93.78-.165.398-.143.854.107 1.204l.527.738c.32.447.27 1.06-.12 1.45l-.774.773a1.125 1.125 0 01-1.449.12l-.738-.527c-.35-.25-.806-.272-1.203-.107-.397.165-.71.505-.781.929l-.149.894c-.09.542-.56.94-1.11.94h-1.094c-.55 0-1.019-.398-1.11-.94l-.148-.894c-.071-.424-.384-.764-.781-.93-.398-.164-.854-.142-1.204.108l-.738.527c-.447.32-1.06.27-1.45-.12l-.773-.774a1.125 1.125 0 01-.12-1.45l.527-.737c.25-.35.273-.806.108-1.204-.165-.397-.505-.71-.93-.78l-.894-.15c-.542-.09-.94-.56-.94-1.109v-1.094c0-.55.398-1.02.94-1.11l.894-.149c.424-.07.765-.383.93-.78.165-.398.143-.854-.108-1.204l-.526-.738a1.125 1.125 0 01.12-1.45l.773-.773a1.125 1.125 0 011.45-.12l.737.527c.35.25.807.272 1.204.107.397-.165.71-.505.78-.929l.15-.894z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        Settings
                                    </a>

                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="w-full flex items-center gap-3 px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 transition-colors">
                                            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/></svg>
                                            Log out
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endauth
                </div>

                <!-- Mobile Navigation -->
                <div class="lg:hidden" x-data="{ mobileOpen: false }"
                     x-effect="document.body.classList.toggle('overflow-hidden', mobileOpen)"
                     @keydown.escape.window="mobileOpen = false"
                     @resize.window="if (window.innerWidth >= 1024) mobileOpen = false">
                    <button type="button"
                            @click="mobileOpen = !mobileOpen"
                            :aria-expanded="mobileOpen"
                            aria-controls="mobile-nav-panel"
                            :aria-label="mobileOpen ? 'Close menu' : 'Open menu'"
                            aria-label="Open menu"
                            class="relative flex h-11 w-11 items-center justify-center rounded-xl text-forest-700 transition-colors hover:bg-forest-50 focus:outline-none focus:ring-2 focus:ring-forest-600/20">
                        @if(! empty($pendingLegalTitles))
                            <span class="absolute right-1.5 top-1.5 h-2.5 w-2.5 rounded-full bg-red-500 ring-2 ring-white"></span>
                        @endif
                        <svg x-show="! mobileOpen" class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                        <svg x-show="mobileOpen" x-cloak class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>

                    <template x-teleport="body">
                        <div class="lg:hidden">
                            <div x-show="mobileOpen" x-cloak
                                 x-transition.opacity.duration.200ms
                                 @click="mobileOpen = false"
                                 class="fixed inset-x-0 top-20 bottom-0 z-40 bg-forest-900/40 backdrop-blur-[2px]"></div>

                            <div id="mobile-nav-panel" x-show="mobileOpen" x-cloak
                                 x-transition:enter="transition ease-out duration-200"
                                 x-transition:enter-start="opacity-0 -translate-y-2"
                                 x-transition:enter-end="opacity-100 translate-y-0"
                                 x-transition:leave="transition ease-in duration-150"
                                 x-transition:leave-start="opacity-100 translate-y-0"
                                 x-transition:leave-end="opacity-0 -translate-y-2"
                                 class="fixed inset-x-0 top-20 z-40 max-h-[calc(100dvh-5rem)] overflow-y-auto overscroll-contain rounded-b-3xl border-t border-gray-100 bg-white shadow-2xl">
                                <div class="flex flex-col gap-6 px-4 pt-4 pb-6">
                                    @guest
                                        <div class="grid grid-cols-2 gap-3">
                                            <a href="{{ route('login') }}" class="flex items-center justify-center rounded-xl bg-forest-700 px-4 py-3 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-forest-800">Sign in</a>
                                            <a href="{{ route('register') }}" class="flex items-center justify-center rounded-xl px-4 py-3 text-sm font-semibold text-forest-700 ring-1 ring-forest-200 transition-colors hover:bg-forest-50">Create account</a>
                                        </div>
                                    @endguest

                                    @auth
                                        <a href="{{ route('settings.profile') }}" class="flex items-center gap-3 rounded-2xl bg-forest-50 p-3 transition-colors hover:bg-forest-100">
                                            <span class="relative flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-full bg-gradient-to-br from-forest-600 to-forest-800 text-sm font-semibold text-white">
                                                @if(auth()->user()->avatar_url)
                                                    <img src="{{ auth()->user()->avatar_url }}" alt="" class="h-full w-full object-cover">
                                                @else
                                                    {{ auth()->user()->initials }}
                                                @endif
                                            </span>
                                            <span class="min-w-0 flex-1">
                                                <span class="block truncate text-sm font-semibold text-gray-900">{{ auth()->user()->name }}</span>
                                                <span class="block truncate text-xs text-gray-500">{{ auth()->user()->email }}</span>
                                            </span>
                                            <i class="fas fa-chevron-right text-xs text-gray-400" aria-hidden="true"></i>
                                        </a>
                                    @endauth

                                    <div class="grid grid-cols-2 gap-3">
                                        <a href="{{ route('home') }}"
                                           @if(request()->routeIs('home')) aria-current="page" @endif
                                           class="flex items-center justify-center gap-2 rounded-xl px-4 py-3 text-sm font-semibold transition-colors {{ request()->routeIs('home') ? 'bg-accent-50 text-accent-700 ring-1 ring-accent-200' : 'bg-gray-50 text-forest-700 ring-1 ring-gray-100 hover:bg-gray-100' }}">
                                            <i class="fas fa-house" aria-hidden="true"></i>
                                            <span>Home</span>
                                        </a>
                                        <a href="{{ route('map') }}"
                                           class="flex items-center justify-center gap-2 rounded-xl bg-accent-500 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:brightness-95">
                                            <i class="fas fa-map-location-dot" aria-hidden="true"></i>
                                            <span>Interactive Map</span>
                                        </a>
                                    </div>

                                    @foreach([...$navGroups, $navLocalGroup] as $navGroup)
                                        <section class="flex flex-col gap-2">
                                            <h3 class="px-1 text-[11px] font-semibold uppercase tracking-wider text-gray-400">{{ $navGroup['label'] }}</h3>
                                            <div class="grid grid-cols-2 gap-2">
                                                @foreach($navGroup['items'] as $navItem)
                                                    <a href="{{ $navItem['url'] }}"
                                                       @if($navItem['active']) aria-current="page" @endif
                                                       class="relative flex min-h-[3.5rem] items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium leading-tight transition-colors {{ $navItem['active'] ? 'bg-accent-50 text-accent-700 ring-1 ring-accent-200' : 'bg-gray-50 text-forest-700 ring-1 ring-gray-100 hover:bg-gray-100' }}">
                                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white text-sm shadow-sm {{ $navItem['active'] ? 'text-accent-600' : 'text-forest-600' }}">
                                                            <i class="fas {{ $navItem['icon'] }}" aria-hidden="true"></i>
                                                        </span>
                                                        <span>{{ $navItem['label'] }}</span>
                                                        @if(! empty($navItem['badge']))
                                                            <span class="absolute -top-1.5 right-2 rounded-full bg-red-500 px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wide text-white shadow-sm">{{ $navItem['badge'] }}</span>
                                                        @endif
                                                    </a>
                                                @endforeach
                                            </div>
                                        </section>
                                    @endforeach

                                    @auth
                                        <section class="flex flex-col gap-1 border-t border-gray-100 pt-4">
                                            @if(! empty($pendingLegalTitles))
                                                @include('legal._account_notice', ['class' => 'flex items-start gap-3 rounded-xl px-3 py-2.5 text-sm text-gray-700 hover:bg-gray-50 transition-colors'])
                                            @endif
                                            @if(subscriptions_enabled())
                                                @if(auth()->user()->hasActiveProEntitlement())
                                                    <a href="{{ route('pro.portal') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-accent-700 transition-colors hover:bg-accent-50">
                                                        <i class="fas fa-star w-4 text-center" aria-hidden="true"></i>
                                                        Manage subscription
                                                    </a>
                                                @else
                                                    <button type="button" onclick="window.xsShowProModal()" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm font-medium text-accent-600 transition-colors hover:bg-accent-50">
                                                        <i class="fas fa-star w-4 text-center" aria-hidden="true"></i>
                                                        Go Pro
                                                    </button>
                                                @endif
                                            @endif
                                            <a href="{{ route('settings.profile') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50">
                                                <i class="fas fa-gear w-4 text-center text-gray-400" aria-hidden="true"></i>
                                                Settings
                                            </a>
                                            <form method="POST" action="{{ route('logout') }}">
                                                @csrf
                                                <button type="submit" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50">
                                                    <i class="fas fa-arrow-right-from-bracket w-4 text-center text-gray-400" aria-hidden="true"></i>
                                                    Log out
                                                </button>
                                            </form>
                                        </section>
                                    @endauth
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
        @stack('nav-town-bar')
    </nav>
    @endunless

    <!-- Main Content -->
    <main class="{{ request()->routeIs('login', 'register') ? '' : 'pt-20' }} {{ request()->routeIs('map') ? 'max-md:pt-0' : '' }}">
        <!-- Flash Messages with enhanced styling -->
        @if(session('success'))
            <div class="fixed top-24 right-6 z-40 max-w-sm">
                <div class="bg-emerald-50 border-l-4 border-emerald-500 p-4 rounded-r-lg shadow-lg">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <svg class="w-5 h-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-emerald-800">{{ session('success') }}</p>
                        </div>
                        <button onclick="this.parentElement.parentElement.remove()" class="ml-auto">
                            <svg class="w-4 h-4 text-emerald-500 hover:text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        @endif

        @if(session('error'))
            <div class="fixed top-24 right-6 z-40 max-w-sm">
                <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-r-lg shadow-lg">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-red-800">{{ session('error') }}</p>
                        </div>
                        <button onclick="this.parentElement.parentElement.remove()" class="ml-auto">
                            <svg class="w-4 h-4 text-red-500 hover:text-red-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        @endif

        @yield('content')
    </main>


    @unless(request()->routeIs('map') || request()->routeIs('trail-networks.show') || request()->routeIs('admin.login') || request()->routeIs('login', 'register') || \App\Support\AppClient::townMode())
    <!-- Enhanced Footer inspired by XploreSmithers -->
    <footer class="bg-gray-900 text-white relative overflow-hidden" style="background: linear-gradient(135deg, #2C5F5D 0%, #1a2e2e 100%);">
        <!-- Subtle background pattern -->
        <div class="absolute inset-0 opacity-5">
            <svg class="w-full h-full" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
                <defs>
                    <pattern id="mountain-pattern" x="0" y="0" width="20" height="20" patternUnits="userSpaceOnUse">
                        <path d="M10 2L18 16H2L10 2Z" fill="currentColor" opacity="0.1"/>
                    </pattern>
                </defs>
                <rect width="100%" height="100%" fill="url(#mountain-pattern)"/>
            </svg>
        </div>

        <div class="relative max-w-7xl mx-auto py-16 px-4 lg:px-8">
            <div class="grid md:grid-cols-12 gap-8 text-center md:text-left">
                <!-- Brand Section - Enhanced -->
                <div class="md:col-span-6">
                    <div class="flex flex-col md:flex-row items-center md:space-x-3 space-y-3 md:space-y-0 mb-6">
                        <img src="{{ asset(setting('footer_logo_path')) }}"
                        alt="{{ setting('footer_brand_name') }} Logo"
                        class="w-12 h-12 object-contain">
                        <div class="text-center md:text-left">
                            <span class="text-2xl font-bold block">{{ setting('footer_brand_name') }}</span>
                            <p class="text-accent-400 text-sm font-medium">{{ setting('footer_tagline') }}</p>
                        </div>
                    </div>

                    <!-- Mission statement inspired by XploreSmithers -->
                    <p class="text-gray-300 leading-relaxed mb-6">
                        {{ setting('footer_mission_text') }}
                    </p>
                    
                    <div class="bg-emerald-900/30 rounded-xl p-4 border border-emerald-800/40">
                        <p class="text-accent-400 font-semibold text-sm mb-2">Our Mission</p>
                        <p class="text-gray-300 text-sm">
                            <strong>Explore with purpose. Travel with respect.</strong><br>
                            Supporting local communities and natural conservation.
                        </p>
                    </div>
                </div>
                
                <!-- Explore Links -->
                <div class="md:col-span-3">
                    <h4 class="font-bold text-lg mb-6 text-accent-400">Explore</h4>
                    <ul class="space-y-3 flex flex-col items-center md:items-start">
                        <li><a href="{{ route('trails.index') }}" class="text-gray-300 hover:text-accent-400 transition-colors duration-300 flex items-center space-x-2">
                            <span>🥾</span><span>Hiking Trails</span>
                        </a></li>
                        <li><a href="{{ route('fishing-lakes.index') }}" class="text-gray-300 hover:text-accent-400 transition-colors duration-300 flex items-center space-x-2">
                            <span>🐟</span><span>Fishing Lakes</span>
                        </a></li>
                        <li><a href="{{ route('map') }}" class="text-gray-300 hover:text-accent-400 transition-colors duration-300 flex items-center space-x-2">
                            <span>🗺️</span><span>Interactive Map</span>
                        </a></li>
                        <li><a href="{{ route('trails.index', ['difficulty' => 1]) }}" class="text-gray-300 hover:text-accent-400 transition-colors duration-300 flex items-center space-x-2">
                            <span>🌱</span><span>Easy Trails</span>
                        </a></li>
                        @if($footerShopUrl = setting('shop_url'))
                            <li><a href="{{ $footerShopUrl }}" target="_blank" rel="noopener noreferrer" class="text-gray-300 hover:text-accent-400 transition-colors duration-300 flex items-center space-x-2">
                                <span>🛍️</span><span>Shop</span>
                            </a></li>
                        @endif
                    </ul>
                </div>
                
                <!-- Community & Ethics -->
                {{-- <div class="md:col-span-3">
                    <h4 class="font-bold text-lg mb-6 text-emerald-400">Community</h4>
                    <ul class="space-y-3">
                        <li><a href="#" class="text-gray-300 hover:text-emerald-400 transition-colors duration-300 flex items-center space-x-2">
                            <span>🏛️</span><span>Local Culture</span>
                        </a></li>
                        <li><a href="#" class="text-gray-300 hover:text-emerald-400 transition-colors duration-300 flex items-center space-x-2">
                            <span>🌿</span><span>Conservation</span>
                        </a></li>
                        <li><a href="#" class="text-gray-300 hover:text-emerald-400 transition-colors duration-300 flex items-center space-x-2">
                            <span>⚠️</span><span>Trail Safety</span>
                        </a></li>
                        <li><a href="#" class="text-gray-300 hover:text-emerald-400 transition-colors duration-300 flex items-center space-x-2">
                            <span>♻️</span><span>Leave No Trace</span>
                        </a></li>
                    </ul>
                </div> --}}
                
                <!-- Connect With Us - Fixed -->
                <div class="md:col-span-3">
                    <h4 class="font-bold text-lg mb-6 text-accent-400">Connect With Us</h4>
                    <div class="space-y-6 flex flex-col items-center md:items-start">
                        <!-- Newsletter signup - Fixed styling -->
                        <div class="bg-forest-800/60 rounded-xl p-5 border border-forest-700/70">
                            <h5 class="font-semibold text-white text-base mb-4">Trail Updates</h5>
                            <form class="space-y-3">
                                <input type="email" placeholder="Your email" 
                                    class="w-full px-4 py-3 bg-forest-700/60 border border-forest-600/70 rounded-lg text-sm text-white placeholder-gray-300 focus:outline-none focus:border-emerald-400 focus:ring-1 focus:ring-emerald-400 transition-colors">
                                <button type="submit" class="w-full bg-forest-600 hover:bg-accent-500 text-white px-4 py-3 rounded-lg text-sm font-semibold transition-colors duration-300">
                                    Subscribe
                                </button>
                            </form>
                        </div>
                        
                        {{-- Keep the single-line directive form: a block-form raw PHP region here would swallow the markup back to the head. --}}
                        @php($footerPlatform = visitor_mobile_platform())
                        @php($showFooterAppStore = config('services.ios_app.app_store_url') && $footerPlatform !== 'android')
                        @php($showFooterPlayStore = config('services.android_app.play_store_url') && $footerPlatform !== 'ios')
                        @if(($showFooterAppStore || $showFooterPlayStore) && ! visitor_in_native_app())
                        <!-- Get the app -->
                        <div class="mb-6 hidden lg:block">
                            <p class="text-gray-300 text-sm mb-3 font-medium">Get the app</p>
                            <div class="flex flex-col gap-3 items-start">
                                @if($showFooterAppStore)
                                <a href="{{ config('services.ios_app.app_store_url') }}"
                                   target="_blank"
                                   rel="noopener"
                                   aria-label="Download the app on the App Store"
                                   class="inline-flex items-center gap-3 bg-black hover:bg-gray-900 border border-gray-700 rounded-lg px-4 py-2 transition-colors duration-300">
                                    <svg class="w-7 h-7" viewBox="0 0 24 24" fill="#fff" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                        <path d="M17.564 12.75c-.024-2.51 2.05-3.717 2.143-3.775-1.166-1.706-2.98-1.94-3.624-1.966-1.544-.156-3.013.91-3.797.91-.782 0-1.99-.887-3.272-.863-1.684.025-3.235.978-4.1 2.484-1.747 3.03-.447 7.52 1.254 9.98.83 1.204 1.82 2.558 3.122 2.51 1.253-.05 1.726-.81 3.24-.81 1.514 0 1.94.81 3.266.785 1.348-.024 2.203-1.228 3.03-2.437.955-1.398 1.348-2.75 1.372-2.82-.03-.013-2.633-1.01-2.66-4.01zM15.09 5.39c.69-.836 1.157-2 1.03-3.157-.995.04-2.2.662-2.914 1.497-.64.74-1.2 1.923-1.05 3.057 1.11.086 2.243-.564 2.934-1.397z"/>
                                    </svg>
                                    <div class="flex flex-col leading-tight">
                                        <span class="text-[10px] text-gray-300 uppercase tracking-wider">Download on the</span>
                                        <span class="text-white text-base font-semibold">App Store</span>
                                    </div>
                                </a>
                                @endif

                                @if($showFooterPlayStore)
                                <a href="{{ config('services.android_app.play_store_url') }}"
                                   target="_blank"
                                   rel="noopener"
                                   aria-label="Get the app on Google Play"
                                   class="inline-flex items-center gap-3 bg-black hover:bg-gray-900 border border-gray-700 rounded-lg px-4 py-2 transition-colors duration-300">
                                    <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                        <path d="M3.609 1.814L13.792 12 3.61 22.186a.996.996 0 0 1-.61-.92V2.734a1 1 0 0 1 .609-.92z" fill="#34A853"/>
                                        <path d="M16.81 15.013L6.05 21.21l8.13-8.131 2.63 1.934z" fill="#EA4335"/>
                                        <path d="M20.16 10.81a1 1 0 0 1 0 1.74l-3.35 1.93-2.63-2.48 2.63-2.48 3.35 1.29z" fill="#FBBC04"/>
                                        <path d="M14.18 12l-8.13-8.13L16.81 8.97l-2.63 3.03z" fill="#4285F4"/>
                                    </svg>
                                    <div class="flex flex-col leading-tight">
                                        <span class="text-[10px] text-gray-300 uppercase tracking-wider">Get it on</span>
                                        <span class="text-white text-base font-semibold">Google Play</span>
                                    </div>
                                </a>
                                @endif
                            </div>
                        </div>
                        @endif

                        <!-- Social links -->
                        {{-- Keep the single-line directive form: a block-form raw PHP region here would swallow the markup back to the head. --}}
                        @php($socialLinks = collect(setting('social_links'))->filter(fn ($link): bool => is_array($link) && ! empty($link['url'])))
                        @if($socialLinks->isNotEmpty())
                        <div>
                            <p class="text-gray-300 text-sm mb-4 font-medium">Follow our adventures</p>
                            <div class="flex flex-wrap gap-3 justify-center md:justify-start">
                                @foreach($socialLinks as $link)
                                <a href="{{ $link['url'] }}" target="_blank" rel="noopener noreferrer"
                                    title="{{ $link['label'] ?? '' }}" aria-label="{{ $link['label'] ?? '' }}"
                                    class="w-10 h-10 bg-green-700/60 hover:bg-accent-500 rounded-lg flex items-center justify-center transition-colors duration-300 group">
                                    <x-social-icon :icon="$link['icon'] ?? 'link'" class="w-5 h-5 text-gray-300 group-hover:text-white" />
                                </a>
                                @endforeach
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
            
            <!-- Bottom footer with enhanced styling -->
            <div class="mt-12 pt-8 border-t border-green-800/60">
                <div class="flex flex-col md:flex-row justify-between items-center space-y-4 md:space-y-0 text-center md:text-left">
                    <div class="flex flex-col md:flex-row md:items-center gap-3 md:gap-6">
                        <p class="text-gray-400 text-sm">
                            &copy; {{ date('Y') }} {{ setting('copyright_text') }}
                            <span class="text-emerald-400 font-medium">Discover responsibly.</span>
                        </p>
                        <div class="hidden md:flex items-center space-x-4 text-xs text-gray-500">
                            <a href="{{ route('privacy-policy') }}" class="hover:text-emerald-400 transition-colors">Privacy Policy</a>
                            <span>•</span>
                            <a href="{{ route('terms') }}" class="hover:text-emerald-400 transition-colors">Terms of Service</a>
                            <span>•</span>
                            <a href="#" class="hover:text-emerald-400 transition-colors">Accessibility</a>
                        </div>

                        {{-- Outside the hidden md:flex row above: phone visitors are the
                             ones most likely to review, so this must stay visible. --}}
                        @if(setting('review_prompt_enabled') && review_url())
                        <button type="button"
                                onclick="if (typeof window.xsShowReviewPrompt === 'function') { window.xsShowReviewPrompt('manual'); }"
                                class="inline-flex items-center justify-center gap-1.5 text-xs text-gray-400 hover:text-emerald-400 transition-colors">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M12 2.5l2.9 5.88 6.49.94-4.7 4.58 1.11 6.46L12 17.3l-5.8 3.06 1.11-6.46-4.7-4.58 6.49-.94L12 2.5z"/>
                            </svg>
                            Leave a review
                        </button>
                        @endif
                    </div>
                    
                    <div class="flex items-center space-x-2 text-sm text-gray-400">
                        <svg class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                        </svg>
                        <span>Made with care for nature</span>
                    </div>
                </div>
            </div>
        </div>
    </footer>
    @endunless

    {{-- XploreSmithers Pro upgrade modal (web gating) --}}
    @include('subscription._upgrade-modal')

    {{-- Platform-aware "leave a review" prompt (App Store / Google Play / Google Reviews) --}}
    @include('partials.review-prompt-modal')


    @stack('scripts')
</body>
</html>