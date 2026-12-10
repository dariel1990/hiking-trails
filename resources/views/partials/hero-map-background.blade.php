{{-- Decorative 3D terrain map behind a page hero: Mapbox Standard at dusk, no labels, slowly orbiting
     the default map centre. Place it as the first child of a `relative overflow-hidden` hero section and
     keep the hero content at z-30. The wrapper carries the positioning because mapbox-gl.css forces
     .mapboxgl-map to position: relative, which would collapse an absolutely positioned container.

     Inside the native apps the hero is a still satellite view of the same spot instead: the live map
     (mapbox-gl.js, 3D terrain, a redraw every frame) held up the apps' WebView page load on phones.
     The image is served by Mapbox's Static Images API (cached by their CDN), not stored here. --}}
@php
    $heroInApp = \App\Support\AppClient::isApp();
    $heroStillUrl = sprintf(
        'https://api.mapbox.com/styles/v1/mapbox/satellite-v9/static/%s,%s,%s,-20,60/600x1000?attribution=false&logo=false&access_token=%s',
        (float) setting('map_default_lng'),
        (float) setting('map_default_lat'),
        (int) setting('home_map_zoom'),
        config('services.mapbox.access_token'),
    );
@endphp
<div class="absolute inset-0 z-10" aria-hidden="true">
    @if($heroInApp)
        <img src="{{ $heroStillUrl }}" alt="" class="w-full h-full object-cover" fetchpriority="high" decoding="async">
    @else
        <div id="hero-map" class="w-full h-full"></div>
    @endif
</div>
<div class="absolute inset-0 z-20 bg-forest-900/30"></div>

@unless($heroInApp)
@once
@push('scripts')
<link href="https://api.mapbox.com/mapbox-gl-js/v3.10.0/mapbox-gl.css" rel="stylesheet" />
{{-- Deferred so the 400 KB library never blocks the page; deferred scripts run before DOMContentLoaded. --}}
<script src="https://api.mapbox.com/mapbox-gl-js/v3.10.0/mapbox-gl.js" defer></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        mapboxgl.accessToken = @js(config('services.mapbox.access_token'));

        const heroMap = new mapboxgl.Map({
            container: 'hero-map',
            style: 'mapbox://styles/mapbox/standard',
            config: {
                basemap: {
                    lightPreset: 'dusk',
                    showPlaceLabels: false,
                    showRoadLabels: false,
                    showPointOfInterestLabels: false,
                    showTransitLabels: false,
                },
            },
            center: @js([(float) setting('map_default_lng'), (float) setting('map_default_lat')]), // [lng, lat]
            zoom: {{ (int) setting('home_map_zoom') }},
            pitch: 65,
            bearing: -20,
            interactive: false,
            attributionControl: false,
        });

        heroMap.on('load', () => {
            heroMap.addSource('mapbox-dem', {
                type: 'raster-dem',
                url: 'mapbox://mapbox.mapbox-terrain-dem-v1',
                tileSize: 512,
                maxzoom: 14,
            });
            heroMap.setTerrain({ source: 'mapbox-dem', exaggeration: {{ (float) setting('map_terrain_exaggeration') }} });

            // Slow orbit around the centre; skipped for visitors who prefer reduced motion
            if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                const orbit = (timestamp) => {
                    heroMap.rotateTo((timestamp / 400) % 360 - 20, { duration: 0 });
                    requestAnimationFrame(orbit);
                };
                requestAnimationFrame(orbit);
            }
        });
    });
</script>
@endpush
@endonce
@endunless
