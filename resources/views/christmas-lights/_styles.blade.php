{{-- Festive look for the Christmas Lights Contest, on top of the shared Christmas event theme. --}}
@php
    $christmasColor = setting('event_christmas_accent_color');
    $palette = \App\Support\AccentPalette::fromHex(
        \App\Support\AccentPalette::isValidHex($christmasColor) ? $christmasColor : config('settings.definitions.event_christmas_accent_color.default')
    );
@endphp
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Mountains+of+Christmas:wght@700&display=swap" rel="stylesheet">
<link href="https://api.mapbox.com/mapbox-gl-js/v3.10.0/mapbox-gl.css" rel="stylesheet">
<style>
    :root {
        --tour-primary: {{ $palette['primary'] }};
        --tour-primary-dark: {{ $palette['dark'] }};
        --tour-primary-soft: {{ $palette['soft'] }};
        --tour-primary-border: {{ $palette['border'] }};
        --event-on-accent: {{ $palette['onPrimary'] }};
    }
    /* The site's base style colours every <p> grey; on dark panels, let text keep the panel's colour. */
    .lights-on-dark p { color: inherit; }

    .event-title-festive { font-family: 'Mountains of Christmas', 'Playfair Display', Georgia, serif; letter-spacing: 0.01em; }
    .event-eyebrow { color: var(--tour-primary); }
    .lights-hero .event-eyebrow { color: var(--xmas-gold); }

    /* Entry cards: a warm gold glow on the one you voted for. */
    .lights-card { transition: box-shadow .25s ease, transform .25s ease, border-color .25s ease; }
    .lights-card:hover { transform: translateY(-2px); box-shadow: 0 18px 40px -18px rgb(15 61 46 / 0.35); }
    .lights-card.is-voted {
        border-color: var(--xmas-gold);
        box-shadow: 0 0 0 3px rgb(232 123 53 / 0.35), 0 18px 45px -15px rgb(232 123 53 / 0.55);
    }
    .lights-card.is-highlighted { animation: lights-pulse 1.4s ease-out 2; }
    @keyframes lights-pulse {
        0% { box-shadow: 0 0 0 0 rgb(232 123 53 / 0.7); }
        100% { box-shadow: 0 0 0 18px rgb(232 123 53 / 0); }
    }

    .lights-number {
        background: var(--xmas-evergreen);
        color: #fff;
        box-shadow: 0 0 0 3px var(--xmas-gold);
    }

    .lights-vote-btn { background: var(--tour-primary); color: var(--event-on-accent); }
    .lights-vote-btn:hover:not(:disabled) { background: var(--tour-primary-dark); }
    .lights-vote-btn.is-voted { background: var(--xmas-gold); color: #fff; }
    .lights-vote-btn.is-voted:hover:not(:disabled) { background: #D96A24; color: #fff; }
    .lights-vote-btn:disabled { opacity: .55; cursor: not-allowed; }

    /* Map pins: glowing gold bulbs with the entry number. */
    /* Mapbox positions the outer element with transform; style and scale only the inner dot. */
    .lights-marker { padding: 0; border: 0; background: none; cursor: pointer; }
    .lights-marker-dot {
        width: 34px; height: 34px; border-radius: 9999px;
        display: flex; align-items: center; justify-content: center;
        background: var(--xmas-gold); color: #fff;
        font-weight: 800; font-size: 14px; border: 2px solid #fff;
        box-shadow: 0 0 0 4px rgb(232 123 53 / 0.35), 0 0 22px 6px rgb(251 146 60 / 0.6);
        transition: transform .15s ease;
    }
    .lights-marker:hover .lights-marker-dot, .lights-marker.is-voted .lights-marker-dot { transform: scale(1.15); }
    .lights-marker.is-voted .lights-marker-dot { background: var(--tour-primary); color: var(--event-on-accent); }
    .lights-map .mapboxgl-popup-content { border-radius: 14px; padding: 0; overflow: hidden; box-shadow: 0 12px 30px -10px rgb(0 0 0 / .35); }

    /* Podium */
    .lights-medal-1 { background: linear-gradient(135deg, #F6D365, #D4A017); color: #3B2A00; }
    .lights-medal-2 { background: linear-gradient(135deg, #E5E7EB, #9CA3AF); color: #1F2937; }
    .lights-medal-3 { background: linear-gradient(135deg, #E8B48A, #B87333); color: #3A1F0B; }

    .lights-countdown-cell { background: rgb(11 46 34 / 0.75); border: 1px solid rgb(232 123 53 / 0.45); }

    @media (prefers-reduced-motion: reduce) {
        .lights-card, .lights-card:hover { transition: none; transform: none; }
        .lights-card.is-highlighted { animation: none; }
    }
</style>
@include('local-events.partials._christmas-styles')
