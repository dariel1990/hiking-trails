<?php

namespace App\Models;

use Database\Factories\LightsContestEntryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One entry in a Christmas contest (a house or a parade float), with its photos.
 */
class LightsContestEntry extends Model
{
    /** @use HasFactory<LightsContestEntryFactory> */
    use HasFactory;

    protected $fillable = [
        'lights_contest_id',
        'entry_number',
        'display_name',
        'address',
        'latitude',
        'longitude',
        'show_address',
        'description',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'entry_number' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
            'show_address' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Delete photo files too (the rows themselves cascade in the database).
        static::deleting(fn (LightsContestEntry $entry) => $entry->photos()->get()->each->delete());
    }

    public function contest(): BelongsTo
    {
        return $this->belongsTo(LightsContest::class, 'lights_contest_id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(LightsContestPhoto::class)->orderBy('sort_order');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(LightsContestVote::class);
    }

    /**
     * @param  Builder<LightsContestEntry>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * "#3 · The Hendersons", or just "Entry #3" ("Float #3" in the truck parade).
     */
    public function label(): string
    {
        return $this->display_name
            ? '#'.$this->entry_number.' · '.$this->display_name
            : $this->contest->wording('entry_label').' #'.$this->entry_number;
    }

    public function isMappable(): bool
    {
        return $this->show_address && $this->latitude !== null && $this->longitude !== null;
    }

    public function directionsUrl(): string
    {
        $destination = $this->latitude !== null && $this->longitude !== null
            ? $this->latitude.','.$this->longitude
            : $this->address;

        return 'https://www.google.com/maps/dir/?api=1&destination='.rawurlencode($destination);
    }
}
