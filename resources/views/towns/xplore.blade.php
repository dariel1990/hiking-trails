@extends('layouts.town')

@php
    $brandName = "Xplore {$town->name}";
    $pageTitle = $town->seo_title ? "{$brandName} — {$town->seo_title}" : "{$brandName} — Hike, Bike, Fish & Stay in {$town->name}, BC";
    $pageDescription = $town->meta_description ?: Str::limit(
        $town->welcome_line ?: "Trails, fishing lakes, shops and places to stay in {$town->name}, British Columbia.",
        155
    );
    $heroUrl = $town->heroImageUrl() ?: $town->staticMapUrl(1280, 720, null, false);
    $logoUrl = $town->logoUrl();
    $canonical = $town->landingUrl();
    $mapUrl = route('map', ['town' => $town->slug]);
    $mapBackdrop = $town->staticMapUrl(1280, 640, null, false);
    $inApp = \App\Support\AppClient::isApp();
    $appStoreUrl = config('services.ios_app.app_store_url');
    $playStoreUrl = config('services.android_app.play_store_url');
    $showStores = ! $inApp && ($appStoreUrl || $playStoreUrl);
    $welcome = $town->welcome_line ?: $town->tagline;
    /**
     * Up to three real photos from the sections (never the bundled drawings) for the
     * collage beside the map invitation.
     */
    $collage = $sections->flatMap(fn ($section) => $section->imageUrls())
        ->reject(fn ($url) => str_ends_with($url, '.svg'))
        ->unique()->reverse()->take(3)->values()->all();
    /** Everything the header, phone menu and footer link to, in page order. */
    $navItems = $sections->toBase()->map(fn ($section) => (object) ['anchor' => $section->anchor, 'title' => $section->title, 'icon' => $section->icon]);
    if ($tours->isNotEmpty()) {
        $navItems->push((object) ['anchor' => 'tours', 'title' => 'Tours', 'icon' => 'fas fa-route']);
    }
    if ($facilities->isNotEmpty()) {
        $navItems->push((object) ['anchor' => 'facilities', 'title' => 'Facilities', 'icon' => 'fas fa-circle-info']);
    }
@endphp

@section('title', $pageTitle)
@section('meta_description', $pageDescription)
@section('canonical', $canonical)
@if($logoUrl)
    @section('favicon', $logoUrl)
@endif

@push('meta')
    @include('partials.seo-meta', [
        'title' => $pageTitle,
        'description' => $pageDescription,
        'image' => $town->heroImageUrl() ?? $town->staticMapUrl(1200, 630, null, false),
        'url' => $canonical,
    ])
    @if($town->heroImageUrl())
        <link rel="preload" as="image" href="{{ $town->heroImageUrl() }}" fetchpriority="high">
    @endif
@endpush

