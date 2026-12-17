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
    .xplore-houston > header { background-color: rgb(40 40 41 / 0.96); border-color: rgb(255 255 255 / 0.08); }
    .xplore-houston > header .text-stone-900,
    .xplore-houston > header .text-stone-800,
    .xplore-houston > header .text-stone-700 { color: #ffffff; }
    .xplore-houston > header .text-stone-600 { color: rgb(255 255 255 / 0.8); }
    .xplore-houston > header .hover\:bg-stone-100:hover,
    .xplore-houston > header .hover\:bg-stone-50:hover { background-color: rgb(255 255 255 / 0.1); }
    .xplore-houston > header .hover\:text-stone-900:hover { color: #ffffff; }
    .xplore-houston > header .town-menu { background-color: #282829; border-color: rgb(255 255 255 / 0.08); }
    .xplore-houston > header .town-menu li { border-color: rgb(255 255 255 / 0.08); }
    .xplore-houston > header span.text-\[var\(--brand-primary\)\] { color: var(--brand-accent); }
    .xplore-houston > header a.bg-\[var\(--brand-primary\)\] { background-color: var(--brand-accent); color: #282829; }
    .xplore-houston > header .has-logo-on-dark .xplore-logo { display: none; }
    .xplore-houston > header .xplore-logo-on-dark { display: block; }
    /* The white logo sits straight on the charcoal; the coloured one sits in its rounded white square. */
    .xplore-houston > header .xplore-logo-on-dark { width: auto; height: 3rem; }
    .xplore-houston > header .xplore-logo { width: 3rem; height: 3rem; }
    .xplore-houston footer .xplore-logo-on-dark { width: auto; height: 4.5rem; }
    .xplore-houston footer .xplore-logo { width: 4.5rem; height: 4.5rem; border-radius: 1rem; }
</style>
@endpush
