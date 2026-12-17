{{--
A branded town's own header: its logo and name, its page's sections and the
map. Used on the town's page and, while that town is picked, on the map.
Takes $town and $navItems; optional $linkBase (prefix for the section links,
empty on the town's page), $homeUrl, $alpine (the header's x-data), $menuId,
$onMap (full width, menu on the right, no "Open the map" button).
Ends with a link back to the main site, left out inside the apps (they have their own home).
--}}
@php
$linkBase ??= '';
$homeUrl ??= '#top';
$alpine ??= '{ open: false, active: null }';
$menuId ??= 'town-menu';
$onMap ??= false;
$logoUrl = $town->logoUrl();
$logoOnDarkUrl = $town->logoOnDarkUrl();
$mapUrl = route('map', ['town' => $town->slug]);
$mainSiteUrl = \App\Support\AppClient::isApp() ? null : route('home');
$mainSiteName = setting('site_name');
$mainSiteLogoUrl = setting('header_logo_path') ? asset(setting('header_logo_path')) : null;
@endphp
<header x-data="{{ $alpine }}" @keydown.escape.window="open = false"
        class="sticky top-0 z-50 border-b border-stone-900/5 bg-white/90 backdrop-blur-md">
    <div @class(['flex h-16 items-center justify-between gap-4 px-5 sm:h-20', 'mx-auto max-w-6xl' => ! $onMap])>
        {{-- A town whose theme darkens the header shows its logo for dark backgrounds instead (has-logo-on-dark) --}}
        <a href="{{ $homeUrl }}" class="@if($logoOnDarkUrl) has-logo-on-dark @endif flex min-w-0 items-center gap-3 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-primary)]">
            @if($logoUrl)
                <span class="xplore-logo flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-white p-0.5 shadow-sm sm:h-11 sm:w-11">
                    <img src="{{ $logoUrl }}" alt="" width="44" height="44" loading="lazy" class="h-full w-full object-contain">
                </span>
            @endif
            @if($logoOnDarkUrl)
                <img src="{{ $logoOnDarkUrl }}" alt="" width="44" height="44" loading="lazy" class="xplore-logo-on-dark hidden h-10 w-10 shrink-0 object-contain sm:h-11 sm:w-11">
            @endif
            <span class="truncate font-body text-lg font-bold tracking-tight text-stone-900 sm:text-xl">
                <span class="text-[var(--brand-primary)]">Xplore</span> {{ $town->name }}
            </span>
        </a>

        <nav aria-label="Xplore {{ $town->name }}" class="hidden lg:block">
            <ul class="flex items-center gap-1">
                @foreach($navItems as $item)
                    <li>
                        <a href="{{ $linkBase }}#{{ $item->anchor }}"
                           :class="active === @js($item->anchor) ? 'bg-[var(--brand-primary)] text-white' : 'text-stone-600 hover:bg-stone-100 hover:text-stone-900'"
                           :aria-current="active === @js($item->anchor) ? 'true' : null"
                           class="whitespace-nowrap rounded-full px-3.5 py-2 text-sm font-medium transition-colors duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-primary)]">
                            {{ $item->title }}
                        </a>
                    </li>
                @endforeach
                @if($mainSiteUrl)
                    <li aria-hidden="true" class="xplore-nav-divider mx-2 h-6 w-px"></li>
                    <li>
                        <a href="{{ $mainSiteUrl }}" data-main-site-link title="Back to {{ $mainSiteName }}"
                           class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-3.5 py-2 text-sm font-medium text-stone-600 transition-colors duration-200 hover:bg-stone-100 hover:text-stone-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-primary)]">
                            <i class="fas fa-arrow-left text-xs" aria-hidden="true"></i>
                            <span class="xplore-main-site-label">{{ $mainSiteName }}</span>
                        </a>
                    </li>
                @endif
            </ul>
        </nav>

        <div @class(['flex items-center gap-2', 'lg:hidden' => $onMap])>
            @unless($onMap)
            <a href="{{ $mapUrl }}"
               class="hidden items-center gap-2 whitespace-nowrap rounded-full bg-[var(--brand-primary)] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition duration-200 hover:-translate-y-px hover:brightness-110 active:translate-y-0 active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-primary)] focus-visible:ring-offset-2 sm:inline-flex">
                <i class="fas fa-map-location-dot" aria-hidden="true"></i>
                Open the map
            </a>
            @endunless
            <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-expanded="false"
                    aria-controls="{{ $menuId }}" aria-label="Menu"
                    class="inline-flex h-11 w-11 items-center justify-center rounded-full text-stone-700 transition hover:bg-stone-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-primary)] lg:hidden">
                <i class="fas fa-bars text-lg" x-show="!open" aria-hidden="true"></i>
                <i class="fas fa-xmark text-lg" x-show="open" x-cloak aria-hidden="true"></i>
            </button>
        </div>
    </div>

    <div id="{{ $menuId }}" x-show="open" x-cloak x-transition.opacity @click.outside="open = false"
         class="town-menu border-t border-stone-900/5 bg-white lg:hidden">
        <ul @class(['flex flex-col px-5 py-3', 'mx-auto max-w-6xl' => ! $onMap])>
            @foreach($navItems as $item)
                <li>
                    <a href="{{ $linkBase }}#{{ $item->anchor }}" @click="open = false"
                       class="flex items-center gap-3 rounded-xl px-3 py-3 font-medium text-stone-800 transition hover:bg-stone-50">
                        @if($item->icon)<i class="{{ $item->icon }} w-5 text-[var(--brand-primary)]" aria-hidden="true"></i>@endif
                        {{ $item->title }}
                    </a>
                </li>
            @endforeach
            @if($mainSiteUrl)
                <li class="mt-2 border-t border-stone-900/5 pt-2">
                    <a href="{{ $mainSiteUrl }}" data-main-site-link
                       class="flex items-center gap-3 rounded-xl px-3 py-3 font-medium text-stone-800 transition hover:bg-stone-50">
                        @if($mainSiteLogoUrl)
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-white p-0.5">
                                <img src="{{ $mainSiteLogoUrl }}" alt="" width="32" height="32" loading="lazy" class="h-full w-full object-contain">
                            </span>
                        @else
                            <i class="fas fa-arrow-left w-5 text-[var(--brand-primary)]" aria-hidden="true"></i>
                        @endif
                        Back to {{ $mainSiteName }}
                    </a>
                </li>
            @endif
            @unless($onMap)
            <li class="pt-2">
                <a href="{{ $mapUrl }}"
                   class="flex items-center justify-center gap-2 rounded-xl bg-[var(--brand-primary)] px-4 py-3 font-semibold text-white active:scale-[0.98]">
                    <i class="fas fa-map-location-dot" aria-hidden="true"></i>
                    Open the map
                </a>
            </li>
            @endunless
        </ul>
    </div>
</header>
@once
    @push('styles')
        <style>
            /* A thin line between the town's own menu and the link back to the main site. */
            .xplore-nav-divider { background-color: rgb(28 25 23 / 0.12); }
            .xplore-houston > header .xplore-nav-divider { background-color: rgb(255 255 255 / 0.2); }

            /* Below 1280px the link back to the main site is just its arrow; the name stays for screen readers. */
            @media (max-width: 1279.98px) {
                .xplore-main-site-label { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border-width: 0; }
            }
        </style>
    @endpush
@endonce
