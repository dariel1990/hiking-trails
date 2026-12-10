{{-- Festive look for Christmas-themed events, layered on top of any layout. Pushed by _head. --}}
<style>
    .event-page[data-theme="christmas"] {
        --xmas-evergreen: #0F3D2E;
        --xmas-gold: #E87B35; /* XploreSmithers orange */
        --xmas-cream: #FBF8F1;
        --xmas-line: #EADFC8;
    }

    /* Snow-cream surfaces with a faint snowflake pattern; evergreen dark bands. */
    .event-page[data-theme="christmas"].event-surface,
    .event-page[data-theme="christmas"] .event-band,
    .event-page[data-theme="christmas"] .xmas-signoff {
        background-color: var(--xmas-cream);
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='160' height='160' viewBox='0 0 160 160'%3E%3Cg fill='none' stroke='%230F3D2E' stroke-opacity='0.08' stroke-width='1.3' stroke-linecap='round'%3E%3Cpath transform='translate(18 22)' d='M10 1.5v17M2.6 5.75l14.8 8.5M2.6 14.25l14.8-8.5M10 1.5l-2.2 2.2M10 1.5l2.2 2.2M10 18.5l-2.2-2.2M10 18.5l2.2-2.2'/%3E%3Cpath transform='translate(98 92) scale(0.75)' d='M10 1.5v17M2.6 5.75l14.8 8.5M2.6 14.25l14.8-8.5M10 1.5l-2.2 2.2M10 1.5l2.2 2.2M10 18.5l-2.2-2.2M10 18.5l2.2-2.2'/%3E%3Cpath transform='translate(120 18) scale(0.5)' d='M10 1.5v17M2.6 5.75l14.8 8.5M2.6 14.25l14.8-8.5M10 1.5l-2.2 2.2M10 1.5l2.2 2.2M10 18.5l-2.2-2.2M10 18.5l2.2-2.2'/%3E%3Cpath transform='translate(40 120) scale(0.55)' d='M10 1.5v17M2.6 5.75l14.8 8.5M2.6 14.25l14.8-8.5M10 1.5l-2.2 2.2M10 1.5l2.2 2.2M10 18.5l-2.2-2.2M10 18.5l2.2-2.2'/%3E%3C/g%3E%3C/svg%3E");
    }
    .event-page[data-theme="christmas"] .event-hero,
    .event-page[data-theme="christmas"] .event-cta-band {
        background-color: var(--xmas-evergreen);
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='160' height='160' viewBox='0 0 160 160'%3E%3Cg fill='none' stroke='%23ffffff' stroke-opacity='0.09' stroke-width='1.3' stroke-linecap='round'%3E%3Cpath transform='translate(18 22)' d='M10 1.5v17M2.6 5.75l14.8 8.5M2.6 14.25l14.8-8.5M10 1.5l-2.2 2.2M10 1.5l2.2 2.2M10 18.5l-2.2-2.2M10 18.5l2.2-2.2'/%3E%3Cpath transform='translate(98 92) scale(0.75)' d='M10 1.5v17M2.6 5.75l14.8 8.5M2.6 14.25l14.8-8.5M10 1.5l-2.2 2.2M10 1.5l2.2 2.2M10 18.5l-2.2-2.2M10 18.5l2.2-2.2'/%3E%3Cpath transform='translate(120 18) scale(0.5)' d='M10 1.5v17M2.6 5.75l14.8 8.5M2.6 14.25l14.8-8.5M10 1.5l-2.2 2.2M10 1.5l2.2 2.2M10 18.5l-2.2-2.2M10 18.5l2.2-2.2'/%3E%3Cpath transform='translate(40 120) scale(0.55)' d='M10 1.5v17M2.6 5.75l14.8 8.5M2.6 14.25l14.8-8.5M10 1.5l-2.2 2.2M10 1.5l2.2 2.2M10 18.5l-2.2-2.2M10 18.5l2.2-2.2'/%3E%3C/g%3E%3C/svg%3E");
    }
    .event-page[data-theme="christmas"] .event-hero-tint { background-color: rgb(15 61 46 / 0.72); }

    /* Holiday headings */
    .event-page[data-theme="christmas"] :is(h1, h2):not(.sr-only):not(.event-eyebrow) {
        font-family: 'Mountains of Christmas', 'Playfair Display', Georgia, serif;
        font-weight: 700;
        letter-spacing: 0.01em;
    }
    .event-page[data-theme="christmas"] h1.text-forest-900 { color: var(--tour-primary); }
    .event-page[data-theme="christmas"] :is(h2, h3).text-forest-900 { color: var(--xmas-evergreen); }

    /* Snowflake before every section label */
    .event-page[data-theme="christmas"] .event-eyebrow::before {
        content: '';
        display: inline-block;
        width: 1.05em;
        height: 1.05em;
        margin-right: 0.45em;
        vertical-align: -0.18em;
        background-color: currentColor;
        -webkit-mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20'%3E%3Cpath fill='none' stroke='black' stroke-width='2' stroke-linecap='round' d='M10 1.5v17M2.6 5.75l14.8 8.5M2.6 14.25l14.8-8.5M10 1.5l-2.2 2.2M10 1.5l2.2 2.2M10 18.5l-2.2-2.2M10 18.5l2.2-2.2'/%3E%3C/svg%3E") center / contain no-repeat;
        mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20'%3E%3Cpath fill='none' stroke='black' stroke-width='2' stroke-linecap='round' d='M10 1.5v17M2.6 5.75l14.8 8.5M2.6 14.25l14.8-8.5M10 1.5l-2.2 2.2M10 1.5l2.2 2.2M10 18.5l-2.2-2.2M10 18.5l2.2-2.2'/%3E%3C/svg%3E") center / contain no-repeat;
    }

    /* Gold details */
    .event-page[data-theme="christmas"] .event-featured-badge { background-color: var(--xmas-gold); color: #fff; }
    .event-page[data-theme="christmas"] .event-cta-eyebrow { color: var(--xmas-gold); }
    .event-page[data-theme="christmas"] .event-map-frame { border-color: var(--xmas-gold); }
    .event-page[data-theme="christmas"] .stop-number-badge { border-color: #fff; box-shadow: 0 0 0 3px var(--xmas-gold); }
    .event-page[data-theme="christmas"] .stop-card:not(:hover):not(.active) { border-color: var(--xmas-line); }
    .event-page[data-theme="christmas"] .event-caption { background-color: rgb(15 61 46 / 0.85); }
</style>
