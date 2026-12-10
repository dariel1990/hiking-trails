<?php

namespace App\Models;

use App\Observers\TownContentObserver;
use App\Support\AppClient;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[ObservedBy(TownContentObserver::class)]
class Trail extends Model
{
    use HasFactory;

    protected $fillable = [
        'town_id',
        'name',
        'slug',
        'icon',
        'icon_image',
        'description',
        'location',
        'difficulty_level',
        'distance_km',
        'elevation_gain_m',
        'estimated_time_hours',
        'trail_type',
        'start_coordinates',
        'start_latitude',
        'start_longitude',
        'end_coordinates',
        'route_coordinates',
        'gpx_file_path',
        'gpx_raw_data',                // NEW
        'gpx_calculated_distance',     // NEW
        'gpx_calculated_elevation',    // NEW
        'gpx_calculated_time',         // NEW
        'data_source',                 // NEW
        'gpx_uploaded_at',             // NEW
        'status',
        'best_seasons',
        'directions',
        'parking_info',
        'safety_notes',
        'is_featured',
        'overview_media_position',
        'overview_media_layout',
        'trail_network_id',
        // Fishing lake fields
        'geometry_type',
        'location_type',
        'fishing_location',
        'fishing_distance_from_town',
        'fish_species',
        'best_fishing_time',
        'best_fishing_season',
    ];

    protected $casts = [
        'start_coordinates' => 'array',
        'start_latitude' => 'decimal:7',
        'start_longitude' => 'decimal:7',
        'end_coordinates' => 'array',
        'route_coordinates' => 'array',
        'best_seasons' => 'array',
        'gpx_raw_data' => 'array',              // NEW
        'is_featured' => 'boolean',
        'gpx_uploaded_at' => 'datetime',            // NEW
        'fish_species' => 'array',
    ];

    public function getIconImageUrlAttribute(): ?string
    {
        return $this->icon_image ? asset('storage/'.$this->icon_image) : null;
    }

    /**
     * Get all trail media (photos and videos) - NEW
     */
    public function media()
    {
        return $this->hasMany(TrailMedia::class)->ordered();
    }

    /**
     * Backwards-compatible alias for older views that used `trailMedia` relationship
     */
    public function trailMedia()
    {
        return $this->media();
    }

    /**
     * Get only photos - NEW
     */
    public function photoMedia()
    {
        return $this->hasMany(TrailMedia::class)->photos()->ordered();
    }

    /**
     * Get only videos - NEW
     */
    public function videoMedia()
    {
        return $this->hasMany(TrailMedia::class)->videos()->ordered();
    }

    /**
     * Get featured media (can be photo or video) - NEW
     */
    public function featuredMedia()
    {
        // Only consider photos as featured media
        return $this->hasOne(TrailMedia::class)
            ->where('is_featured', true)
            ->where('media_type', 'photo')
            ->orderBy('sort_order');
    }

    /**
     * Accessor to get the full-size URL of the trail's featured photo (videos are excluded)
     */
    public function getFeaturedMediaUrlAttribute(): ?string
    {
        // Prefer a featured photo
        $media = $this->trailMedia()
            ->where('is_featured', true)
            ->where('media_type', 'photo')
            ->first();

        // Fallback to first photo only (do not return videos)
        if (! $media) {
            $media = $this->trailMedia()->where('media_type', 'photo')->first();
        }

        return $media->url ?? null;
    }

    /**
     * Small image for trail cards: the thumbnail of the featured photo, else of the first
     * photo (the full image when no thumbnail exists yet). Reads already-loaded media so
     * card lists don't run a query per trail; only queries when nothing usable was loaded.
     */
    public function cardImageUrl(): ?string
    {
        $photos = $this->relationLoaded('trailMedia')
            ? $this->trailMedia->where('media_type', 'photo')
            : collect();

        if ($photos->isEmpty()) {
            $photos = $this->trailMedia()->where('media_type', 'photo')->get();
        }

        $media = $photos->firstWhere('is_featured', true) ?? $photos->first();

        return $media?->thumbnail_url;
    }

