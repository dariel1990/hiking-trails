{{--
    Houston's look, after the District's own site (houston.ca): charcoal header,
    heavy uppercase headings and pale mint section backgrounds. Its colours, logo
    and wording are edited in admin. Outfit 900 stands in for their licensed
    heading face, Klamp 205 Heavy.
--}}
@push('styles')
<link href="https://fonts.bunny.net/css?family=outfit:800,900&display=swap" rel="stylesheet">
<style>
    body .xplore-town :is(h1, h2) { font-family: 'Outfit', ui-sans-serif, system-ui, sans-serif; font-weight: 900; text-transform: uppercase; letter-spacing: -0.02em; line-height: 0.95; }
    body .xplore-town h3 { font-family: 'Outfit', ui-sans-serif, system-ui, sans-serif; font-weight: 700; }
    .xplore-town footer h3 { text-transform: uppercase; letter-spacing: 0.08em; }
    .xplore-town section.bg-stone-50 { background-color: #EEF4F3; }
    .xplore-town section.bg-stone-50 img[class*="ring-"] { --tw-ring-color: #EEF4F3; }

    /* Their header: charcoal with white type, the logo shown at its own shape. */
    .xplore-town > header { background-color: rgb(40 40 41 / 0.96); border-color: rgb(255 255 255 / 0.08); }
    .xplore-town > header .text-stone-900,
    .xplore-town > header .text-stone-800,
    .xplore-town > header .text-stone-700 { color: #ffffff; }
    .xplore-town > header .text-stone-600 { color: rgb(255 255 255 / 0.8); }
    .xplore-town > header .hover\:bg-stone-100:hover,
    .xplore-town > header .hover\:bg-stone-50:hover { background-color: rgb(255 255 255 / 0.1); }
    .xplore-town > header .hover\:text-stone-900:hover { color: #ffffff; }
    .xplore-town > header #town-menu { background-color: #282829; border-color: rgb(255 255 255 / 0.08); }
    .xplore-town > header span.text-\[var\(--brand-primary\)\] { color: var(--brand-accent); }
    .xplore-town > header a.bg-\[var\(--brand-primary\)\] { background-color: var(--brand-accent); color: #282829; }
    .xplore-town > header img,
    .xplore-town footer img[width="48"] { width: auto; height: 3rem; border-radius: 0; background: transparent; padding: 0; }
    .xplore-town footer img[width="48"] { height: 4.5rem; }
</style>
@endpush
