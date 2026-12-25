<?php

namespace App\Http\Controllers;

use App\Models\ActivityType;
use App\Models\Facility;
use App\Models\LightsContest;
use App\Models\Town;
use App\Models\Trail;
use App\Models\TrailNetwork;
use App\Support\AppClient;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Jenssegers\Agent\Agent;

class TrailController extends Controller
{
    /**
     * Show homepage with featured trails
     */
    public function home()
    {
        $mediaWith = ['trailMedia' => function ($q) {
            $q->where('media_type', 'photo')
                ->where(function ($q2) {
                    $q2->where('is_featured', true)->orWhere('sort_order', 0);
                });
        }];

        // Per location type: up to 3, prioritising featured then filling with active non-featured
        $featuredTrails = collect();

        foreach (['trail', 'fishing_lake'] as $type) {
            $featured = Trail::where('location_type', $type)
                ->where('is_featured', true)
                ->where('status', 'active')
                ->with($mediaWith)
                ->take(setting('featured_trail_count'))
                ->get();

            $needed = 3 - $featured->count();

            if ($needed > 0) {
                $fillerIds = $featured->pluck('id')->all();
                $filler = Trail::where('location_type', $type)
                    ->where('status', 'active')
                    ->whereNotIn('id', $fillerIds)
                    ->with($mediaWith)
                    ->take($needed)
                    ->get();
                $featured = $featured->merge($filler);
            }

            $featuredTrails = $featuredTrails->merge($featured);
        }

        /**
         * Newest first, so visitors (and the app, via /api/trails?sort=newest)
         * notice fresh content. Ordered by id as a tiebreak because bulk entry
         * sessions land several rows in the same second.
         */
        $recentTrails = Trail::whereIn('status', ['active', 'seasonal'])
            ->whereDoesntHave('trailNetwork', fn ($q) => $q->where('is_active', false))
            ->with($mediaWith + ['town'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->take(setting('recent_trail_count'))
            ->get();

        $stats = [
            'total_trails' => Trail::count(),
            'total_distance' => Trail::sum('distance_km'),
            'total_elevation' => Trail::sum('elevation_gain_m'),
            'locations_count' => Trail::distinct('location')->count('location'),
        ];

        $activities = ActivityType::where('is_active', true)
            ->orderBy('name')
            ->get();

        $mapboxToken = config('services.mapbox.access_token');

        $towns = Town::active()->ordered()->get();

        $xploreTowns = $towns->filter(fn (Town $town) => $town->hasBrandedPage())->values();

        $contests = $this->homeContests();

        $activityTiles = $this->homeActivityTiles();

        return view('home', compact('featuredTrails', 'recentTrails', 'stats', 'activities', 'mapboxToken', 'towns', 'xploreTowns', 'contests', 'activityTiles'));
    }

    /**
     * The activity tiles in the home page hero. Similar activities share one main
     * tile, followed by every other activity with open trails. Activities with
     * nothing to show are left out, so no tile opens an empty page.
     *
     * @return list<array{label: string, icon: string, image: ?string, url: string}>
     */
    private function homeActivityTiles(): array
    {
        $available = ActivityType::where('is_active', true)
            ->whereHas('trails', fn (Builder $query) => $query
                ->where('location_type', 'trail')
                ->where('status', 'active')
                ->whereDoesntHave('trailNetwork', fn (Builder $network) => $network->where('is_active', false)))
            ->orderBy('name')
            ->get();

        $hasSkiNetworks = TrailNetwork::active()->whereIn('type', ['nordic_skiing', 'downhill_skiing'])->exists();
        $hasLakes = Trail::where('location_type', 'fishing_lake')->where('status', 'active')->exists();

        $tile = fn (string $label, string $icon, string $url, ?string $image = null): array => compact('label', 'icon', 'image', 'url');

        $mainTiles = array_filter([
            $tile('Hiking', '🥾', route('trails.index')),
            $available->contains('slug', 'mountain-biking') ? $tile('Biking', '🚵', route('trails.index', ['activity' => 'mountain-biking'])) : null,
            $hasSkiNetworks ? $tile('Skiing', '⛷️', route('trail-networks.index', ['type' => 'ski'])) : null,
            $hasLakes ? $tile('Fishing', '🎣', route('fishing-lakes.index')) : null,
        ]);

        $coveredByMainTiles = ['hiking', 'mountain-biking', 'cross-country-skiing', 'downhill-skiing', 'back-country-skiing', 'fishing', 'ice-fishing'];

        // /trails opens on Summer, so winter activities have to ask for their season.
        $otherTiles = $available->whereNotIn('slug', $coveredByMainTiles)
            ->map(fn (ActivityType $activity) => $tile(
                $activity->name,
                $activity->icon,
                route('trails.index', array_filter([
                    'activity' => $activity->slug,
                    'season' => $activity->season_applicable === 'winter' ? 'winter' : null,
                ])),
                $activity->icon_image ? Storage::url($activity->icon_image) : null,
            ))
            ->all();

        return [...array_values($mainTiles), ...array_values($otherTiles)];
    }

    /**
     * The Christmas contests to promote on the home page, with their active
     * entries and photos. Hidden a month after voting closes so last year's
     * contests don't linger.
     *
     * @return Collection<int, LightsContest>
     */
    private function homeContests(): Collection
    {
        return collect(LightsContest::types())
            ->map(fn (string $type) => LightsContest::current($type))
            ->filter(fn (?LightsContest $contest) => $contest?->voting_ends_at?->gte(now()->subDays(30)))
            ->each(fn (LightsContest $contest) => $contest->load(['entries' => fn ($query) => $query->active()->with('photos')]))
            ->values();
    }

    /**
     * Display hiking trails listing page
     */
    public function index(Request $request)
    {
        // Trails filter by Summer / Winter tabs like the lakes page. Summer is the default, also
        // for unknown values such as old ?season=spring links.
        $season = array_key_exists((string) $request->season, Trail::getFishingSeasons()) ? $request->season : 'summer';

        $hikingTrails = $this->buildListingQuery($request, filterBySeason: false)
            ->where('location_type', 'trail')
            ->hikeableInSeason($season)
            ->orderBy('is_featured', 'desc')
            ->orderBy('name')
            ->paginate(setting('trails_per_page'), ['*'], 'hiking_page');

        $activities = ActivityType::where('is_active', true)
            ->orderBy('name')
            ->get();

        $towns = Town::active()->ordered()->get();

        if ($request->ajax_type === 'hiking') {
            return response()->json([
                'html' => view('trails._cards', ['trails' => $hikingTrails, 'type' => 'hiking'])->render(),
                'has_more' => $hikingTrails->hasMorePages(),
                'next_page' => $hikingTrails->currentPage() + 1,
                // The Summer / Winter tabs swap the list in place and need the new totals.
                'total' => $hikingTrails->total(),
                'count' => $hikingTrails->count(),
            ]);
        }

        $selectedActivity = $activities->firstWhere('slug', $request->activity);

        return view('trails.index', compact('hikingTrails', 'activities', 'towns', 'season', 'selectedActivity'));
    }

    /**
     * Display fishing lakes listing page
     */
    public function fishingLakes(Request $request)
    {
        // Lakes filter by Summer / Winter with the map's rule. Summer is the default, also for
        // unknown values such as old ?season=spring links.
        $season = array_key_exists((string) $request->season, Trail::getFishingSeasons()) ? $request->season : 'summer';

        $fishingLakes = $this->buildListingQuery($request, filterBySeason: false)
            ->where('location_type', 'fishing_lake')
            ->fishableInSeason($season)
            ->with(['activities' => fn ($q) => $q->select('activity_types.id', 'activity_types.slug', 'activity_types.season_applicable')])
            ->orderBy('is_featured', 'desc')
            ->orderBy('name')
            ->paginate(setting('trails_per_page'), ['*'], 'lake_page');

        $activities = ActivityType::where('is_active', true)
            ->orderBy('name')
            ->get();

        $towns = Town::active()->ordered()->get();

        if ($request->ajax_type === 'lakes') {
            return response()->json([
                'html' => view('trails._cards', ['trails' => $fishingLakes, 'type' => 'lakes'])->render(),
                'has_more' => $fishingLakes->hasMorePages(),
                'next_page' => $fishingLakes->currentPage() + 1,
                // The Summer / Winter tabs swap the list in place and need the new totals.
                'total' => $fishingLakes->total(),
                'count' => $fishingLakes->count(),
            ]);
        }

        return view('fishing-lakes.index', compact('fishingLakes', 'activities', 'towns', 'season'));
    }

    /**
     * Build a filtered listing query shared by trail/lake index pages.
     * The lakes page filters seasons its own way, so it turns off the best_seasons filter.
     */
    private function buildListingQuery(Request $request, bool $filterBySeason = true): Builder
    {
        $query = Trail::query()->where('status', 'active')
            ->whereDoesntHave('trailNetwork', function ($q) {
                $q->where('is_active', false);
            });

        if ($request->town) {
            $query->inTown($request->town);
        }

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                    ->orWhere('description', 'like', "%{$request->search}%")
                    ->orWhere('location', 'like', "%{$request->search}%");
            });
        }