    /**
     * Get general trail media (not linked to any feature)
     */
    public function generalMedia()
    {
        return $this->hasMany(TrailMedia::class)
            ->doesntHave('features')
            ->ordered();
    }

    /**
     * Get trail features
     */
    public function features()
    {
        return $this->hasMany(TrailFeature::class);
    }

    /**
     * Get activity types for this trail
     */
    public function activities()
    {
        return $this->belongsToMany(ActivityType::class, 'trail_activities')
            ->withPivot(['activity_notes', 'activity_specific_data'])
            ->withTimestamps();
    }

    /**
     * Get seasonal data for this trail
     */
    public function seasonalData()
    {
        return $this->hasMany(SeasonalTrailData::class);
    }

    /**
     * Get difficulty as text
     */
    public function getDifficultyTextAttribute(): string
    {
        $levels = [
            1 => 'Very Easy',
            2 => 'Easy',
            3 => 'Moderate',
            4 => 'Hard',
            5 => 'Very Hard',
        ];

        return $levels[intval($this->difficulty_level)] ?? 'Unknown';
    }

    /**
     * Get trail type as text
     */
    public function getTrailTypeTextAttribute(): string
    {
        return ucwords(str_replace('-', ' ', $this->trail_type));
    }

    /**
     * Check if data is from GPX - NEW
     */
    public function isGpxSourced(): bool
    {
        return in_array($this->data_source, ['gpx', 'mixed']);
    }

    /**
     * Check if data has manual overrides - NEW
     */
    public function hasManualOverrides(): bool
    {
        return $this->data_source === 'mixed';
    }

    /**
     * Check if distance is locked (from GPX) - NEW
     */
    public function isDistanceLocked(): bool
    {
        return $this->data_source === 'gpx' && $this->gpx_calculated_distance !== null;
    }

    /**
     * Check if elevation is locked (from GPX) - NEW
     */
    public function isElevationLocked(): bool
    {
        return $this->data_source === 'gpx' && $this->gpx_calculated_elevation !== null;
    }

    /**
     * Check if time is locked (from GPX) - NEW
     */
    public function isTimeLocked(): bool
    {
        return $this->data_source === 'gpx' && $this->gpx_calculated_time !== null;
    }

    /**
     * Get the source of data (for display) - NEW
     */
    public function getDataSourceTextAttribute(): string
    {
        return match ($this->data_source) {
            'gpx' => 'GPX File',
            'mixed' => 'GPX + Manual',
            'manual' => 'Manual Entry',
            default => 'Unknown'
        };
    }

    /**
     * Increment view count
     */
    public function incrementViews(): void
    {
        $this->increment('view_count');
    }

    /**
     * Get seasonal data for a specific season - NEW
     */
    public function getSeasonalData(string $season)
    {
        return $this->seasonalData()->where('season', $season)->first();
    }

    /**
     * Check if trail is recommended for a season - NEW
     */
    public function isRecommendedForSeason(string $season): bool
    {
        $seasonalData = $this->getSeasonalData($season);

        return $seasonalData ? $seasonalData->recommended : true;
    }

    /**
     * Scope for featured trails
     */
    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    /**
     * Scope for active trails
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Search scope
     */
    public function scopeSearch($query, $term)
    {
        return $query->where(function ($q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%")
                ->orWhere('location', 'like', "%{$term}%");
        });
    }

    /**
     * Difficulty filter scope
     */
    public function scopeDifficulty($query, $level)
    {
        return $query->where('difficulty_level', $level);
    }

    /**
     * Scope for GPX-sourced trails - NEW
     */
    public function scopeGpxSourced($query)
    {
        return $query->whereIn('data_source', ['gpx', 'mixed']);
    }

    public function highlights()
    {
        return $this->features();
    }

    public function trailNetwork()
    {
        return $this->belongsTo(TrailNetwork::class);
    }

