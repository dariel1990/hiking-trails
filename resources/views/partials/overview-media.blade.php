{{--
    Overview tab media preview, shared by trails and businesses: the featured photo and
    first video side by side, followed by a row of thumbnails.

    Include params:
    - $items         : list of ['index', 'is_video', 'is_featured', 'thumb', 'thumb_large', 'caption']
    - $layout        : gallery | featured_video | featured_only
    - $name          : fallback alt text
    - $openFunction  : JS function call prefix, e.g. "openMediaCarousel('trail-general', "
    - $viewAllAction : JS run by the "View all" button
--}}
@php
    $overviewItems = collect($items)->values();

    $overviewLead = $overviewItems->first(fn ($item) => ! $item['is_video'] && $item['is_featured'])
        ?? $overviewItems->first(fn ($item) => ! $item['is_video'])
        ?? $overviewItems->first();

    $overviewSideVideo = $overviewLead && $layout !== 'featured_only'
        ? $overviewItems->first(fn ($item) => $item['index'] !== $overviewLead['index'] && $item['is_video'])
        : null;

    $overviewHeroItems = collect([$overviewLead, $overviewSideVideo])->filter()->values();
    $overviewHeroIndexes = $overviewHeroItems->pluck('index')->all();

    $overviewRest = $layout !== 'gallery' ? collect() : $overviewItems
        ->reject(fn ($item) => in_array($item['index'], $overviewHeroIndexes, true))
        ->take(4)
        ->values();

    $overviewTotal = $overviewItems->count();
    $overviewShown = $overviewHeroItems->count() + $overviewRest->count();
@endphp

@if($overviewLead)
<div class="not-prose my-6" data-overview-media>
    <div class="flex items-center justify-between mb-3">
        <h3 class="text-lg font-bold text-gray-900">Photos &amp; Videos</h3>
        @if($overviewTotal > 1)
            <button type="button"
                    onclick="{{ $viewAllAction }}"
                    class="text-sm font-semibold text-emerald-600 hover:text-emerald-700 hover:underline">
                View all {{ $overviewTotal }}
            </button>
        @endif
    </div>

    <div class="flex flex-col gap-2">
        <div class="grid grid-cols-1 {{ $overviewHeroItems->count() > 1 ? 'md:grid-cols-2' : '' }} gap-2">
            @foreach($overviewHeroItems as $item)
                @include('partials.overview-media-tile', ['item' => $item, 'large' => true, 'moreCount' => 0])
            @endforeach
        </div>

        @if($overviewRest->isNotEmpty())
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                @foreach($overviewRest as $item)
                    @include('partials.overview-media-tile', [
                        'item' => $item,
                        'large' => false,
                        'moreCount' => $loop->last ? $overviewTotal - $overviewShown : 0,
                    ])
                @endforeach
            </div>
        @endif
    </div>
</div>
@endif