        if ($request->difficulty) {
            $query->whereRaw('ROUND(difficulty_level) = ?', [(int) $request->difficulty]);
        }

        if ($request->distance) {
            switch ($request->distance) {
                case '0-5':
                    $query->where('distance_km', '<=', 5);
                    break;
                case '5-10':
                    $query->whereBetween('distance_km', [5, 10]);
                    break;
                case '10-20':
                    $query->whereBetween('distance_km', [10, 20]);
                    break;
                case '20+':
                    $query->where('distance_km', '>', 20);
                    break;
            }
        }

        if ($request->activity) {
            $query->whereHas('activities', function ($q) use ($request) {
                $q->where('slug', $request->activity);
            });
        }

        if ($filterBySeason && $request->season) {
            $query->whereJsonContains('best_seasons', ucfirst($request->season));
        }

        return $query->with(['trailMedia' => function ($q) {
            $q->where('media_type', 'photo')
                ->where(function ($q2) {
                    $q2->where('is_featured', true)->orWhere('sort_order', 0);
                });
        }]);
    }

    /**
     * Show trail detail page.
     *
     * Browsers use the readable /trails/{slug} URL; the native apps keep the
     * numeric /trails/{id} URL their WebViews depend on. Each side is redirected
     * to its own form, keeping any query string (e.g. ?from=map).
     */
    public function show(Request $request, string $key): View|RedirectResponse|Response
    {
        $isNumericKey = ctype_digit($key);

        $trail = Trail::with([
            'media',
            'features.media',
            'highlights.media',
            'trailNetwork',
        ])->where($isNumericKey ? 'id' : 'slug', $key)->firstOrFail();

        $isApp = AppClient::isApp($request);

        if ($isNumericKey && ! $isApp && $trail->slug) {
            return $this->redirectPreservingQuery($request, $trail->canonicalUrl(), 301);
        }

        if (! $isNumericKey && $isApp) {
            return $this->redirectPreservingQuery($request, $trail->idUrl(), 302);
        }

        if ($trail->status === 'closed') {
            return $this->closedTrailResponse($trail);
        }

        if ($trail->trailNetwork && ! $trail->trailNetwork->is_active) {
            abort(404);
        }

        // Increment view count
        $trail->increment('view_count');
        $this->recordVisit($trail);

        // Get only general trail media (excludes feature-linked media)
        $generalMedia = $trail->generalMedia;

        $mapboxToken = config('services.mapbox.access_token');

        return view('trails.show', compact('trail', 'generalMedia', 'mapboxToken'));
    }

    /**
     * A closed trail answers 410 Gone so search engines drop it quickly, while
     * visitors on an old link are pointed at open trails nearby.
     */
    private function closedTrailResponse(Trail $trail): Response
    {
        $isFishingLake = $trail->isFishingLake();

        $suggestions = Trail::query()
            ->active()
            ->where('location_type', $trail->location_type)
            ->where('id', '!=', $trail->id)
            ->whereDoesntHave('trailNetwork', fn ($q) => $q->where('is_active', false))
            ->when($trail->town_id, fn ($q) => $q->where('town_id', $trail->town_id))
            ->orderByDesc('view_count')
            ->limit(3)
            ->get(['id', 'name', 'slug'])
            ->map(fn (Trail $suggestion) => ['name' => $suggestion->name, 'url' => $suggestion->canonicalUrl()])
            ->all();

        return response()->view('errors.gone', [
            'heading' => $trail->name.' is no longer listed',
            'message' => $isFishingLake
                ? 'This fishing spot has been removed from the map.'
                : 'This trail has been closed or removed from the map.',
            'suggestionsLabel' => $isFishingLake ? 'Other fishing spots nearby' : 'Other trails nearby',
            'suggestions' => $suggestions,
            'browseUrl' => route($isFishingLake ? 'fishing-lakes.index' : 'trails.index'),
            'browseLabel' => $isFishingLake ? 'Browse Fishing Spots' : 'Browse Trails',
        ], 410);
    }

    /**
     * Find a trail by numeric ID or by slug.
     */
    private function findTrailByKey(string $key): ?Trail
    {
        return Trail::query()->where(ctype_digit($key) ? 'id' : 'slug', $key)->first();
    }

    private function redirectPreservingQuery(Request $request, string $url, int $status): RedirectResponse
    {
        $query = $request->getQueryString();

        return redirect()->to($query ? $url.'?'.$query : $url, $status);
    }

    private function recordVisit(Trail $trail): void
    {
        $agent = new Agent;

        $deviceType = match (true) {
            $agent->isTablet() => 'tablet',
            $agent->isMobile() => 'mobile',
            $agent->isDesktop() => 'desktop',
            default => 'other',
        };

        $trail->visits()->create([
            'user_id' => auth()->id(),
            'device_type' => $deviceType,
            'platform' => $agent->platform() ?: null,
            'browser' => $agent->browser() ?: null,
            'ip_address' => request()->ip(),
        ]);
    }

    /**
     * Show map page
     */
    public function map(Request $request): View|RedirectResponse
    {
        $trailKey = is_string($request->query('trail')) ? $request->query('trail') : '';
        $focusTrail = $trailKey !== '' ? $this->findTrailByKey($trailKey) : null;

        // Browsers get the readable ?trail={slug}; the apps open /map?trail={id}
        // in their native map, so their numeric links are left alone.
        if ($focusTrail && $focusTrail->slug && ctype_digit($trailKey) && ! AppClient::isApp($request)) {
            return redirect()->to(
                route('map', array_merge($request->query(), ['trail' => $focusTrail->slug])),
                301
            );
        }

        // Fetch all active activities for the filters
        $activities = ActivityType::where('is_active', true)
            ->orderBy('name')
            ->get();

        $mapboxToken = config('services.mapbox.access_token');

        // Resolve the focus coordinates server-side so the map can be
        // initialized already centered, avoiding a flash of the default view.
        $focusCoordinates = null;

        // Arriving from a town landing page centres on that town.
        if ($townSlug = $request->query('town')) {
            if ($town = Town::active()->firstWhere('slug', $townSlug)) {
                $focusCoordinates = [(float) $town->latitude, (float) $town->longitude];
            }
        }

        if ($focusTrail && is_array($focusTrail->start_coordinates) && count($focusTrail->start_coordinates) === 2) {
            $focusCoordinates = [
                (float) $focusTrail->start_coordinates[0],
                (float) $focusTrail->start_coordinates[1],
            ];
        }

        // Open on the season the linked trail or lake shows under, so a winter-only one
        // (e.g. ice fishing) is on the map rather than hidden by the default Summer tab.
        $initialSeason = $focusTrail?->mapSeason() ?? 'summer';

        // Drives the municipality legend and the Town section of All Filters.
        $towns = Town::active()->ordered()->get();

        $freeFacilityId = $this->freeFacilityId($request);

        // Towns whose branding the navigation takes on while the map is on them.
        $xploreTowns = $towns->filter(fn (Town $town) => $town->hasBrandedPage())->values();
        $navTown = $xploreTowns->firstWhere('slug', $request->query('town'))
            ?? $xploreTowns->firstWhere('landing_path', $request->query('from'));
        $xploreNavItems = $xploreTowns->mapWithKeys(fn (Town $town) => [$town->id => TownLandingController::navItemsFor($town)]);

        return view('map', compact('activities', 'mapboxToken', 'focusCoordinates', 'towns', 'initialSeason', 'freeFacilityId', 'xploreTowns', 'navTown', 'xploreNavItems'));
    }

    /**
     * The facility a visitor opened from a free town's branded page
     * (/map?facility={id}&from={landing_path}), which skips the Pro sign-up.
     * Null unless the facility really belongs to that town.
     */
    private function freeFacilityId(Request $request): ?int
    {
        $from = $request->query('from');
        $facilityId = $request->query('facility');

        if (! is_string($from) || ! is_string($facilityId) || ! ctype_digit($facilityId)) {
            return null;
        }

        $town = Town::active()->firstWhere('landing_path', $from);

        return $town?->givesFreeFacilities()
            ? Facility::active()->inTown($town)->whereKey($facilityId)->value('id')
            : null;
    }

    /**
     * Show Mapbox test map page
     */
    public function mapV2()
    {
        $activities = ActivityType::where('is_active', true)
            ->orderBy('name')
            ->get();

        $mapboxToken = config('services.mapbox.access_token');

        return view('map-v2', compact('activities', 'mapboxToken'));
    }

    /**
     * API endpoint for trail data
     */
    public function apiHikingTrails(Request $request)
    {
        return $this->apiIndex($request, 'trail');
    }

    public function apiFishingLakes(Request $request)
    {
        return $this->apiIndex($request, 'fishing_lake');
    }

    public function apiIndex(Request $request, ?string $locationType = null)
    {
        $season = $request->get('season');

        $query = Trail::with([
            'media' => function ($query) {
                $query->where('media_type', 'photo')->orderBy('sort_order');
            },
            'features.media',
            'generalMedia',
            'activities' => function ($q) {
                $q->where('is_active', true);
            },
            'seasonalData',
            'trailNetwork',
            'town:id,name,slug,color,province_code',
        ]);

        if ($locationType) {
            $query->where('location_type', $locationType);
        }

        // Include active/seasonal trails + always-visible network trails
        $alwaysVisibleNetworkIds = TrailNetwork::where('is_always_visible', true)->where('is_active', true)->pluck('id');
        $query->where(function ($q) use ($alwaysVisibleNetworkIds) {
            $q->whereIn('status', ['active', 'seasonal']);
            if ($alwaysVisibleNetworkIds->isNotEmpty()) {
                $q->orWhereIn('trail_network_id', $alwaysVisibleNetworkIds);
            }
        });

        // Filter by season when provided — fishing lakes and trails with no assigned
        // activity are always included regardless of season, since they aren't tied
        // to any season-specific activity in the first place.
        if ($season) {
            $query->where(function ($q) use ($season) {
                $q->where('location_type', 'fishing_lake')
                    ->orWhereDoesntHave('activities')
                    ->orWhereHas('activities', function ($q2) use ($season) {
                        $q2->where(function ($q3) use ($season) {
                            $q3->where('season_applicable', $season)
                                ->orWhere('season_applicable', 'both');
                        })->where('is_active', true);
                    });
            });
        }

        // Restrict to a single town's landing-page catchment
        if ($request->town) {
            $query->inTown($request->town);
        }

        // Apply difficulty filter
        if ($request->difficulty) {
            $query->whereRaw('ROUND(difficulty_level) = ?', [(int) $request->difficulty]);
        }

        // Apply distance filter
        if ($request->distance) {
            switch ($request->distance) {
                case 'short':
                case '0-5':
                    $query->where('distance_km', '<', 5);
                    break;
                case 'medium':
                case '5-10':
                    $query->whereBetween('distance_km', [5, 10]);
                    break;
                case '10-20':
                    $query->whereBetween('distance_km', [10, 20]);
                    break;
                case 'long':
                case '20+':
                    $query->where('distance_km', '>', 20);
                    break;
            }
        }

        /**
         * Freshness controls for clients that want to surface new content -
         * the homepage row and the mobile app. Both are opt-in: without them
         * the response ordering is exactly what it has always been.
         */
        if ($since = $request->query('since')) {
            /**
             * An unencoded "+" in an ISO 8601 offset arrives as a space, so
             * "2026-08-27T06:40:56+00:00" becomes "...06:40:56 00:00" and will
             * not parse. Naive clients concatenate the string straight into a
             * URL, so repair it rather than rejecting a reasonable request.
             */
            $normalised = preg_replace('/ (\d{2}:\d{2})$/', '+$1', $since);

            try {
                $query->where('created_at', '>=', Carbon::parse($normalised));
            } catch (\Throwable) {
                /**
                 * Fail loudly. Silently dropping the filter would hand back the
                 * entire catalogue to a client that believes it asked for a
                 * slice - the worst possible outcome for a sync.
                 */
                return response()->json([
                    'message' => 'The "since" parameter must be a valid ISO 8601 date.',
                    'errors' => ['since' => ['Could not parse ['.$since.'].']],
                ], 422);
            }
        }

        if ($request->query('sort') === 'newest') {
            $query->orderByDesc('created_at')->orderByDesc('id');
        }

        $trails = $query->get()->map(function ($trail) {
            // Normalize coordinates to ensure they're [lat, lng] format
            $startCoords = $trail->start_coordinates;
            if (is_array($startCoords) && count($startCoords) === 2) {
                $coordinates = [
                    (float) $startCoords[0],
                    (float) $startCoords[1],
                ];
            } else {
                $coordinates = null;
            }

            // Normalize route coordinates
            $routeCoords = null;
            if ($trail->route_coordinates && is_array($trail->route_coordinates)) {
                $routeCoords = array_map(function ($coord) {
                    if (is_array($coord) && count($coord) >= 2) {
                        return [(float) $coord[0], (float) $coord[1]];
                    }

                    return null;
                }, $trail->route_coordinates);
                // Remove any null values
                $routeCoords = array_filter($routeCoords);
                $routeCoords = array_values($routeCoords); // Re-index array
            }

            // Get featured photo (only photos) or fallback to first photo
            $featuredMedia = $trail->media->where('is_featured', true)->where('media_type', 'photo')->first();
            if (! $featuredMedia) {
                $featuredMedia = $trail->media->where('media_type', 'photo')->first();
            }

            // Get all photos from trail_media (eager-loaded)
            $photos = $trail->generalMedia
                ->where('media_type', 'photo')
                ->map(function ($media) {
                    return [
                        'id' => $media->id,
                        'url' => Storage::url($media->storage_path),
                        'caption' => $media->caption,
                        'is_featured' => $media->is_featured,
                    ];
                })->values();

            // Trail-level videos (not tied to a specific feature/highlight).
            $videos = $trail->generalMedia
                ->filter(fn ($m) => in_array($m->media_type, ['video', 'video_url']))
                ->map(function ($media) {
                    return [
                        'id' => $media->id,
                        'media_type' => $media->media_type,
                        'url' => $media->media_type === 'video_url'
                            ? $media->video_url
                            : Storage::url($media->storage_path),
                        'video_url' => $media->video_url,
                        'thumbnail_url' => $media->thumbnail_url,
                        'embed_url' => $media->embed_url,
                        'caption' => $media->caption,
                        'is_featured' => $media->is_featured,
                        'video_provider' => $media->video_provider,
                    ];
                })->values();

            // Map activities to the format expected by frontend
            $activities = $trail->activities->map(function ($activity) {
                return [
                    'type' => $activity->slug,
                    'name' => $activity->name,
                    'icon' => $activity->icon,
                    'icon_image_url' => $activity->icon_image ? asset('storage/'.$activity->icon_image) : null,
                    'color' => $activity->color,
                ];
            });

            // Map features/highlights with their media
            $highlights = $trail->features->map(function ($feature) {
                // Normalize feature coordinates
                $featureCoords = null;
                if (is_array($feature->coordinates) && count($feature->coordinates) >= 2
                    && isset($feature->coordinates[0], $feature->coordinates[1])) {
                    $featureCoords = [
                        (float) $feature->coordinates[0],
                        (float) $feature->coordinates[1],
                    ];
                }

                // Get primary media from the eager-loaded collection.
                // is_primary lives on the trail_feature_media pivot, not the media row itself.
                $primaryMedia = $feature->media->first(fn ($media) => $media->pivot->is_primary);

                // Fall back to the first photo so the highlight still has a hero image
                // even if nothing has been explicitly marked as featured.
                if (! $primaryMedia) {
                    $primaryMedia = $feature->media->firstWhere('media_type', 'photo');
                }

                // Map ALL media items for this feature
                $allMedia = $feature->media->map(function ($media) {
                    $mediaData = [
                        'id' => $media->id,
                        'media_type' => $media->media_type,
                        'caption' => $media->caption,
                        'is_primary' => (bool) $media->pivot->is_primary,
                    ];

                    // Handle different media types
                    if ($media->media_type === 'photo') {
                        $mediaData['url'] = Storage::url($media->storage_path);
                    } elseif ($media->media_type === 'video_url') {
                        $mediaData['video_url'] = $media->video_url;
                        $mediaData['url'] = $media->video_url;
                    } elseif ($media->media_type === 'video') {
                        $mediaData['url'] = Storage::url($media->storage_path);
                        $mediaData['video_url'] = Storage::url($media->storage_path);
                    }

                    return $mediaData;
                });

                return [
                    'id' => $feature->id,
                    'name' => $feature->name,
                    'description' => $feature->description,
                    'type' => $feature->feature_type,
                    'feature_type' => $feature->feature_type,
                    'coordinates' => $featureCoords,
                    'photo_url' => $primaryMedia ? Storage::url($primaryMedia->storage_path) : null,
                    'media' => $allMedia,
                    'media_count' => $feature->media_count ?? 0,
                    'icon' => $feature->icon,
                    'icon_image_url' => $feature->icon_image_url,
                    'color' => $feature->color,
                ];
            });

            return [
                'id' => $trail->id,
                'name' => $trail->name,
                'slug' => $trail->slug,
                'description' => $trail->description ? Str::limit(strip_tags($trail->description), 150) : null,
                'location' => $trail->location ?: $trail->town?->full_name,
                'location_type' => $trail->location_type,
                'coordinates' => $coordinates,
                'difficulty' => $trail->difficulty_level,
                'distance' => $trail->distance_km,
                'elevation_gain' => $trail->elevation_gain_m,
                'estimated_time' => $trail->estimated_time_hours,
                'trail_type' => $trail->trail_type,
                'trail_network_id' => $trail->trail_network_id,
                'status' => $trail->status,
                'route_coordinates' => $routeCoords,
                'icon' => $trail->icon,
                'icon_image_url' => $trail->icon_image ? asset('storage/'.$trail->icon_image) : null,
                'preview_photo' => $featuredMedia ? Storage::url($featuredMedia->storage_path) : null,
                'photos' => $photos,
                'videos' => $videos,
                'highlights' => $highlights,
                'activities' => $activities,
                'fishing_location' => $trail->fishing_location,
                'fishing_distance_from_town' => $trail->fishing_distance_from_town,
                'fish_species' => $trail->fish_species,
                'best_fishing_season' => $trail->best_fishing_season,
                'best_fishing_time' => $trail->best_fishing_time,
                'view_count' => $trail->view_count,
                'town_id' => $trail->town_id,
                'town' => $trail->town ? [
                    'id' => $trail->town->id,
                    'name' => $trail->town->name,
                    'slug' => $trail->town->slug,
                    'color' => $trail->town->colorOrDefault(),
                ] : null,
                'created_at' => $trail->created_at?->toIso8601String(),
            ];
        });

        return response()->json($trails);
    }

    /**
     * Get icon for feature type
     */
    private function getFeatureIcon($featureType)
    {
        $icons = [
            'waterfall' => '💧',
            'viewpoint' => '👁️',
            'wildlife' => '🦌',
            'bridge' => '🌉',
            'summit' => '⛰️',
            'lake' => '🏞️',
            'forest' => '🌲',
            'parking' => '🅿️',
            'restroom' => '🚻',
            'picnic' => '🍽️',
            'camping' => '⛺',
            'shelter' => '🏠',
            'other' => '📍',
        ];

        return $icons[$featureType] ?? '📍';
    }

    /**
     * Get color for feature type
     */
    private function getFeatureColor($featureType)
    {
        $colors = [
            'waterfall' => '#3B82F6',
            'viewpoint' => '#8B5CF6',
            'wildlife' => '#84CC16',
            'bridge' => '#F59E0B',
            'summit' => '#10B981',
            'lake' => '#06B6D4',
            'forest' => '#059669',
            'parking' => '#8B5CF6',
            'restroom' => '#EC4899',
            'picnic' => '#F97316',
            'camping' => '#EF4444',
            'shelter' => '#6B7280',
            'other' => '#6B7280',
        ];

        return $colors[$featureType] ?? '#6B7280';
    }

    /**
     * Get current season based on month
     */
    private function getCurrentSeason()
    {
        $month = now()->month;

        if ($month >= 3 && $month <= 5) {
            return 'spring';
        }
        if ($month >= 6 && $month <= 8) {
            return 'summer';
        }
        if ($month >= 9 && $month <= 11) {
            return 'fall';
        }

        return 'winter';
    }

    /**
     * API endpoint for single trail
     */
    public function apiShow($id)
    {
        $trail = Trail::findOrFail($id);

        return response()->json([
            'id' => $trail->id,
            'name' => $trail->name,
            'slug' => $trail->slug,
            'icon' => $trail->icon,
            'icon_image_url' => $trail->icon_image_url,
            'description' => $trail->description,
            'location' => $trail->location ?: $trail->town?->full_name,
            'start_coordinates' => $trail->start_coordinates,
            'end_coordinates' => $trail->end_coordinates,
            'route_coordinates' => $trail->route_coordinates,
            'difficulty_level' => $trail->difficulty_level,
            'distance_km' => $trail->distance_km,
            'elevation_gain_m' => $trail->elevation_gain_m,
            'estimated_time_hours' => $trail->estimated_time_hours,
            'trail_type' => $trail->trail_type,
            'status' => $trail->status,
            'best_seasons' => $trail->best_seasons,
            'directions' => $trail->directions,
            'parking_info' => $trail->parking_info,
            'safety_notes' => $trail->safety_notes,
            'features' => [], // Will be populated when features are added
            'photos' => [], // Will be populated when photos are added
            'highlights' => $trail->highlights->map(function ($h) {
                return [
                    'id' => $h->id,
                    'name' => $h->name,
                    'description' => $h->description,
                    'type' => $h->type,
                    'coordinates' => $h->coordinates,
                    'icon' => $h->display_icon,
                    'color' => $h->color,
                ];
            }),
        ]);
    }
}
