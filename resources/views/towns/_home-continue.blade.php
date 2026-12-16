{{--
    "Continue to Xplore Houston" in the home page hero, for a visitor whose last
    town page is remembered on their device (see towns.xplore). Every live town is
    printed hidden and the script shows the remembered one, so the page itself is
    the same for everybody. Takes $xploreTowns.
--}}
@foreach($xploreTowns as $town)
    <div class="hidden mb-5" data-continue-town="{{ $town->landing_path }}">
        <div class="inline-flex max-w-full items-center rounded-full bg-white text-forest-900 shadow-xl">
            <a href="{{ $town->landingUrl() }}" class="inline-flex min-h-11 items-center gap-2 rounded-l-full py-2.5 pl-5 pr-2 font-semibold hover:text-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-500">
                Continue to Xplore {{ $town->name }} <span aria-hidden="true">→</span>
            </a>
            <button type="button" data-forget-town aria-label="Stop showing Xplore {{ $town->name }} here"
                    class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-gray-500 hover:text-gray-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-500">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/>
                </svg>
            </button>
        </div>
    </div>
@endforeach
<script>
    (function () {
        const links = document.querySelectorAll('[data-continue-town]');
        // Storage throws when the browser blocks it; the town cards still work then.
        function remembered() {
            try { return window.localStorage.getItem('xplore_town'); } catch (e) { return null; }
        }
        function refresh() {
            const town = remembered();
            links.forEach((link) => link.classList.toggle('hidden', link.dataset.continueTown !== town));
        }
        links.forEach((link) => link.querySelector('[data-forget-town]').addEventListener('click', () => {
            try { window.localStorage.removeItem('xplore_town'); } catch (e) { /* nothing was stored */ }
            refresh();
        }));
        refresh();
        // Coming Back from a town page can restore this page without reloading it.
        window.addEventListener('pageshow', refresh);
    })();
</script>
