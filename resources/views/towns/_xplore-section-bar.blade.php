{{--
    The town page's section links as one swipeable row, in place of its header
    while the app is in that town's mode: the app's own bar already shows the
    logo and the way back. Takes $navItems and $alpine.
--}}
<header x-data="{{ $alpine }}" class="xplore-section-bar sticky top-0 z-50 border-b border-stone-900/5 bg-white/90 backdrop-blur-md">
    <nav aria-label="Xplore {{ $town->name }}">
        <ul x-ref="row" class="flex items-center gap-1 overflow-x-auto px-3 py-1.5"
            x-effect="if (active) { const link = $refs.row.querySelector('[href=&quot;#' + active + '&quot;]'); if (link) { $refs.row.scrollTo({ left: link.offsetLeft - 48, behavior: 'smooth' }); } }">
            @foreach($navItems as $item)
                <li class="shrink-0">
                    <a href="#{{ $item->anchor }}"
                       :class="active === @js($item->anchor) ? 'bg-[var(--brand-primary)] text-white' : 'text-stone-600'"
                       :aria-current="active === @js($item->anchor) ? 'true' : null"
                       class="inline-flex h-11 items-center whitespace-nowrap rounded-full px-3.5 text-sm font-medium transition-colors duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-primary)]">
                        {{ $item->title }}
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>
</header>
@push('styles')
    <style>
        .xplore-section-bar ul { scrollbar-width: none; }
        .xplore-section-bar ul::-webkit-scrollbar { display: none; }
    </style>
@endpush
