{{--
    Home page "Choose your town": a card for every town whose branded page is
    live. One town gets a wide card so it never looks like a row with gaps.
    Takes $xploreTowns.
--}}
@php($single = $xploreTowns->count() === 1)
<section id="choose-town" class="section bg-gray-50">
    <div class="max-w-7xl mx-auto px-4">
        <div class="flex items-end justify-between gap-4 flex-wrap mb-8">
            <div>
                <h2 class="text-3xl lg:text-4xl font-bold text-forest-700">Choose your town</h2>
                <p class="text-gray-600 mt-2 text-pretty">Trails, fishing, places to eat and things to see, all in one local guide.</p>
            </div>
            <a href="{{ route('towns.index') }}"
               class="group inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-600 hover:text-emerald-700 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 rounded">
                Browse all towns
                <svg class="w-4 h-4 transition-transform duration-200 group-hover:translate-x-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                </svg>
            </a>
        </div>

        <ul @class(['grid gap-6', 'md:grid-cols-2' => ! $single, 'lg:grid-cols-3' => $xploreTowns->count() > 2])>
            @foreach($xploreTowns as $town)
                @php($image = $town->heroImageUrl() ?? $town->staticMapUrl(1280, 720, null, false))
                <li>
                    <a href="{{ $town->landingUrl() }}"
                       style="background-color: {{ $town->brandColors()['secondary'] }}; min-height: {{ $single ? '26rem' : '22rem' }}"
                       class="group relative flex h-full flex-col justify-end overflow-hidden rounded-3xl text-white shadow-lg transition duration-300 hover:shadow-xl focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-emerald-500 focus-visible:ring-offset-2">
                        @if($image)
                            <img src="{{ $image }}" alt="" loading="lazy" decoding="async"
                                 class="absolute inset-0 h-full w-full object-cover transition-transform duration-700 group-hover:scale-105 motion-reduce:transform-none">
                        @endif
                        {{-- Inline so the text stays readable over any photo, even before new utility classes are built --}}
                        <span class="absolute inset-0" style="background: linear-gradient(to top, rgb(0 0 0 / .88) 0%, rgb(0 0 0 / .68) 45%, rgb(0 0 0 / .1) 100%)" aria-hidden="true"></span>
                        <span class="relative block p-6 sm:p-8" style="text-shadow: 0 1px 3px rgb(0 0 0 / .6)">
                            <span class="block text-3xl font-bold sm:text-4xl">Xplore {{ $town->name }}</span>
                            @if($line = $town->welcome_line ?: $town->tagline)
                                <span class="mt-2 block max-w-2xl leading-relaxed text-white/90 line-clamp-3">{{ $line }}</span>
                            @endif
                            <span class="mt-5 inline-flex items-center gap-2 rounded-full bg-white px-5 py-2.5 font-semibold text-forest-900 transition-colors group-hover:bg-emerald-50" style="text-shadow: none">
                                Visit {{ $town->name }}
                                <svg class="w-4 h-4 transition-transform duration-200 group-hover:translate-x-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                </svg>
                            </span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
</section>
