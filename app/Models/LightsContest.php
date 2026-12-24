<?php

namespace App\Models;

use Database\Factories\LightsContestFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * A Christmas contest voted on by signed-in users, one vote per user per
 * contest. The type decides the page and wording (config/contests.php): houses
 * on /christmas-lights, or truck parade floats on /truck-parade-vote.
 */
class LightsContest extends Model
{
    /** @use HasFactory<LightsContestFactory> */
    use HasFactory;

    public const CURRENT_CACHE_KEY = 'lights_contest.current_id';

    public const TYPE_CHRISTMAS_LIGHTS = 'christmas_lights';

    public const TYPE_TRUCK_PARADE = 'truck_parade';

    protected $attributes = [
        'type' => self::TYPE_CHRISTMAS_LIGHTS,
    ];

    protected $fillable = [
        'type',
        'title',
        'slug',
        'description',
        'photo_credit',
        'voting_starts_at',
        'voting_ends_at',
        'is_published',
        'results_published',
    ];

    protected function casts(): array
    {
        return [
            'voting_starts_at' => 'datetime',
            'voting_ends_at' => 'datetime',
            'is_published' => 'boolean',
            'results_published' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn (LightsContest $contest) => Cache::forget(self::currentCacheKey($contest->type)));
        static::deleted(fn (LightsContest $contest) => Cache::forget(self::currentCacheKey($contest->type)));
    }

    public function entries(): HasMany
    {
        return $this->hasMany(LightsContestEntry::class)->chaperone('contest')->orderBy('sort_order')->orderBy('entry_number');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(LightsContestVote::class);
    }

    /**
     * @param  Builder<LightsContest>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * The contest shown on the type's page: the latest published one.
     * The id is cached so the nav link costs no query on every page.
     */
    public static function current(string $type = self::TYPE_CHRISTMAS_LIGHTS): ?self
    {
        $id = self::currentId($type);

        return $id ? self::query()->published()->find($id) : null;
    }

    public static function hasCurrent(string $type = self::TYPE_CHRISTMAS_LIGHTS): bool
    {
        return self::currentId($type) > 0;
    }

    /**
     * @return array<int, string>
     */
    public static function types(): array
    {
        return array_keys(config('contests'));
    }

    private static function currentCacheKey(string $type): string
    {
        return self::CURRENT_CACHE_KEY.'.'.$type;
    }

    private static function currentId(string $type): int
    {
        return (int) Cache::rememberForever(self::currentCacheKey($type), fn () => self::query()
            ->published()
            ->where('type', $type)
            ->orderByDesc('voting_starts_at')
            ->value('id') ?? 0);
    }

    /**
     * Text for this type of contest from config/contests.php.
     *
     * @param  array<string, string>  $replace
     */
    public function wording(string $key, array $replace = []): string
    {
        return __(config('contests.'.$this->type.'.'.$key), $replace);
    }

    /**
     * Whether entries are places people can visit (houses), with an address and map pin.
     */
    public function hasAddresses(): bool
    {
        return (bool) config('contests.'.$this->type.'.has_address');
    }

    /**
     * The contest's own public link, e.g. /christmas-lights/2026.
     */
    public function publicUrl(): string
    {
        return route($this->wording('route').'.show', $this);
    }

    /**
     * The page for the latest contest of this type, e.g. /christmas-lights.
     */
    public function pageUrl(): string
    {
        return route($this->wording('route'));
    }

    public function hasStarted(): bool
    {
        return $this->voting_starts_at !== null && now()->greaterThanOrEqualTo($this->voting_starts_at);
    }

    public function hasEnded(): bool
    {
        return $this->voting_ends_at !== null && now()->greaterThanOrEqualTo($this->voting_ends_at);
    }

    public function isVotingOpen(): bool
    {
        return $this->hasStarted() && ! $this->hasEnded();
    }

    /**
     * Vote counts stay hidden until voting has closed and an admin publishes them.
     */
    public function canShowResults(): bool
    {
        return $this->hasEnded() && $this->results_published;
    }

    /**
     * 'upcoming', 'open' or 'closed'. A draft without dates is 'upcoming'.
     */
    public function status(): string
    {
        return match (true) {
            ! $this->hasStarted() => 'upcoming',
            $this->isVotingOpen() => 'open',
            default => 'closed',
        };
    }

    public function localStartsAt(): ?Carbon
    {
        return $this->voting_starts_at?->copy()->timezone(config('app.local_timezone'));
    }

    public function localEndsAt(): ?Carbon
    {
        return $this->voting_ends_at?->copy()->timezone(config('app.local_timezone'));
    }

    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'christmas-lights';
        $slug = $base;
        $suffix = 2;

        while (self::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
