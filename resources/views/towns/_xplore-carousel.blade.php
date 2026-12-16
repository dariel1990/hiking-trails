{{--
    A section's "Top picks" as a carousel: whole cards only (1, 2 or 3 at a time), arrows, dots and
    swipe. It is a native scroll-snap track, so touch works as usual and, without JavaScript, the
    row still scrolls. Takes $items, $icon and $label; xploreCarousel() lives in towns.xplore.
--}}
<div x-data="xploreCarousel()" role="region" aria-roledescription="carousel" aria-label="{{ $label }}" class="relative">
    <ul x-ref="track" @scroll.passive="sync()" tabindex="0"
        @keydown.right.prevent="go(page + 1)" @keydown.left.prevent="go(page - 1)"
        class="xplore-carousel relative -mx-1 flex snap-x snap-mandatory scroll-px-1 gap-5 overflow-x-auto rounded-2xl px-1 pb-6 pt-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-primary)]">
        @foreach($items as $item)
            <li class="w-full shrink-0 snap-start sm:w-[calc((100%-1.25rem)/2)] lg:w-[calc((100%-2.5rem)/3)]">
                @include('towns._xplore-card', ['item' => $item, 'icon' => $icon])
            </li>
        @endforeach
    </ul>

    @foreach(['Previous' => ['page - 1', 'fa-chevron-left', '-left-4 xl:-left-6'], 'Next' => ['page + 1', 'fa-chevron-right', '-right-4 xl:-right-6']] as $name => [$target, $chevron, $side])
        <button type="button" x-show="pages > 1" x-cloak @click="go({{ $target }})" aria-label="{{ $name }}: {{ $label }}"
                class="absolute {{ $side }} top-[calc(50%-2.5rem)] z-10 hidden h-12 w-12 -translate-y-1/2 items-center justify-center rounded-full bg-white text-stone-800 shadow-lg shadow-stone-900/15 ring-1 ring-stone-900/10 transition-colors duration-200 hover:bg-[var(--brand-primary)] hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-primary)] focus-visible:ring-offset-2 sm:inline-flex">
            <i class="fas {{ $chevron }}" aria-hidden="true"></i>
        </button>
    @endforeach

    <div x-show="pages > 1" x-cloak class="flex justify-center">
        <template x-for="n in pages" :key="n">
            <button type="button" @click="go(n - 1)" :aria-label="`Page ${n} of ${pages}`" :aria-current="page === n - 1 ? 'true' : null"
                    class="group flex h-8 items-center px-1 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-primary)] rounded-full">
                <span class="block h-2.5 rounded-full transition-all duration-300"
                      :class="page === n - 1 ? 'w-8 bg-[var(--brand-primary)]' : 'w-2.5 bg-stone-300 group-hover:bg-stone-400'"></span>
            </button>
        </template>
    </div>
</div>
