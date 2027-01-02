<?php

use App\Http\Controllers\Api\AppleNotificationController;
use App\Http\Controllers\Api\AppTokenController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BillingController;
use App\Http\Controllers\Api\EntitlementController;
use App\Http\Controllers\Api\EventImportController;
use App\Http\Controllers\Api\FavoriteTrailController;
use App\Http\Controllers\Api\LegalController;
use App\Http\Controllers\Api\ReviewPromptEventController;
use App\Http\Controllers\Api\TownXploreController;
use App\Http\Controllers\Api\TrailPhotoController;
use App\Http\Controllers\TrailController;
use App\Http\Controllers\TrailNetworkController;
use App\Http\Middleware\VerifyAppKey;
use App\Models\ActivityType;
use App\Models\Business;
use App\Models\Event;
use App\Models\EventDay;
use App\Models\Facility;
use App\Models\Tour;
use App\Models\Town;
use App\Models\TrailNetwork;
use App\Services\RouteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;

/**
 * Decode a Google-encoded polyline string into [[lng, lat], ...] pairs (Mapbox-ready).
 * ORS returns encoded polyline with 1e5 precision by default.
 *
 * Guarded with function_exists so `route:cache` (which loads the route files)
 * does not fatal with "Cannot redeclare decodePolyline()".
 */
if (! function_exists('decodePolyline')) {
    function decodePolyline(string $encoded): array
    {
        $index = 0;
        $lat = 0;
        $lng = 0;
        $coordinates = [];
        $len = strlen($encoded);

        while ($index < $len) {
            $shift = 0;
            $result = 0;
            do {
                $b = ord($encoded[$index++]) - 63;
                $result |= ($b & 0x1F) << $shift;
                $shift += 5;
            } while ($b >= 0x20);
            $lat += ($result & 1) ? ~($result >> 1) : ($result >> 1);

            $shift = 0;
            $result = 0;
            do {
                $b = ord($encoded[$index++]) - 63;
                $result |= ($b & 0x1F) << $shift;
                $shift += 5;
            } while ($b >= 0x20);
            $lng += ($result & 1) ? ~($result >> 1) : ($result >> 1);

            $coordinates[] = [round($lng / 1e5, 6), round($lat / 1e5, 6)];
        }

        return $coordinates;
    }
}

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

/*
 * App-token issuance — exempt from VerifyAppKey (this IS the bootstrap step).
 * Rate-limited tightly: a genuine install only needs one token; high volume = abuse.
 */
Route::post('/auth/app-token', [AppTokenController::class, 'issue'])
    ->withoutMiddleware(VerifyAppKey::class)
    ->middleware('throttle:10,60');

/*
 * Event import — receives scraped events pushed from a trusted machine
 * (see `events:scrape --push`). Authenticated by its own bearer token
 * (EVENTS_IMPORT_TOKEN), so the app-key middleware is excluded.
 */
Route::post('/events/import', [EventImportController::class, 'store'])
    ->withoutMiddleware(VerifyAppKey::class)
    ->middleware('throttle:10,60');

/*
 * XploreSmithers Android app — auth, entitlements & Play billing.
 * Contract: see "Laravel Backend — Auth & Subscription API Spec".
 */
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:300,1');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:300,1');
    Route::post('/google', [AuthController::class, 'googleSignIn'])->middleware('throttle:300,1');
    Route::post('/apple', [AuthController::class, 'appleSignIn'])->middleware('throttle:300,1');
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:300,1');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:300,1');
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
});

Route::get('/legal/current', [LegalController::class, 'current'])->middleware('throttle:300,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::put('/me', [AuthController::class, 'updateProfile']);
    Route::post('/me/avatar', [AuthController::class, 'updateAvatar']);
    Route::put('/me/password', [AuthController::class, 'updatePassword']);
    Route::delete('/me', [AuthController::class, 'deleteAccount']);
    Route::get('/me/entitlements', [EntitlementController::class, 'show']);
    Route::get('/me/favorites', [FavoriteTrailController::class, 'index']);
    Route::put('/me/favorites/{trailId}', [FavoriteTrailController::class, 'store'])->whereNumber('trailId');
    Route::delete('/me/favorites/{trailId}', [FavoriteTrailController::class, 'destroy'])->whereNumber('trailId');
    Route::get('/legal/status', [LegalController::class, 'status']);
    Route::post('/legal/accept', [LegalController::class, 'accept']);

    // Phase B (deferred) — wiring in place, Google verification stubbed.
    Route::post('/billing/verify-purchase', [BillingController::class, 'verifyPurchase'])
        ->middleware('throttle:300,1');
    Route::post('/billing/ios-trial-refusal', [BillingController::class, 'iosTrialRefusal'])
        ->middleware('throttle:60,1');
});

