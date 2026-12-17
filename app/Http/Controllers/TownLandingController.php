<?php

namespace App\Http\Controllers;

use App\Models\Town;
use App\Models\TownSection;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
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

    /**
     * What the town's header links to, in page order: its sections, then Tours
     * and Facilities when it has any.
     *
     * @param  iterable<int, TownSection>  $sections
     * @return SupportCollection<int, object{anchor: string, title: string, icon: ?string}>
     */
    public static function navItems(iterable $sections, bool $hasTours, bool $hasFacilities): SupportCollection
    {
        $items = collect($sections)->map(fn (TownSection $section) => (object) ['anchor' => $section->anchor, 'title' => $section->title, 'icon' => $section->icon])->values();

        if ($hasTours) {
            $items->push((object) ['anchor' => 'tours', 'title' => 'Tours', 'icon' => 'fas fa-route']);
        }

        if ($hasFacilities) {
            $items->push((object) ['anchor' => 'facilities', 'title' => 'Facilities', 'icon' => 'fas fa-circle-info']);
        }

        return $items;
    }

    /**
     * The header links for a town's page, for showing its header elsewhere (the map).
     *
     * @return SupportCollection<int, object{anchor: string, title: string, icon: ?string}>
     */
    public static function navItemsFor(Town $town): SupportCollection
    {
        return self::navItems(
            self::sectionsFor($town),
            $town->tours()->active()->tours()->exists(),
            $town->facilities()->active()->exists(),
        );
    }

    public static function cacheKey(Town $town): string
    {
        return "town-xplore:{$town->id}";
    }
}
