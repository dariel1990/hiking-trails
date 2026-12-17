{{--
    The map's navigation in a branded town's own header, the same one its page
    shows. Every live town's header is printed hidden; the nav's data-town-brand
    attribute shows one in place of the site's navigation (set by the page, then
    by updateNavBranding() when a town is picked under "By town").
    Takes $xploreTowns and $xploreNavItems (keyed by town id).
--}}
@if($xploreTowns->isNotEmpty())
    @push('nav-town-bar')
        @foreach($xploreTowns as $town)
            <div class="xplore-town xplore-{{ $town->landing_path }} site-nav-town" data-nav-town="{{ $town->id }}" style="{{ $town->brandingCssVariables() }}">
                @include('towns._xplore-header', [
                    'navItems' => $xploreNavItems[$town->id] ?? collect(),
                    'linkBase' => $town->landingUrl(),
                    'homeUrl' => $town->landingUrl(),
                    'menuId' => "nav-town-menu-{$town->id}",
                    'onMap' => true,
                ])
            </div>
        @endforeach
    @endpush

    @push('styles')
        <link href="https://fonts.bunny.net/css?family=outfit:500,600,700&display=swap" rel="stylesheet">
        <style>
            .site-nav-town { display: none; font-family: 'Outfit', ui-sans-serif, system-ui, sans-serif; }
            @foreach($xploreTowns as $town)
                #site-nav[data-town-brand="{{ $town->id }}"] > .site-nav-town[data-nav-town="{{ $town->id }}"] { display: block; }
            @endforeach
            #site-nav:not([data-town-brand=""]) { background: transparent; box-shadow: none; backdrop-filter: none; }
            #site-nav:not([data-town-brand=""]) > :not(.site-nav-town) { display: none; }
        </style>
    @endpush

    @foreach($xploreTowns as $town)
        @includeIf("towns.themes.{$town->landing_path}")
    @endforeach
@endif
