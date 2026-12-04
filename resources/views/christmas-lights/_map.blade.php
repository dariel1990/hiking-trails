{{-- The lights tour: every house with a pin, on a night-time map. --}}
<section id="lights-tour" class="mx-auto max-w-7xl scroll-mt-24 px-4 pt-14 md:pt-20">
    <div class="mx-auto max-w-2xl text-center">
        <p class="event-eyebrow text-xs font-bold uppercase tracking-[0.2em]">Lights tour</p>
        <h2 class="mt-2 text-4xl text-forest-900 md:text-5xl">Drive by &amp; see them lit up</h2>
        <p class="mt-3 text-gray-600">Grab a hot chocolate and make a night of it. Tap a light to see the house.</p>
    </div>

    <div class="lights-map event-map-frame relative mt-8 h-[440px] overflow-hidden rounded-3xl border-4 bg-[var(--xmas-evergreen)] md:h-[520px]">
        <div id="lights-map" class="h-full w-full"></div>
        <button type="button" id="lights-map-reset"
            class="absolute bottom-3 left-3 z-10 inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 shadow-sm hover:bg-gray-50">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4h4M20 8V4h-4M4 16v4h4M20 16v4h-4"/></svg>
            Show all houses
        </button>
    </div>
</section>
