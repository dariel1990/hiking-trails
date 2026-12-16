<?php

namespace App\Http\Controllers;

use App\Models\Town;
use App\Models\TownSection;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * The branded "Xplore [Town]" page, served at /{landing_path} (e.g. /houston).
 * The API endpoint reuses sectionsFor(), so the web page and the apps always
 * show the same sections and listings.
 */
class TownLandingController extends Controller
{
    private const CACHE_MINUTES = 15;

    public function __invoke(string $townPath): View
    {
        $town = Town::query()->where('landing_path', $townPath)->first();

        abort_unless($town?->hasBrandedPage(), 404);

        return view('towns.xplore', [
            'town' => $town,
            'sections' => self::sectionsFor($town),
            'trailCount' => $town->publishedTrails()->count(),
            'lakeCount' => $town->publishedFishingLakes()->count(),
            'events' => TownController::eventsNear($town),
            'tours' => $town->tours()->active()->tours()
                ->with(['stops.trail', 'stops.feature', 'stops.facility'])
                ->orderBy('sort_order')->orderBy('title')->get(),
            'facilities' => $town->facilities()->active()->with('media')->orderBy('name')->get(),
        ]);
    }

    /**
     * The visible sections with their listing items attached as an `items`
     * relation, cached as a unit and flushed by TownContentObserver.
     *
     * @return Collection<int, TownSection>
     */
    public static function sectionsFor(Town $town): Collection
    {
        return Cache::remember(
            self::cacheKey($town),
            now()->addMinutes(self::CACHE_MINUTES),
            function () use ($town) {
                return $town->visibleSections()->get()->each(function (TownSection $section) use ($town) {
                    $section->setRelation('town', $town);
                    $section->setRelation('items', $section->listingItems());
                });
            }
        );
    }

    public static function cacheKey(Town $town): string
    {
        return "town-xplore:{$town->id}";
    }
}