    /**
     * All user-submitted photos for this trail (any status).
     */
    public function photos(): HasMany
    {
        return $this->hasMany(TrailPhoto::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(TrailVisit::class);
    }

    /**
     * Only approved photos, newest first — for the public carousel.
     */
    public function approvedPhotos(): HasMany
    {
        return $this->hasMany(TrailPhoto::class)
            ->where('status', TrailPhoto::STATUS_APPROVED)
            ->latest();
    }

    /**
     * Check if location is a fishing lake
     */
    public function isFishingLake(): bool
    {
        return $this->location_type === 'fishing_lake';
    }

    /**
     * Check if location is a trail
     */
    public function isTrail(): bool
    {
        return $this->location_type === 'trail';
    }

    /**
     * Get list of fish species
     */
    public function getFishSpeciesList(): array
    {
        return $this->fish_species ?? [];
    }

    public function town(): BelongsTo
    {
        return $this->belongsTo(Town::class);
    }

    /**
     * Limit to trails belonging to the given town, accepting either a model or
     * a slug so controllers can pass a `?town=` query parameter straight in.
     */
    /**
     * Season options for the public filters.
     *
     * Keys are what travels in the URL and must stay lowercase: the listing
     * query matches with whereJsonContains('best_seasons', ucfirst($season)),
     * and best_seasons stores capitalised values.
     *
     * @return array<string, string>
     */
    public static function getSeasons(): array
    {
        return [
            'spring' => '🌸 Spring',
            'summer' => '☀️ Summer',
            'fall' => '🍂 Fall',
            'winter' => '❄️ Winter',
        ];
    }

    /**
     * Difficulty options. Keys are matched with ROUND(difficulty_level) = ?.
     *
     * @return array<int, string>
     */
    public static function getDifficultyLevels(): array
    {
        return [
            1 => '1 — Very easy',
            2 => '2 — Easy',
            3 => '3 — Moderate',
            4 => '4 — Hard',
            5 => '5 — Very hard',
        ];
    }

    /**
     * Distance bands. Keys must match the switch in the listing query.
     *
     * @return array<string, string>
     */
    public static function getDistanceRanges(): array
    {
        return [
            '0-5' => 'Under 5 km',
            '5-10' => '5 – 10 km',
            '10-20' => '10 – 20 km',
            '20+' => 'Over 20 km',
        ];
    }

    /**
     * Seasons a fishing lake can be filtered by (summer = open water, winter = ice fishing).
     *
     * @return array<string, string>
     */
    public static function getFishingSeasons(): array
    {
        return [
            'summer' => '☀️ Summer',
            'winter' => '❄️ Winter',
        ];
    }

    /**
     * Fishing lakes worth visiting in a season, using the interactive map's rule: an
     * activity for that season (or "both"), or that season picked as the best fishing
     * season. A lake with neither (no season info at all) shows in every season.
     *
     * @param  Builder<Trail>  $query
     * @return Builder<Trail>
     */
    public function scopeFishableInSeason(Builder $query, string $season): Builder
    {
        return $query->where(function (Builder $q) use ($season) {
            $q->whereHas('activities', fn (Builder $a) => $a->whereIn('season_applicable', [$season, 'both']))
                ->orWhereRaw('LOWER(best_fishing_season) = ?', [$season])
                ->orWhere(fn (Builder $none) => $none
                    ->whereDoesntHave('activities')
                    ->where(fn (Builder $b) => $b->whereNull('best_fishing_season')->orWhere('best_fishing_season', '')));
        });
    }

    /**
     * Hiking trails worth visiting in a season (Summer / Winter): an activity for that
     * season (or "both"), or that season in best_seasons. A trail with neither (no
     * season info at all) shows in every season.
     *
     * @param  Builder<Trail>  $query
     * @return Builder<Trail>
     */
    public function scopeHikeableInSeason(Builder $query, string $season): Builder
    {
        return $query->where(function (Builder $q) use ($season) {
            $q->whereHas('activities', fn (Builder $a) => $a->whereIn('season_applicable', [$season, 'both']))
                ->orWhereJsonContains('best_seasons', ucfirst($season))
                ->orWhere(fn (Builder $none) => $none
                    ->whereDoesntHave('activities')
                    ->where(fn (Builder $b) => $b->whereNull('best_seasons')->orWhereJsonLength('best_seasons', 0)));
        });
    }

    /**
     * The interactive map's season tab this trail or lake shows under: Summer when it has
     * no active activities or any active summer / year-round one, otherwise Winter.
     *
     * @return 'summer'|'winter'
     */
    public function mapSeason(): string
    {
        $seasons = $this->activities()->where('is_active', true)->pluck('season_applicable');

        if ($seasons->isEmpty() || $seasons->intersect(['summer', 'both'])->isNotEmpty()) {
            return 'summer';
        }

        return 'winter';
    }

    /**
     * The seasons this lake shows under (same rule as scopeFishableInSeason).
     *
     * @return list<string> Subset of ['summer', 'winter']
     */
    public function fishingSeasons(): array
    {
        $bestSeason = strtolower((string) $this->best_fishing_season);
        $activitySeasons = $this->activities->pluck('season_applicable');

        if ($activitySeasons->isEmpty() && $bestSeason === '') {
            return array_keys(self::getFishingSeasons());
        }

        return collect(array_keys(self::getFishingSeasons()))
            ->filter(fn (string $season) => $bestSeason === $season
                || $activitySeasons->contains($season)
                || $activitySeasons->contains('both'))
            ->values()
            ->all();
    }

    public function scopeInTown($query, Town|string $town)
    {
        if ($town instanceof Town) {
            return $query->where('town_id', $town->id);
        }

        return $query->whereHas('town', fn ($q) => $q->where('slug', $town));
    }

    /**
     * Keep the indexed start_latitude/start_longitude columns in step with the
     * JSON start_coordinates, which remain the source of truth. The plain
     * columns exist so town and radius queries can use an index.
     */
    protected static function booted(): void
    {
        static::creating(function (Trail $trail) {
            if (empty($trail->slug)) {
                $trail->slug = static::uniqueSlugFor((string) $trail->name);
            }
        });

        static::saving(function (Trail $trail) {
            $coordinates = $trail->start_coordinates;

            if (is_array($coordinates) && isset($coordinates[0], $coordinates[1])) {
                $trail->start_latitude = (float) $coordinates[0];
                $trail->start_longitude = (float) $coordinates[1];
            } else {
                $trail->start_latitude = null;
                $trail->start_longitude = null;
            }
        });
    }

    /**
     * Build a slug from a name that no other trail uses yet.
     *
     * An all-digit slug would be read as a trail ID by the /trails/{key} route,
     * so those get a "-trail" suffix.
     */
    public static function uniqueSlugFor(string $name): string
    {
        $base = Str::slug($name) ?: 'trail';

        if (ctype_digit($base)) {
            $base .= '-trail';
        }

        $slug = $base;
        $suffix = 1;

        while (static::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.++$suffix;
        }

        return $slug;
    }

    /**
     * The trail page URL for the current visitor.
     *
     * The native apps recognise trail pages by the numeric /trails/{id} URL
     * (favorites, offline downloads), so app WebViews keep getting ID URLs while
     * browsers get the readable slug URL.
     */
    public function publicUrl(): string
    {
        return AppClient::isApp() ? $this->idUrl() : $this->canonicalUrl();
    }

    /**
     * How this trail is identified in URLs for the current visitor, e.g. the
     * ?trail= parameter on the map. The apps parse that parameter as an integer
     * to open their native map, so they keep getting the ID.
     */
    public function urlKey(): int|string
    {
        return AppClient::isApp() || ! $this->slug ? $this->id : $this->slug;
    }

    /**
     * The readable slug URL, used for canonical tags, the sitemap and SEO data.
     */
    public function canonicalUrl(): string
    {
        return $this->slug ? route('trails.show', $this->slug) : $this->idUrl();
    }

    /**
     * The numeric ID URL that the native apps depend on.
     */
    public function idUrl(): string
    {
        return route('trails.show', $this->id);
    }
}