@push('styles')
<style>
    /* The overlapping second photos poke past the edge on tablets; clip stops that scrolling the page sideways. */
    .xplore-town { overflow-x: clip; }
    .xplore-town { {{ $town->brandingCssVariables() }} font-family: 'Outfit', ui-sans-serif, system-ui, sans-serif; }
    .xplore-town :is(h1, h2, h3) { font-family: 'Playfair Display', Georgia, serif; }
    .xplore-town .font-body { font-family: 'Outfit', ui-sans-serif, system-ui, sans-serif; }
    .xplore-town section[id] { scroll-margin-top: 5rem; }
    .xplore-prose a { color: var(--brand-primary); text-decoration: underline; text-underline-offset: 3px; }
    .xplore-prose p + p, .xplore-prose ul, .xplore-prose ol { margin-top: 0.85rem; }
    .xplore-prose ul { list-style: disc; padding-left: 1.25rem; }
    .xplore-prose ol { list-style: decimal; padding-left: 1.25rem; }
    .xplore-prose strong { color: #1c1917; font-weight: 600; }

    /* The carousel has arrows and dots instead of a scrollbar; without JavaScript the scrollbar stays. */
    .js .xplore-carousel { scrollbar-width: none; }
    .js .xplore-carousel::-webkit-scrollbar { display: none; }

    /* Gentle reveal on scroll. Only with JavaScript, and never under reduced motion. */
    .js .reveal { opacity: 0; transform: translateY(24px); transition: opacity .8s cubic-bezier(.2,.7,.2,1), transform .8s cubic-bezier(.2,.7,.2,1); transition-delay: var(--reveal-delay, 0ms); }
    .js .reveal.is-visible { opacity: 1; transform: none; }
    @media (prefers-reduced-motion: reduce) {
        .js .reveal { opacity: 1; transform: none; transition: none; }
        .xplore-town * { scroll-behavior: auto !important; }
    }
</style>
@endpush

{{-- A town with its own look has a theme file named after its landing path --}}
@includeIf("towns.themes.{$town->landing_path}")

@section('content')
<div class="xplore-town bg-white text-stone-800">
    <a href="#top" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:font-semibold focus:shadow-lg">Skip to content</a>

    {{-- The town's own header: its logo and name, the page's sections (the one in view marked) and the map --}}
    <header x-data="xploreNav(@js($navItems->pluck('anchor')->values()))" @keydown.escape.window="open = false"
            class="sticky top-0 z-50 border-b border-stone-900/5 bg-white/90 backdrop-blur-md">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-5 sm:h-20">
            <a href="#top" class="flex min-w-0 items-center gap-3 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-primary)]">
                @if($logoUrl)
                    <img src="{{ $logoUrl }}" alt="" width="44" height="44" class="h-10 w-10 shrink-0 rounded-xl object-contain sm:h-11 sm:w-11">
                @endif
                <span class="truncate font-body text-lg font-bold tracking-tight text-stone-900 sm:text-xl">
                    <span class="text-[var(--brand-primary)]">Xplore</span> {{ $town->name }}
                </span>
            </a>

            <nav aria-label="{{ $brandName }}" class="hidden lg:block">
                <ul class="flex items-center gap-1">
                    @foreach($navItems as $item)
                        <li>
                            <a href="#{{ $item->anchor }}"
                               :class="active === @js($item->anchor) ? 'bg-[var(--brand-primary)] text-white' : 'text-stone-600 hover:bg-stone-100 hover:text-stone-900'"
                               :aria-current="active === @js($item->anchor) ? 'true' : null"
                               class="rounded-full px-3.5 py-2 text-sm font-medium transition-colors duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-primary)]">
                                {{ $item->title }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <div class="flex items-center gap-2">
                <a href="{{ $mapUrl }}"
                   class="hidden items-center gap-2 rounded-full bg-[var(--brand-primary)] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition duration-200 hover:-translate-y-px hover:brightness-110 active:translate-y-0 active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-primary)] focus-visible:ring-offset-2 sm:inline-flex">
                    <i class="fas fa-map-location-dot" aria-hidden="true"></i>
                    Open the map
                </a>
                <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-expanded="false"
                        aria-controls="town-menu" aria-label="Menu"
                        class="inline-flex h-11 w-11 items-center justify-center rounded-full text-stone-700 transition hover:bg-stone-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-primary)] lg:hidden">
                    <i class="fas fa-bars text-lg" x-show="!open" aria-hidden="true"></i>
                    <i class="fas fa-xmark text-lg" x-show="open" x-cloak aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <div id="town-menu" x-show="open" x-cloak x-transition.opacity @click.outside="open = false"
             class="border-t border-stone-900/5 bg-white lg:hidden">
            <ul class="mx-auto flex max-w-6xl flex-col px-5 py-3">
                @foreach($navItems as $item)
                    <li>
                        <a href="#{{ $item->anchor }}" @click="open = false"
                           class="flex items-center gap-3 rounded-xl px-3 py-3 font-medium text-stone-800 transition hover:bg-stone-50">
                            @if($item->icon)<i class="{{ $item->icon }} w-5 text-[var(--brand-primary)]" aria-hidden="true"></i>@endif
                            {{ $item->title }}
                        </a>
                    </li>
                @endforeach
                <li class="pt-2">
                    <a href="{{ $mapUrl }}"
                       class="flex items-center justify-center gap-2 rounded-xl bg-[var(--brand-primary)] px-4 py-3 font-semibold text-white active:scale-[0.98]">
                        <i class="fas fa-map-location-dot" aria-hidden="true"></i>
                        Open the map
                    </a>
                </li>
            </ul>
        </div>
    </header>

    <main id="top">
        {{-- Hero: the landscape first, the town's name and welcome on its calm lower edge --}}
        <section class="relative isolate flex min-h-[calc(92svh-5rem)] items-end overflow-hidden bg-[var(--brand-secondary)] text-white">
            @if($heroUrl)
                <img src="{{ $heroUrl }}"
                     alt="Landscape around {{ $town->name }}, British Columbia"
                     width="1600" height="900"
                     fetchpriority="high"
                     class="absolute inset-0 -z-10 h-full w-full object-cover">
            @endif
            <div class="absolute inset-0 -z-10 bg-gradient-to-t from-[var(--brand-secondary)] via-black/25 to-black/10"></div>

            <div class="mx-auto w-full max-w-6xl px-5 pb-28 pt-24 sm:pb-36">
                <div class="max-w-3xl">
                    <p class="reveal mb-5 inline-flex items-center gap-2 rounded-full bg-white/15 px-4 py-1.5 text-sm font-medium text-white/95 ring-1 ring-white/25 backdrop-blur">
                        <i class="fas fa-location-dot text-[var(--brand-accent)]" aria-hidden="true"></i>
                        {{ $town->name }}, {{ $town->province }}
                    </p>
                    <h1 class="reveal text-5xl font-semibold leading-[0.95] tracking-tight text-white text-balance sm:text-7xl lg:text-8xl" style="--reveal-delay: 80ms">
                        <span class="text-[var(--brand-accent)]">Xplore</span> {{ $town->name }}
                    </h1>
                    @if($welcome)
                        <p class="reveal mt-6 max-w-xl text-lg leading-relaxed text-white/90 text-pretty sm:text-xl" style="--reveal-delay: 160ms">{{ $welcome }}</p>
                    @endif
                    <div class="reveal mt-8 flex flex-wrap items-center gap-3" style="--reveal-delay: 240ms">
                        @if($sections->isNotEmpty())
                            <a href="#{{ $sections->first()->anchor }}"
                               class="inline-flex items-center gap-2 rounded-full bg-[var(--brand-accent)] px-6 py-3.5 font-semibold text-stone-900 shadow-lg shadow-black/20 transition duration-200 hover:-translate-y-0.5 hover:brightness-105 active:translate-y-0 active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                                Start exploring <i class="fas fa-arrow-down text-sm" aria-hidden="true"></i>
                            </a>
                        @endif
                        <a href="{{ $mapUrl }}"
                           class="inline-flex items-center gap-2 rounded-full px-5 py-3.5 font-semibold text-white ring-1 ring-white/40 transition duration-200 hover:bg-white/10 active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                            <i class="fas fa-map" aria-hidden="true"></i> See the trail map
                        </a>
                    </div>
                </div>
            </div>

            @if($town->hero_credit && $town->heroImageUrl())
                <p class="absolute right-3 top-3 text-[11px] text-white/70">{{ $town->hero_credit }}</p>
            @endif
        </section>

        {{-- At a glance: real counts from the map, overlapping the hero --}}
        <div class="relative z-10 mx-auto -mt-16 max-w-6xl px-5 sm:-mt-20">
            <div class="reveal grid grid-cols-2 gap-px overflow-hidden rounded-3xl bg-stone-200 shadow-xl shadow-stone-900/10 ring-1 ring-stone-900/5 lg:grid-cols-4">
                <div class="bg-white p-5 sm:p-7">
                    <p class="text-3xl font-semibold tabular-nums text-stone-900 sm:text-4xl">{{ number_format($trailCount) }}</p>
                    <p class="mt-1 text-sm text-stone-500">{{ Str::plural('trail', $trailCount) }} to walk, run and ride</p>
                </div>
                <div class="bg-white p-5 sm:p-7">
                    <p class="text-3xl font-semibold tabular-nums text-stone-900 sm:text-4xl">{{ number_format($lakeCount) }}</p>
                    <p class="mt-1 text-sm text-stone-500">{{ Str::plural('fishing lake', $lakeCount) }} nearby</p>
                </div>
                <div class="bg-white p-5 sm:p-7">
                    <p class="text-3xl font-semibold tabular-nums text-stone-900 sm:text-4xl">{{ $town->radius_km }}<span class="ml-1 text-lg font-medium text-stone-500">km</span></p>
                    <p class="mt-1 text-sm text-stone-500">of backcountry around town</p>
                </div>
                <a href="{{ $mapUrl }}"
                   class="group flex flex-col justify-between bg-[var(--brand-primary)] p-5 text-white transition duration-200 hover:brightness-110 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-white sm:p-7">
                    <i class="fas fa-map-location-dot text-2xl opacity-90" aria-hidden="true"></i>
                    <span class="mt-3 flex items-center justify-between gap-2 font-semibold">
                        Plan it on the map
                        <i class="fas fa-arrow-right transition-transform duration-200 group-hover:translate-x-1" aria-hidden="true"></i>
                    </span>
                </a>
            </div>
        </div>

        {{-- Sections: image-led, alternating sides, each followed by a row of the real places --}}
        @foreach($sections as $section)
            @php
                $images = $section->imageUrls();
                $items = $section->getRelation('items');
                $flip = $loop->even;
            @endphp
            <section id="{{ $section->anchor }}" class="{{ $flip ? 'bg-stone-50' : 'bg-white' }} pt-20 pb-24 sm:pt-28 sm:pb-32">
                <div class="mx-auto max-w-6xl px-5">
                    <div class="grid items-center gap-10 lg:grid-cols-12 lg:gap-14">
                        @if($images !== [])
                            <div class="reveal relative lg:col-span-7 {{ $flip ? 'lg:order-2' : '' }}">
                                <div class="overflow-hidden rounded-3xl shadow-xl shadow-stone-900/10">
                                    <img src="{{ $images[0] }}"
                                         alt="{{ $section->title }} in {{ $town->name }}"
                                         width="1200" height="900"
                                         loading="lazy" decoding="async"
                                         class="aspect-[4/3] w-full object-cover transition duration-700 hover:scale-[1.03]">
                                </div>
                                @if($section->image_credit)
                                    <p class="absolute left-3 top-3 rounded bg-black/45 px-2 py-0.5 text-[11px] text-white/90">{{ $section->image_credit }}</p>
                                @endif
                                @if(isset($images[1]))
                                    <div class="absolute -bottom-8 hidden w-2/5 overflow-hidden rounded-2xl shadow-2xl ring-8 {{ $flip ? 'ring-stone-50 -left-6' : 'ring-white -right-6' }} sm:block">
                                        <img src="{{ $images[1] }}"
                                             alt="{{ $section->title }} near {{ $town->name }}"
                                             width="600" height="450"
                                             loading="lazy" decoding="async"
                                             class="aspect-[4/3] w-full object-cover">
                                    </div>
                                @endif
                            </div>
                        @endif

                        <div class="reveal {{ $images !== [] ? 'lg:col-span-5' : 'lg:col-span-8' }} {{ $flip ? 'lg:order-1' : '' }}" style="--reveal-delay: 100ms">
                            <p class="mb-4 flex items-center gap-3 text-sm font-semibold tabular-nums text-[var(--brand-primary)]">
                                <span>{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <span class="h-px w-10 bg-[var(--brand-primary)] opacity-40" aria-hidden="true"></span>
                                @if($section->icon)<i class="{{ $section->icon }}" aria-hidden="true"></i>@endif
                            </p>
                            <h2 class="text-4xl font-semibold leading-tight tracking-tight text-stone-900 text-balance sm:text-5xl">{{ $section->title }}</h2>

                            @if($section->bodyHtml())
                                <div class="xplore-prose mt-5 max-w-prose text-[1.05rem] leading-relaxed text-stone-600 text-pretty sm:text-lg">{{ $section->bodyHtml() }}</div>
                            @endif

                            <div class="mt-8 flex flex-col gap-4 sm:flex-row sm:flex-wrap sm:items-center">
                                <a href="{{ $section->appLinkUrl() }}"
                                   class="inline-flex items-center justify-center gap-2 rounded-full bg-[var(--brand-primary)] px-6 py-3.5 font-semibold text-white shadow-md shadow-stone-900/10 transition duration-200 hover:-translate-y-0.5 hover:brightness-110 active:translate-y-0 active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-primary)] focus-visible:ring-offset-2">
                                    <i class="fas fa-map-location-dot" aria-hidden="true"></i>
                                    {{ $section->appLinkLabel() }}
                                </a>
                                @if($section->externalUrl())
                                    <a href="{{ $section->externalUrl() }}" target="_blank" rel="noopener"
                                       class="group inline-flex items-center justify-center gap-2 px-1 py-2 font-semibold text-stone-800 underline decoration-stone-300 decoration-2 underline-offset-[6px] transition hover:decoration-[var(--brand-primary)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-primary)] rounded">
                                        {{ $section->externalLabel() }}
                                        <i class="fas fa-arrow-up-right-from-square text-xs transition-transform duration-200 group-hover:-translate-y-0.5 group-hover:translate-x-0.5" aria-hidden="true"></i>
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>

                    @if($items->isNotEmpty())
                        <div class="reveal mt-16 sm:mt-20">
                            <div class="mb-5 flex items-end justify-between gap-4">
                                <h3 class="text-2xl font-semibold text-stone-900">Top picks</h3>
                                <a href="{{ $section->appLinkUrl() }}" class="hidden text-sm font-semibold text-[var(--brand-primary)] hover:underline sm:inline">See them all on the map <span aria-hidden="true">→</span></a>
                            </div>
                            @include('towns._xplore-carousel', ['items' => $items, 'icon' => $section->icon, 'label' => "Top picks: {$section->title}"])
                        </div>
                    @endif
                </div>
            </section>
        @endforeach

        {{-- Tours and facilities, carrying on the sections' numbers and alternating background --}}
        @if($tours->isNotEmpty())
            @include('towns._xplore-tours', ['number' => $sections->count() + 1, 'tinted' => $sections->count() % 2 === 1])
        @endif
        @if($facilities->isNotEmpty())
            @php($before = $sections->count() + ($tours->isNotEmpty() ? 1 : 0))
            @include('towns._xplore-facilities', ['number' => $before + 1, 'tinted' => $before % 2 === 1])
        @endif

        {{-- What's on: upcoming events linked to the town --}}
        @if($events->isNotEmpty())
            <section id="whats-on" class="bg-white pt-20 pb-24 sm:pt-28 sm:pb-32">
                <div class="mx-auto max-w-6xl px-5">
                    <div class="reveal flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                        <h2 class="text-4xl font-semibold tracking-tight text-stone-900 sm:text-5xl">Coming up in {{ $town->name }}</h2>
                        <a href="{{ route('local-events.index') }}" class="font-semibold text-[var(--brand-primary)] hover:underline">All events <span aria-hidden="true">→</span></a>
                    </div>
                    <ul class="mt-10 grid gap-4 md:grid-cols-3">
                        @foreach($events as $event)
                            <li class="reveal" style="--reveal-delay: {{ $loop->index * 80 }}ms">
                                <a href="{{ route('local-events.show', $event->slug) }}"
                                   class="group flex h-full gap-4 rounded-2xl bg-stone-50 p-5 ring-1 ring-stone-900/5 transition duration-200 hover:-translate-y-1 hover:bg-white hover:shadow-lg hover:shadow-stone-900/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-primary)]">
                                    <time datetime="{{ $event->event_date?->toDateString() }}"
                                          class="flex h-16 w-16 shrink-0 flex-col items-center justify-center rounded-xl bg-[var(--brand-primary)] text-white">
                                        <span class="text-xs font-medium">{{ $event->event_date?->format('M') }}</span>
                                        <span class="text-2xl font-semibold leading-none tabular-nums">{{ $event->event_date?->format('j') }}</span>
                                    </time>
                                    <span class="min-w-0">
                                        <span class="block font-semibold leading-snug text-stone-900 group-hover:text-[var(--brand-primary)]">{{ $event->title }}</span>
                                        @if($event->venue || $event->location)
                                            <span class="mt-1 block text-sm text-stone-500">{{ $event->venue ?: $event->location }}</span>
                                        @endif
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif

        {{-- The invitation to the map and the app, before the footer --}}
        <section aria-labelledby="plan-h" class="bg-white px-5 pb-20 sm:pb-28">
            <div class="reveal relative isolate mx-auto max-w-6xl overflow-hidden rounded-[2rem] bg-[var(--brand-secondary)] px-6 py-14 text-white shadow-2xl shadow-stone-900/20 sm:px-14 sm:py-20">
                @if($mapBackdrop)
                    <img src="{{ $mapBackdrop }}" alt="" loading="lazy" decoding="async"
                         class="absolute inset-0 -z-10 h-full w-full object-cover opacity-40 mix-blend-luminosity">
                @endif
                <div class="absolute inset-0 -z-10 bg-gradient-to-r from-[var(--brand-secondary)] via-[var(--brand-secondary)]/85 to-transparent"></div>

                @if($collage !== [])
                    <div class="pointer-events-none absolute inset-y-0 right-0 hidden w-[42%] lg:block" aria-hidden="true">
                        @foreach($collage as $i => $photo)
                            <img src="{{ $photo }}" alt="" loading="lazy" decoding="async"
                                 class="absolute w-60 rounded-2xl object-cover shadow-2xl ring-4 ring-white/10 aspect-[4/5] {{ ['right-[38%] top-12 -rotate-6', 'right-10 top-20 rotate-3', 'right-[22%] bottom-10 rotate-[-2deg]'][$i] }}">
                        @endforeach
                    </div>
                @endif

                <div class="relative max-w-xl">
                    <h2 id="plan-h" class="text-4xl font-semibold leading-tight tracking-tight text-white text-balance sm:text-5xl">Every trail and lake around {{ $town->name }}, mapped</h2>
                    <p class="mt-5 text-lg text-white/85">
                        Routes, distances and difficulty for {{ number_format($trailCount) }} {{ Str::plural('trail', $trailCount) }} and {{ number_format($lakeCount) }} {{ Str::plural('lake', $lakeCount) }}, on your phone and offline in the app.
                    </p>
                    <div class="mt-8 flex flex-wrap items-center gap-3">
                        <a href="{{ $mapUrl }}"
                           class="inline-flex items-center gap-2 rounded-full bg-[var(--brand-accent)] px-6 py-3.5 font-semibold text-stone-900 transition duration-200 hover:-translate-y-0.5 hover:brightness-105 active:translate-y-0 active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                            <i class="fas fa-map-location-dot" aria-hidden="true"></i> Open the map
                        </a>
                        @if($showStores)
                            @if($appStoreUrl)
                                <a href="{{ $appStoreUrl }}" target="_blank" rel="noopener"
                                   class="inline-flex items-center gap-3 rounded-xl bg-black/80 px-4 py-2.5 ring-1 ring-white/20 transition hover:bg-black">
                                    <i class="fab fa-apple text-2xl" aria-hidden="true"></i>
                                    <span class="text-left leading-tight"><span class="block text-[11px] text-white/70">Download on the</span><span class="font-semibold">App Store</span></span>
                                </a>
                            @endif
                            @if($playStoreUrl)
                                <a href="{{ $playStoreUrl }}" target="_blank" rel="noopener"
                                   class="inline-flex items-center gap-3 rounded-xl bg-black/80 px-4 py-2.5 ring-1 ring-white/20 transition hover:bg-black">
                                    <i class="fab fa-google-play text-xl" aria-hidden="true"></i>
                                    <span class="text-left leading-tight"><span class="block text-[11px] text-white/70">Get it on</span><span class="font-semibold">Google Play</span></span>
                                </a>
                            @endif
                        @endif
                    </div>
                </div>
            </div>
        </section>
    </main>

    {{-- The town's own footer --}}
    <footer class="bg-[var(--brand-secondary)] text-white">
        <div class="mx-auto grid max-w-6xl gap-10 px-5 pt-16 pb-14 sm:grid-cols-2 lg:grid-cols-4">
            <div class="lg:col-span-2">
                <a href="#top" class="inline-flex items-center gap-3 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                    @if($logoUrl)
                        <img src="{{ $logoUrl }}" alt="" width="48" height="48" class="h-12 w-12 rounded-xl bg-white/95 object-contain p-1">
                    @endif
                    <span class="font-body text-2xl font-bold"><span class="text-[var(--brand-accent)]">Xplore</span> {{ $town->name }}</span>
                </a>
                @if($welcome)
                    <p class="mt-4 max-w-md leading-relaxed text-white/75">{{ $welcome }}</p>
                @endif
            </div>

            <nav aria-label="{{ $brandName }} footer">
                <h3 class="font-body text-sm font-semibold text-[var(--brand-accent)]">Explore</h3>
                <ul class="mt-4 flex flex-col gap-2.5 text-white/80">
                    @foreach($navItems as $item)
                        <li><a href="#{{ $item->anchor }}" class="transition hover:text-white">{{ $item->title }}</a></li>
                    @endforeach
                    <li><a href="{{ $mapUrl }}" class="transition hover:text-white">Trail map</a></li>
                </ul>
            </nav>

            <address class="not-italic">
                <h3 class="font-body text-sm font-semibold text-[var(--brand-accent)]">Contact {{ $town->name }}</h3>
                <ul class="mt-4 flex flex-col gap-2.5 text-white/80">
                    @if($town->contact_address)
                        <li class="flex gap-2"><i class="fas fa-location-dot mt-1 w-4 opacity-70" aria-hidden="true"></i>{{ $town->contact_address }}</li>
                    @endif
                    @if($town->contact_phone)
                        <li><a href="tel:{{ preg_replace('/[^0-9+]/', '', $town->contact_phone) }}" class="flex gap-2 transition hover:text-white"><i class="fas fa-phone mt-1 w-4 opacity-70" aria-hidden="true"></i>{{ $town->contact_phone }}</a></li>
                    @endif
                    @if($town->contact_email)
                        <li><a href="mailto:{{ $town->contact_email }}" class="flex gap-2 transition hover:text-white"><i class="fas fa-envelope mt-1 w-4 opacity-70" aria-hidden="true"></i>{{ $town->contact_email }}</a></li>
                    @endif
                    @if($town->website_url)
                        <li><a href="{{ $town->website_url }}" target="_blank" rel="noopener" class="flex gap-2 transition hover:text-white"><i class="fas fa-globe mt-1 w-4 opacity-70" aria-hidden="true"></i>{{ parse_url($town->website_url, PHP_URL_HOST) }}</a></li>
                    @endif
                </ul>
            </address>
        </div>

        @includeIf("towns.themes.{$town->landing_path}-acknowledgement")

        <div class="border-t border-white/10">
            <div class="mx-auto flex max-w-6xl flex-col gap-2 px-5 py-5 text-sm text-white/55 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-white/60">&copy; {{ now()->year }} {{ $brandName }}</p>
                <p class="flex flex-wrap items-center gap-x-5 gap-y-1 text-white/60">
                    <a href="{{ route('privacy-policy') }}" class="transition hover:text-white">Privacy</a>
                    <a href="{{ route('terms') }}" class="transition hover:text-white">Terms</a>
                    <span>Powered by <a href="{{ route('home') }}" class="font-semibold text-white/80 transition hover:text-white">Xplore</a></span>
                </p>
            </div>
        </div>
    </footer>
</div>
@endsection

@push('scripts')
<script>
    /**
     * The header's state: the phone menu, and which section is in view so its
     * link is marked. Registered before Alpine starts (app.js is a module).
     */
    window.xploreNav = function (anchors) {
        return {
            open: false,
            active: null,
            init() {
                if (!('IntersectionObserver' in window)) { return; }
                const observer = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) { this.active = entry.target.id; }
                    });
                }, { rootMargin: '-45% 0px -50% 0px' });
                anchors.forEach((id) => {
                    const el = document.getElementById(id);
                    if (el) { observer.observe(el); }
                });
            },
        };
    };

    /**
     * A carousel over a native scroll-snap track. A page is as many whole cards
     * as fit; the arrows wrap around at either end.
     */
    window.xploreCarousel = function () {
        return {
            page: 0,
            pages: 1,
            stride: 1,
            init() {
                this.measure();
                new ResizeObserver(() => this.measure()).observe(this.$refs.track);
            },
            measure() {
                const cards = this.$refs.track.children;
                const step = cards.length > 1 ? cards[1].offsetLeft - cards[0].offsetLeft : this.$refs.track.clientWidth;
                const perPage = Math.max(1, Math.round(this.$refs.track.clientWidth / step));
                this.stride = step * perPage;
                this.pages = Math.ceil(cards.length / perPage);
                this.sync();
            },
            sync() {
                const track = this.$refs.track;
                const atEnd = track.scrollLeft + track.clientWidth >= track.scrollWidth - 8;
                this.page = this.pages > 1 && atEnd ? this.pages - 1 : Math.min(this.pages - 1, Math.round(track.scrollLeft / this.stride));
            },
            go(target) {
                const page = (target + this.pages) % this.pages;
                const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                this.$refs.track.scrollTo({ left: page * this.stride, behavior: calm ? 'auto' : 'smooth' });
            },
        };
    };

    /* Remembered on this device only, so the home page can offer a way back here. */
    try { window.localStorage.setItem('xplore_town', @js($town->landing_path)); } catch (e) { /* storage is blocked */ }

    /* Reveal blocks once as they scroll into view. */
    (function () {
        const blocks = document.querySelectorAll('.reveal');
        if (!('IntersectionObserver' in window)) {
            blocks.forEach((el) => el.classList.add('is-visible'));
            return;
        }
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { rootMargin: '0px 0px -10% 0px' });
        blocks.forEach((el) => observer.observe(el));
    })();
</script>
@endpush
