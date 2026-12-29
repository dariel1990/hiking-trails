{{--
    "What do you want to do?" tiles in the home page hero, one per activity.
    Takes $activityTiles (see TrailController::homeActivityTiles).
--}}
<div>
    <h2 class="mb-3 text-lg font-semibold text-white text-shadow-md">What do you want to do?</h2>

    <div id="home-activity-tiles" class="mx-auto grid max-w-md grid-cols-3 gap-2 sm:flex sm:max-w-none sm:flex-wrap sm:justify-center">
        @foreach($activityTiles as $tile)
            <a href="{{ $tile['url'] }}" class="flex min-h-16 flex-col items-center justify-center gap-1 rounded-xl border border-white/40 bg-white/10 px-1 py-2 text-center text-sm font-semibold leading-tight text-white backdrop-blur-sm transition-colors duration-200 hover:bg-white hover:text-forest-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white sm:w-28">
                @if($tile['image'])
                    <img src="{{ $tile['image'] }}" alt="" class="h-5 w-5 rounded object-cover">
                @else
                    <span class="text-xl leading-none" aria-hidden="true">{{ $tile['icon'] }}</span>
                @endif
                <span class="max-w-full break-words">{{ $tile['label'] }}</span>
            </a>
        @endforeach
    </div>
</div>