// Google Real-Time Developer Notifications (Pub/Sub push) — public, secret-gated.
// VerifyAppKey must be excluded: Google Pub/Sub sends no X-App-Key header, so
// with the middleware applied every push is rejected before the handler runs.
Route::post('/billing/rtdn', [BillingController::class, 'rtdn'])
    ->withoutMiddleware(VerifyAppKey::class);

// Apple App Store Server Notifications (V2). Public, exempt from VerifyAppKey
// (Apple sends no X-App-Key); the payload is a signed JWS from Apple.
Route::post('/billing/apple/notifications', [AppleNotificationController::class, 'handle'])
    ->withoutMiddleware(VerifyAppKey::class);

// Public routes — called by both the website JS map and the Android app.
// VerifyAppKey is excluded: the website map JS never sends X-App-Key.
// Per-IP throttle: generous enough for the web map's burst of fetches on load,
// low enough to stop scripted scraping of the whole content surface.
Route::withoutMiddleware(VerifyAppKey::class)->middleware('throttle:public-api')->group(function () {
    // Community trail photo submission — rate-limited, gated by reCAPTCHA + admin moderation.
    Route::post('/trail-photos', [TrailPhotoController::class, 'store'])
        ->middleware('throttle:5,60');

    // Public list of approved photos for a trail (powers the carousel on the trail details page).
    Route::get('/trail-photos', [TrailPhotoController::class, 'index']);

    // Review prompt telemetry — a fire-and-forget beacon from the popup, sent by
    // both the website and the apps' WebViews, so it must not require X-App-Key.
    Route::post('/review-prompt/event', [ReviewPromptEventController::class, 'store'])
        ->middleware('throttle:20,1');

    // Map data — trails
    Route::get('/trails', [TrailController::class, 'apiIndex']);
    Route::get('/hiking-trails', [TrailController::class, 'apiHikingTrails']);
    Route::get('/fishing-lakes', [TrailController::class, 'apiFishingLakes']);
    Route::get('/trails/{trail}', [TrailController::class, 'apiShow']);
    Route::get('/highlights', [TrailNetworkController::class, 'trailHighlights']);

    // Trail Networks
    Route::get('/trail-networks', function () {
        $town = request('town');

        // Networks have no town of their own, so they follow the town of their trails.
        $networks = TrailNetwork::where('is_active', true)
            ->with(['trails' => function ($q) use ($town) {
                $q->select('id', 'trail_network_id', 'town_id', 'name', 'difficulty_level', 'distance_km', 'status')
                    ->whereIn('status', ['active', 'seasonal'])
                    ->when($town, fn ($q) => $q->inTown($town))
                    ->orderBy('difficulty_level');
            }])
            ->get()
            ->filter(fn ($n) => $n->trails->isNotEmpty())
            ->values()
            ->map(fn ($network) => [
                'id' => $network->id,
                'name' => $network->network_name,
                'slug' => $network->slug,
                'type' => $network->type,
                'season' => $network->season,
                'icon' => $network->icon,
                'icon_image_url' => $network->icon_image_url,
                'image' => $network->image ? asset('storage/'.$network->image) : null,
                'description' => $network->description,
                'latitude' => $network->latitude ? (float) $network->latitude : null,
                'longitude' => $network->longitude ? (float) $network->longitude : null,
                'website_url' => $network->website_url,
                'town_ids' => $network->trails->pluck('town_id')->filter()->unique()->values(),
                'trail_count' => $network->trails->count(),
                'trails' => $network->trails->map(fn ($t) => [
                    'id' => $t->id,
                    'name' => $t->name,
                    'difficulty' => $t->difficulty_level,
                    'distance' => $t->distance_km,
                ])->values(),
            ]);

        return response()->json($networks);
    });

    // Routing & elevation (used by the website map)
    Route::post('/calculate-route', function (Request $request) {
        $request->validate([
            'start_lat' => 'required|numeric',
            'start_lng' => 'required|numeric',
            'end_lat' => 'required|numeric',
            'end_lng' => 'required|numeric',
        ]);

        $routeService = new RouteService;
        $route = $routeService->calculateRoute(
            $request->start_lat,
            $request->start_lng,
            $request->end_lat,
            $request->end_lng
        );

        if (! $route) {
            Log::error('Route calculation failed for coordinates', $request->only([
                'start_lat', 'start_lng', 'end_lat', 'end_lng',
            ]));

            return response()->json(['error' => 'Unable to calculate route'], 400);
        }

        return response()->json($route);
    })->middleware('throttle:ors');

    Route::post('/elevation-profile', function (Request $request) {
        $request->validate([
            'coordinates' => 'required|array',
            'coordinates.*' => 'required|array|min:2',
        ]);

        $routeService = new RouteService;
        $elevation = $routeService->getElevationProfile($request->coordinates);

        if (! $elevation) {
            return response()->json(['error' => 'Unable to get elevation profile'], 400);
        }

        return response()->json($elevation);
    })->middleware('throttle:ors');

    // Facilities
    Route::get('/facilities', function () {
        $facilities = Facility::where('is_active', true)
            ->whereNull('trail_network_id')
            ->when(request('town'), fn ($q, $town) => $q->inTown($town))
            ->with(['town', 'media' => function ($query) {
                $query->orderBy('sort_order')->orderBy('created_at');
            }])
            ->get();

        return $facilities->map(function ($facility) {
            return [
                'id' => $facility->id,
                'town_id' => $facility->town_id,
                'free_from_town_page' => $facility->opensFreeFromTownPage(),
                'name' => $facility->name,
                'facility_type' => $facility->facility_type,
                'facility_type_label' => $facility->facility_type_label,
                'description' => $facility->description,
                'latitude' => $facility->latitude,
                'longitude' => $facility->longitude,
                'icon' => $facility->icon,
                'icon_image_url' => $facility->icon_image ? asset('storage/'.$facility->icon_image) : null,
                'media_count' => $facility->media_count,
                'media' => $facility->media->map(function ($media) {
                    // For photos: use file_path directly with asset() like admin blade
                    $photoUrl = $media->file_path ? asset('storage/'.$media->file_path) : ($media->url ?? null);

                    // For videos: use url field directly
                    $videoUrl = $media->url ?? null;

                    return [
                        'id' => $media->id,
                        'media_type' => $media->media_type,
                        'url' => $media->media_type === 'photo' ? $photoUrl : $videoUrl,
                        'thumbnail_url' => $media->media_type === 'photo' ? $photoUrl : $media->thumbnail_url,
                        'embed_url' => $media->embed_url,
                        'caption' => $media->caption,
                        'is_primary' => $media->is_primary,
                        'video_provider' => $media->video_provider,
                    ];
                }),
            ];
        });
    });

    // Tours — public listing for map sidebar
    Route::get('/tours', function () {
        return Tour::active()
            ->tours()
            ->when(request('town'), fn ($q, $town) => $q->inTown($town))
            ->withCount('stops')
            ->with(['stops.trail', 'stops.feature', 'stops.facility'])
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get()
            ->map(function (Tour $tour) {
                $stops = $tour->stops->map(function ($stop) {
                    $lat = null;
                    $lng = null;
                    $name = null;

                    if ($stop->facility) {
                        $lat = $stop->facility->latitude;
                        $lng = $stop->facility->longitude;
                        $name = $stop->facility->name;
                    } elseif ($stop->feature && is_array($stop->feature->coordinates) && count($stop->feature->coordinates) >= 2) {
                        [$lat, $lng] = $stop->feature->coordinates;
                        $name = $stop->feature->name ?? $stop->trail?->name;
                    } elseif ($stop->trail && is_array($stop->trail->start_coordinates) && count($stop->trail->start_coordinates) >= 2) {
                        [$lat, $lng] = $stop->trail->start_coordinates;
                        $name = $stop->trail->name;
                    }

                    if ($lat === null || $lng === null) {
                        return null;
                    }

                    return [
                        'id' => $stop->id,
                        'name' => $stop->stop_label ?: $name,
                        'stop_order' => $stop->stop_order,
                        'lat' => (float) $lat,
                        'lng' => (float) $lng,
                        'trail_id' => $stop->trail_id,
                        'facility_id' => $stop->facility_id,
                    ];
                })->filter()->values();

                return [
                    'id' => $tour->id,
                    'town_id' => $tour->town_id,
                    'title' => $tour->title,
                    'slug' => $tour->slug,
                    'tagline' => $tour->tagline,
                    'tour_type' => $tour->tour_type,
                    'duration_estimate' => $tour->duration_estimate,
                    'difficulty_summary' => $tour->difficulty_summary,
                    'stop_count' => $tour->stops_count,
                    'cover_image_url' => $tour->cover_image_url,
                    'icon' => $tour->tour_icon,
                    'icon_image_url' => $tour->icon_image_url,
                    'stops' => $stops,
                ];
            });
    });

    // Events — upcoming events with stops or a route, for the map sidebar
    Route::get('/events', function () {
        return Event::query()
            ->current()
            ->when(request('town'), fn ($q, $town) => $q->inTown($town))
            ->with('stops', 'days')
            ->orderBy('event_date')
            ->orderBy('event_time')
            ->get()
            ->filter(fn (Event $event) => $event->hasMap())
            ->values()
            ->map(fn (Event $event) => [
                'id' => $event->id,
                'town_id' => $event->town_id,
                'title' => $event->title,
                'slug' => $event->slug,
                'tagline' => $event->tagline,
                'description' => $event->description,
                'route_distance_km' => $event->route_distance_km !== null ? (float) $event->route_distance_km : null,
                'theme' => $event->theme,
                'accent_color' => $event->accentColor(),
                'date_label' => $event->date_range_label,
                'time_label' => $event->time_range_label,
                'schedule' => $event->days->map(fn (EventDay $day) => [
                    'date' => $day->date->toDateString(),
                    'date_label' => $day->date->format('D, M j'),
                    'time_label' => $day->time_range_label,
                    'note' => $day->note,
                ])->values(),
                'venue' => $event->venue,
                'location' => $event->location,
                'cover_image_url' => $event->cover_image_url,
                'icon' => $event->marker_icon,
                'icon_image_url' => $event->icon_image_url,
                'url' => route('local-events.show', $event),
                'map' => $event->toMapPayload(),
            ]);
    });

    // Activity types — drives the map filter's Activities section
    Route::get('/activity-types', function () {
        return ActivityType::where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn ($activity) => [
                'id' => $activity->id,
                'name' => $activity->name,
                'slug' => $activity->slug,
                'icon' => $activity->icon,
                'icon_image_url' => $activity->icon_image ? asset('storage/'.$activity->icon_image) : null,
                'color' => $activity->color,
                'season_applicable' => $activity->season_applicable,
            ]);
    });

    // Towns — drives the map's municipality legend and the Town filter section.
    // The app needs every active town, not just those with trails on screen, so
    // the legend keeps a stable order and the camera has a fallback position.
    Route::get('/towns', function () {
        return Town::active()
            ->ordered()
            ->get()
            ->map(fn ($town) => [
                'id' => $town->id,
                'name' => $town->name,
                'slug' => $town->slug,
                'color' => $town->colorOrDefault(),
                'latitude' => (float) $town->latitude,
                'longitude' => (float) $town->longitude,
                'map_zoom' => (int) $town->map_zoom,
                'radius_km' => (int) $town->radius_km,
                // The town's branded page, which the apps can use as their home screen. Null until it is live.
                'page' => $town->hasBrandedPage() ? [
                    'url' => $town->landingUrl(),
                    'landing_path' => $town->landing_path,
                    'welcome_line' => $town->welcome_line ?: $town->tagline,
                    'logo_url' => $town->logoUrl(),
                    'hero_image_url' => $town->heroImageUrl(),
                    'colors' => $town->brandColors(),
                    'website_url' => $town->website_url,
                ] : null,
            ]);
    });

    // Branded "Xplore [Town]" page: branding + ordered sections, same content as /{landing_path}.
    Route::get('/towns/{town}/xplore', [TownXploreController::class, 'show'])
        ->name('api.towns.xplore');

    // Tour driving route — multi-stop ORS calculation (used by admin compute button)
    Route::post('/tour-route', function (Request $request) {
        $request->validate([
            'waypoints' => 'required|array|min:2',
            'waypoints.*' => 'required|array|min:2',
        ]);

        $apiKey = config('services.openrouteservice.api_key');
        if (empty($apiKey)) {
            return response()->json(['error' => 'Route service not configured'], 503);
        }

        // DB format [lat, lng] → ORS format [lng, lat]
        $coordinates = array_map(
            fn ($wp) => [(float) $wp[1], (float) $wp[0]],
            $request->input('waypoints')
        );

        try {
            $orsResponse = Http::withHeaders([
                'Accept' => 'application/json',
                'Authorization' => $apiKey,
                'Content-Type' => 'application/json; charset=utf-8',
            ])->timeout(15)->post('https://api.openrouteservice.org/v2/directions/driving-car', [
                'coordinates' => $coordinates,
                'instructions' => false,
            ]);

            if (! $orsResponse->successful()) {
                $err = $orsResponse->json('error.message') ?? 'Unable to calculate driving route';

                return response()->json(['error' => $err], 400);
            }

            $data = $orsResponse->json();
            $encodedGeometry = $data['routes'][0]['geometry'] ?? '';
            $totalDistance = ($data['routes'][0]['summary']['distance'] ?? 0) / 1000;

            // Decode Google-format encoded polyline → [[lng, lat], ...] for Mapbox
            $lineCoords = decodePolyline($encodedGeometry);

            return response()->json([
                'coordinates' => $lineCoords,
                'total_km' => round($totalDistance, 1),
            ]);
        } catch (Exception $e) {
            return response()->json(['error' => 'Route calculation failed: '.$e->getMessage()], 500);
        }
    })->middleware('throttle:ors');

    // Businesses
    Route::get('/businesses', function () {
        $type = request('type');

        $businesses = Business::active()
            ->with(['media' => function ($query) {
                $query->orderBy('sort_order')->orderBy('created_at');
            }])
            ->when($type, fn ($q) => $q->where('business_type', $type))
            ->when(request('town'), fn ($q, $town) => $q->inTown($town))
            ->orderBy('name')
            ->get();

        return $businesses->map(function (Business $business) {
            $primaryMedia = $business->media
                ->firstWhere('is_primary', true)
                ?? $business->media->firstWhere('media_type', 'photo');
            $photoUrl = $primaryMedia && $primaryMedia->file_path
                ? asset('storage/'.$primaryMedia->file_path)
                : ($primaryMedia->url ?? null);

            $videos = $business->media
                ->filter(fn ($m) => $m->media_type !== 'photo')
                ->map(function ($m) {
                    return [
                        'id' => $m->id,
                        'media_type' => $m->media_type,
                        'url' => $m->url,
                        'video_url' => $m->url,
                        'thumbnail_url' => $m->thumbnail_url,
                        'embed_url' => $m->embed_url,
                        'caption' => $m->caption,
                        'is_primary' => $m->is_primary,
                        'video_provider' => $m->video_provider,
                    ];
                })->values();

            $media = $business->media->map(function ($m) {
                $photoUrl = $m->file_path ? asset('storage/'.$m->file_path) : ($m->url ?? null);
                $videoUrl = $m->url ?? null;

                return [
                    'id' => $m->id,
                    'media_type' => $m->media_type,
                    'url' => $m->media_type === 'photo' ? $photoUrl : $videoUrl,
                    'thumbnail_url' => $m->media_type === 'photo' ? $photoUrl : $m->thumbnail_url,
                    'embed_url' => $m->embed_url,
                    'caption' => $m->caption,
                    'is_primary' => $m->is_primary,
                    'video_provider' => $m->video_provider,
                ];
            })->values();

            return [
                'id' => $business->id,
                'town_id' => $business->town_id,
                'name' => $business->name,
                'slug' => $business->slug,
                'business_type' => $business->business_type,
                'business_type_label' => $business->business_type_label,
                'description' => $business->description,
                'tagline' => $business->tagline,
                'address' => $business->address,
                'latitude' => $business->latitude,
                'longitude' => $business->longitude,
                'phone' => $business->phone,
                'email' => $business->email,
                'website' => $business->website,
                'price_range' => $business->price_range,
                'is_seasonal' => $business->is_seasonal,
                'season_open' => $business->season_open,
                'icon' => $business->icon,
                'icon_image_url' => $business->icon_image_url,
                'is_featured' => $business->is_featured,
                'photo_url' => $photoUrl,
                'videos' => $videos,
                'media' => $media,
            ];
        });
    });
});
