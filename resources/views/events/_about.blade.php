{{-- Intro under the page title, for visitors and search engines. The links use _top because this page is also iframed on xploresmithers.com. --}}
@php
    $aboutVenues = $upcomingEvents->getCollection()
        ->map(fn ($event) => Str::before((string) ($event->venue ?: $event->location), ' - '))
        ->reject(fn (string $venue): bool => in_array(Str::lower(trim($venue)), ['', 'tba', 'tbd', 'online'], true))
        ->unique()
        ->take(3);

    $aboutLinks = [
        ['icon' => 'fa-hiking', 'label' => 'Hiking trails', 'url' => route('trails.index')],
        ['icon' => 'fa-store', 'label' => 'Local businesses', 'url' => route('businesses.public.index')],
        ['icon' => 'fa-mountain', 'label' => 'Towns', 'url' => route('towns.index')],
        ['icon' => 'fa-map', 'label' => 'Interactive map', 'url' => route('map')],
    ];
@endphp
<section class="mt-2 mb-5" data-events-about>
    <div class="space-y-3 text-sm sm:text-base leading-relaxed text-gray-600">
        <p>
            Find out what's on in Smithers, Telkwa and across the Bulkley Valley in northwest British Columbia. From live music and theatre to markets, festivals and outdoor races, this calendar covers community events all year round, for locals and visitors alike.
        </p>
        <p>
            Discover <strong class="font-semibold text-gray-800">concerts, comedy nights and film screenings</strong>, <strong class="font-semibold text-gray-800">art exhibitions and artisan markets</strong>, <strong class="font-semibold text-gray-800">trail runs, ski and bike events</strong>, hands-on workshops, family days and Christmas celebrations. There is something for every age and interest, from relaxed evenings out to active days in the mountains.
        </p>
        <p>
            Events take place in downtown Smithers around Main Street and Bovill Square, at venues such as the Della Herman Theatre, Smithers Public Library, the Old Church and local breweries, and outdoors at places like Tyhee Lake Provincial Park near Telkwa.
            @if($aboutVenues->isNotEmpty())
                Coming up at {{ $aboutVenues->join(', ', ' and ') }}.
            @endif
        </p>
    </div>

    <nav class="mt-4 flex flex-wrap items-center gap-2" aria-label="More to explore">
        <span class="w-full sm:w-auto sm:mr-1 text-sm font-medium text-gray-500">While you're here:</span>
        @foreach($aboutLinks as $link)
            <a href="{{ $link['url'] }}" target="_top"
               class="inline-flex items-center gap-2 rounded-full border border-gray-200 bg-gray-50 px-3.5 py-1.5 text-sm font-medium transition hover:border-gray-400 hover:bg-white"
               style="color: var(--color-primary);">
                <i class="fas {{ $link['icon'] }} text-xs" style="color: var(--color-accent);" aria-hidden="true"></i>{{ $link['label'] }}
            </a>
        @endforeach
    </nav>
</section>
<script>
    // The header is sticky: let the title and this text scroll away so only the filter row stays pinned.
    document.addEventListener('DOMContentLoaded', function () {
        const header = document.getElementById('eventsHeader');
        const filterRow = document.getElementById('eventsFilterRow');

        new ResizeObserver(function () {
            const offset = filterRow.getBoundingClientRect().top - header.getBoundingClientRect().top;
            header.style.top = `${Math.min(0, 12 - offset)}px`;
        }).observe(header);
    });
</script>
