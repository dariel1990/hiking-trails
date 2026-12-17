<?php

namespace App\Models;

use App\Observers\TownContentObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[ObservedBy(TownContentObserver::class)]
class Town extends Model
{
    use HasFactory;

    /**
     * Mean radius of the Earth in kilometres, used by the equirectangular
     * distance approximation. At Bulkley Valley latitudes the error against a
     * full Haversine is well under a metre over the radii we query.
     */
    public const EARTH_RADIUS_KM = 6371.0;

    protected $fillable = [
        'name',
        'slug',
        'province',
        'province_code',
        'latitude',
        'longitude',
        'radius_km',
        'map_zoom',
        'color',
        'tagline',
        'intro',
        'seo_title',
        'meta_description',
        'hero_image',
        'website_url',
        'sort_order',
        'is_active',
        'is_indexable',
        'landing_path',
        'hero_credit',
        'logo',
        'logo_on_dark',
        'color_secondary',
        'color_accent',
        'welcome_line',
        'contact_phone',
        'contact_email',
        'contact_address',
        'branding_enabled',
    ];

    /**
     * Xplore's own palette, used wherever a town has not set its branding.
     *
     * @var array{primary: string, secondary: string, accent: string}
     */
    public const DEFAULT_BRAND_COLORS = [
        'primary' => '#2C5F5D',
        'secondary' => '#193634',
        'accent' => '#E87B35',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'radius_km' => 'integer',
            'map_zoom' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'is_indexable' => 'boolean',
            'branding_enabled' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function trails(): HasMany
    {
        return $this->hasMany(Trail::class);
    }

    public function businesses(): HasMany
    {
        return $this->hasMany(Business::class);
    }

    public function facilities(): HasMany
    {
        return $this->hasMany(Facility::class);
    }

    public function tours(): HasMany
    {
        return $this->hasMany(Tour::class);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(TownSection::class)->orderBy('sort_order')->orderBy('id');
    }

    public function visibleSections(): HasMany
    {
        return $this->sections()->where('is_visible', true);
    }

    /**
     * Whether the branded "Xplore [Town]" page is live for visitors. The
     * towns.xplore_pages_enabled switch turns every town's page off at once.
     */
    public function hasBrandedPage(): bool
    {
        return config('towns.xplore_pages_enabled')
            && $this->is_active
            && $this->branding_enabled
            && filled($this->landing_path);
    }

    /**
     * The map link for one of the town's facilities on its branded page. The
     * `from` parameter lets a free town's facility open without the Pro sign-up.
     */
    public function facilityMapUrl(Facility $facility): string
    {
        return route('map', array_filter([
            'facility' => $facility->id,
            'from' => $this->givesFreeFacilities() ? $this->landing_path : null,
        ]));
    }

    public function givesFreeFacilities(): bool
    {
        return in_array($this->landing_path, config('towns.free_facility_towns', []), true);
    }

    public function landingUrl(): ?string
    {
        return filled($this->landing_path) ? route('towns.xplore', $this->landing_path) : null;
    }

    /**
     * @return array{primary: string, secondary: string, accent: string}
     */
    public function brandColors(): array
    {
        return [
            'primary' => $this->color ?: self::DEFAULT_BRAND_COLORS['primary'],
            'secondary' => $this->color_secondary ?: self::DEFAULT_BRAND_COLORS['secondary'],
            'accent' => $this->color_accent ?: self::DEFAULT_BRAND_COLORS['accent'],
        ];
    }

    /**
     * The town's colours as CSS custom properties, so one template can take
     * on each town's branding. Values are validated hex on save and re-checked
     * here, because they are printed into a style block.
     */
    public function brandingCssVariables(): string
    {
        return collect($this->brandColors())
            ->map(function (string $hex, string $name) {
                $safe = preg_match('/^#[0-9a-fA-F]{6}$/', $hex) ? $hex : self::DEFAULT_BRAND_COLORS[$name];

                return "--brand-{$name}: {$safe};";
            })
            ->implode(' ');
    }

    public function logoUrl(): ?string
    {
        return self::assetUrl($this->logo);
    }

    /** The logo for dark backgrounds (a white version), when the town has one. */
    public function logoOnDarkUrl(): ?string
    {
        return self::assetUrl($this->logo_on_dark);
    }

    public function heroImageUrl(): ?string
    {
        return self::assetUrl($this->hero_image);
    }

    /**
     * Public URL for a branding image. Three kinds of value are stored:
     * an upload on the public disk ("towns/3/logo.png"), a bundled
     * placeholder ("images/towns/..."), or a reference to a file owned by
     * something else ("/storage/trail-photos/..." or a full URL).
     */
    public static function assetUrl(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        if (str_starts_with($path, '/')) {
            return url($path);
        }

        if (str_starts_with($path, 'images/')) {
            return asset($path);
        }

        return asset('storage/'.$path);
    }

    /**
     * Whether a branding image value is an upload this town owns, and so may
     * be deleted from disk. Placeholders and references to other records'
     * files (e.g. a trail photo reused by the seeder) never are.
     */
    public static function isOwnedUpload(?string $path): bool
    {
        return filled($path)
            && ! str_starts_with($path, 'images/')
            && ! str_starts_with($path, '/')
            && ! str_contains($path, '://');
    }

    /**
     * Active businesses of the given types for a branded page section, using
     * the same "own first, then nearby" fallback as nearbyBusinesses().
     *
     * @param  list<string>  $types
     * @return Collection<int, Business>
     */
    public function businessesOfTypes(array $types, int $limit = 6): Collection
    {
        $own = $this->businesses()->where('is_active', true)
            ->when($types !== [], fn ($q) => $q->whereIn('business_type', $types))
            ->with('media')
            ->orderByDesc('is_featured')
            ->orderBy('name')
            ->limit($limit)
            ->get();

        if ($own->isNotEmpty()) {
            return $own;
        }

        return Business::query()
            ->where('is_active', true)
            ->when($types !== [], fn ($q) => $q->whereIn('business_type', $types))
            ->with('media')
            ->whereRaw(sprintf('%s <= %F', $this->distanceExpression('latitude', 'longitude'), $this->fallbackRadiusKm()))
            ->orderByRaw($this->distanceExpression('latitude', 'longitude'))
            ->limit($limit)
            ->get();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * Hiking trails inside this town that are visible on the public site.
     */
    public function publishedTrails(): Builder
    {
        return $this->trails()->getQuery()
            ->where('location_type', 'trail')
            ->whereIn('status', ['active', 'seasonal']);
    }

    /**
     * Fishing lakes inside this town that are visible on the public site.
     */
    public function publishedFishingLakes(): Builder
    {
        return $this->trails()->getQuery()
            ->where('location_type', 'fishing_lake')
            ->whereIn('status', ['active', 'seasonal']);
    }

    /**
     * A Mapbox Static Images URL showing this town's terrain.
     *
     * Towns rarely have a hero photo, and a flat placeholder block reads as
     * broken. The static map is real, recognisable content that differs per
     * town and matches the rest of the site. Attribution is suppressed here
     * and shown once per section instead, as Mapbox's terms require.
     *
     * Large decorative panels can pass $retina = false: the image sits under a
     * heavy scrim and a contour overlay, so the extra pixels only cost bytes.
     */
    public function staticMapUrl(int $width = 600, int $height = 400, ?int $zoom = null, bool $retina = true): ?string
    {
        $token = config('services.mapbox.access_token');

        if (! $token) {
            return null;
        }

        return sprintf(
            'https://api.mapbox.com/styles/v1/mapbox/outdoors-v12/static/%F,%F,%d,0,40/%dx%d%s?logo=false&attribution=false&access_token=%s',
            (float) $this->longitude,
            (float) $this->latitude,
            $zoom ?? max(1, $this->map_zoom - 2),
            $width,
            $height,
            $retina ? '@2x' : '',
            $token
        );
    }

    /**
     * Neutral grey used for towns with no colour set, and for the map's
     * "unassigned" bucket. Kept here so the legend, the markers and the admin
     * preview all agree on one value.
     */
    public const DEFAULT_COLOR = '#6B7280';

    /**
     * This town's map colour, falling back to grey so a half-configured town
     * still renders rather than producing a marker with no background.
     */
    public function colorOrDefault(): string
    {
        return $this->color ?: self::DEFAULT_COLOR;
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->name}, {$this->province_code}";
    }

    /**
     * Whether search engines should index this town's landing page.
     *
     * An explicit admin choice always wins. Left unset, a town is only indexed
     * once it actually has trails to show, so an empty page never gets
     * submitted to Google as thin content.
     */
    public function shouldIndex(): bool
    {
        if ($this->is_indexable !== null) {
            return $this->is_indexable;
        }

        return $this->publishedTrails()->exists();
    }

    /**
     * Businesses to show on the town page.
     *
     * Prefers businesses assigned to this town. When the town has none of its
     * own (most of the directory is Smithers-based), it falls back to the
     * nearest active businesses, but only those close enough to be genuinely
     * useful to a visitor.
     *
     * @return Collection<int, Business>
     */
    public function nearbyBusinesses(int $limit = 6): Collection
    {
        $own = $this->businesses()->where('is_active', true)
            ->orderByDesc('is_featured')
            ->orderBy('name')
            ->limit($limit)
            ->get();

        if ($own->isNotEmpty()) {
            return $own;
        }

        return Business::query()
            ->where('is_active', true)
            ->select('*')
            ->selectRaw($this->distanceExpression('latitude', 'longitude').' as distance_km')
            /**
             * whereRaw rather than having, because SQLite rejects HAVING on a
             * non-aggregate query. The radius is formatted into the SQL rather
             * than bound: PDO binds floats as TEXT, and SQLite sorts any TEXT
             * above every REAL, which would make the comparison always true.
             */
            ->whereRaw(sprintf('%s <= %F', $this->distanceExpression('latitude', 'longitude'), $this->fallbackRadiusKm()))
            ->orderByRaw($this->distanceExpression('latitude', 'longitude'))
            ->limit($limit)
            ->get();
    }

    /**
     * How far out the business fallback is allowed to reach. Double the town's
     * own radius keeps a neighbouring town's directory in play while still
     * showing nothing at all for a genuinely remote town such as Stewart.
     */
    public function fallbackRadiusKm(): float
    {
        return $this->radius_km * 2;
    }

    /**
     * SQL expression giving the distance in kilometres from this town's centre
     * to the given latitude/longitude columns.
     */
    public function distanceExpression(string $latColumn, string $lngColumn): string
    {
        $lat = (float) $this->latitude;
        $lng = (float) $this->longitude;
        $kmPerDegree = deg2rad(1) * self::EARTH_RADIUS_KM;
        $lngScale = cos(deg2rad($lat));

        return sprintf(
            '(%F * SQRT(POW(%s - %F, 2) + POW((%s - %F) * %F, 2)))',
            $kmPerDegree,
            $latColumn,
            $lat,
            $lngColumn,
            $lng,
            $lngScale
        );
    }

    /**
     * Great-circle-ish distance in kilometres from this town's centre.
     */
    public function distanceTo(float $latitude, float $longitude): float
    {
        $lat = (float) $this->latitude;
        $lng = (float) $this->longitude;
        $kmPerDegree = deg2rad(1) * self::EARTH_RADIUS_KM;

        $dLat = $latitude - $lat;
        $dLng = ($longitude - $lng) * cos(deg2rad($lat));

        return $kmPerDegree * sqrt($dLat ** 2 + $dLng ** 2);
    }

    protected static function booted(): void
    {
        static::creating(function (Town $town) {
            if (empty($town->slug)) {
                $base = Str::slug($town->name.' '.$town->province_code);
                $slug = $base;
                $i = 1;
                while (static::where('slug', $slug)->exists()) {
                    $slug = $base.'-'.++$i;
                }
                $town->slug = $slug;
            }
        });
    }
}
