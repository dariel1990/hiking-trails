<?php

namespace App\Models;

use App\Observers\TownContentObserver;
use App\Support\RichText;
use Database\Factories\TownSectionFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\HtmlString;

/**
 * One anchored block on a town's branded "Xplore [Town]" page, such as
 * Hike, Bike or Eat & Stay. Admins add, hide, rename and reorder these.
 */
#[ObservedBy(TownContentObserver::class)]
class TownSection extends Model
{
    /** @use HasFactory<TownSectionFactory> */
    use HasFactory;

    public const LISTING_NONE = 'none';

    public const LISTING_TRAILS = 'trails';

    public const LISTING_LAKES = 'lakes';

    public const LISTING_BUSINESSES = 'businesses';

    /**
     * How many listing cards a section shows before handing off to the map.
     */
    public const LISTING_LIMIT = 6;

    protected $fillable = [
        'town_id',
        'anchor',
        'title',
        'icon',
        'body',
        'image_1',
        'image_2',
        'image_credit',
        'listing_type',
        'listing_filter',
        'app_link_label',
        'app_link_url',
        'external_label',
        'external_url',
        'sort_order',
        'is_visible',
    ];

    protected function casts(): array
    {
        return [
            'listing_filter' => 'array',
            'sort_order' => 'integer',
            'is_visible' => 'boolean',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function listingTypes(): array
    {
        return [
            self::LISTING_NONE => 'Nothing',
            self::LISTING_TRAILS => 'Trails',
            self::LISTING_LAKES => 'Fishing lakes',
            self::LISTING_BUSINESSES => 'Businesses',
        ];
    }

    public function town(): BelongsTo
    {
        return $this->belongsTo(Town::class);
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_visible', true);
    }

    public function bodyHtml(): ?HtmlString
    {
        return RichText::toHtml($this->body);
    }

    /**
     * @return list<string>
     */
    public function imageUrls(): array
    {
        return array_values(array_filter([
            Town::assetUrl($this->image_1),
            Town::assetUrl($this->image_2),
        ]));
    }

    /**
     * Where "Explore [Town] in the Xplore app" goes. Always a path on the
     * main domain: the apps already open those, so no app release is needed.
     */
    public function appLinkUrl(): string
    {
        if (filled($this->app_link_url)) {
            return str_starts_with($this->app_link_url, '/') ? url($this->app_link_url) : $this->app_link_url;
        }

        return route('map', ['town' => $this->town->slug]);
    }

    public function appLinkLabel(): string
    {
        return $this->app_link_label ?: "Explore {$this->town->name} in the Xplore app";
    }

    /**
     * The town's own page for this topic, falling back to its main website.
     */
    public function externalUrl(): ?string
    {
        return $this->external_url ?: $this->town->website_url;
    }

    public function externalLabel(): string
    {
        return $this->external_label ?: "Visit {$this->town->name} website";
    }

    /**
     * @return array{activities?: list<string>, business_types?: list<string>}
     */
    public function filter(): array
    {
        return $this->listing_filter ?? [];
    }

    /**
     * The trails, lakes or businesses listed under this section.
     *
     * @return Collection<int, Trail>|Collection<int, Business>
     */
    public function listingItems(int $limit = self::LISTING_LIMIT): Collection
    {
        $town = $this->town;

        return match ($this->listing_type) {
            self::LISTING_TRAILS => $this->trailQuery($town->publishedTrails())->limit($limit)->get(),
            self::LISTING_LAKES => $this->trailQuery($town->publishedFishingLakes())->limit($limit)->get(),
            self::LISTING_BUSINESSES => $town->businessesOfTypes($this->filter()['business_types'] ?? [], $limit),
            default => new Collection,
        };
    }

    private function trailQuery(Builder $query): Builder
    {
        $activities = $this->filter()['activities'] ?? [];

        return $query
            ->when($activities !== [], fn (Builder $q) => $q->whereHas(
                'activities',
                fn (Builder $a) => $a->whereIn('slug', $activities)
            ))
            ->with(['trailMedia' => fn ($q) => $q->where('media_type', 'photo')->orderByDesc('is_featured')->orderBy('sort_order')])
            ->orderByDesc('is_featured')
            ->orderByDesc('view_count');
    }
}
