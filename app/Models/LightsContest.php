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
 * A yearly Christmas Lights Contest: houses entered by email, voted on by
 * signed-in users on /christmas-lights. One vote per user per contest.
 */
class LightsContest extends Model
{
    /** @use HasFactory<LightsContestFactory> */
    use HasFactory;

    public const CURRENT_CACHE_KEY = 'lights_contest.current_id';

    protected $fillable = [
        'title',
        'slug',
        'description',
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
        static::saved(fn () => Cache::forget(self::CURRENT_CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CURRENT_CACHE_KEY));
    }

    public function entries(): HasMany
    {
        return $this->hasMany(LightsContestEntry::class)->orderBy('sort_order')->orderBy('entry_number');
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
     * The contest shown on /christmas-lights: the latest published one.
     * The id is cached so the nav link costs no query on every page.
     */
    public static function current(): ?self
    {
        $id = self::currentId();

        return $id ? self::query()->published()->find($id) : null;
    }

    public static function hasCurrent(): bool
    {
        return self::currentId() > 0;
    }

    private static function currentId(): int
    {
        return (int) Cache::rememberForever(self::CURRENT_CACHE_KEY, fn () => self::query()
            ->published()
            ->orderByDesc('voting_starts_at')
            ->value('id') ?? 0);
    }

    public function hasStarted(): bool
    {
        return now()->greaterThanOrEqualTo($this->voting_starts_at);
    }

    public function hasEnded(): bool
    {
        return now()->greaterThanOrEqualTo($this->voting_ends_at);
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
     * 'upcoming', 'open' or 'closed'.
     */
    public function status(): string
    {
        return match (true) {
            ! $this->hasStarted() => 'upcoming',
            $this->isVotingOpen() => 'open',
            default => 'closed',
        };
    }

    public function localStartsAt(): Carbon
    {
        return $this->voting_starts_at->copy()->timezone(config('app.local_timezone'));
    }

    public function localEndsAt(): Carbon
    {
        return $this->voting_ends_at->copy()->timezone(config('app.local_timezone'));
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
