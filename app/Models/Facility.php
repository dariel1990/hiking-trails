<?php

namespace App\Models;

use App\Observers\TownContentObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ObservedBy(TownContentObserver::class)]
class Facility extends Model
{
    use HasFactory;

    protected $fillable = [
        'town_id',
        'facility_type',
        'name',
        'latitude',
        'longitude',
        'description',
        'icon',
        'icon_image',
        'is_active',
        'trail_network_id',
    ];

    protected $casts = [
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'is_active' => 'boolean',
    ];

    protected $appends = ['media_count', 'icon_image_url'];

    public function trailNetwork()
    {
        return $this->belongsTo(TrailNetwork::class);
    }

    /**
     * Get all media for this facility
     */
    public function media()
    {
        return $this->hasMany(FacilityMedia::class)->orderBy('sort_order')->orderBy('created_at');
    }

    /**
     * Get only photos
     */
    public function photos()
    {
        return $this->media()->where('media_type', 'photo');
    }

    /**
     * Get only videos
     */
    public function videos()
    {
        return $this->media()->where('media_type', 'video_url');
    }

    /**
     * Get primary media
     */
    public function primaryMedia()
    {
        return $this->media()->where('is_primary', true)->first();
    }

    /**
     * Get media count attribute
     */
    public function getMediaCountAttribute()
    {
        return $this->media()->count();
    }

    /**
     * Check if facility has media
     */
    public function hasMedia(): bool
    {
        return $this->media()->count() > 0;
    }

    /**
     * Get icon based on facility type
     */
    public function getIconAttribute($value)
    {
        // Return custom icon if set, otherwise default based on type
        if ($value) {
            return $value;
        }

        return $this->getDefaultIcon();
    }

    /**
     * Get the URL for the custom icon image, if set
     */
    public function getIconImageUrlAttribute(): ?string
    {
        return $this->icon_image ? asset('storage/'.$this->icon_image) : null;
    }

    /**
     * Get default icon for facility type
     */
    public function getDefaultIcon()
    {
        $icons = [
            'parking' => '🅿️',
            'toilets' => '🚻',
            'emergency_kit' => '🏥',
            'lodge' => '🏠',
            'viewpoint' => '👁️',
            'info' => 'ℹ️',
            'picnic' => '🍽️',
            'water' => '💧',
            'shelter' => '⛺',
            'camping_site' => '🏕️',
            'point_of_interest' => '📍',
            'aid_station' => '🚑',
            'bridge' => '🌉',
            'trail_sign' => '🚶',
            'ttf' => '⚠️',
            'recreational_site' => '🏞️',
        ];

        return $icons[$this->facility_type] ?? '📍';
    }

    /**
     * Get available facility types
     */
    public static function getFacilityTypes(): array
    {
        return [
            'parking' => '🅿️ Parking',
            'toilets' => '🚻 Toilets',
            'emergency_kit' => '🏥 Emergency Kit',
            'lodge' => '🏠 Lodge',
            'viewpoint' => '👁️ Viewpoint',
            'info' => 'ℹ️ Information',
            'picnic' => '🍽️ Picnic Area',
            'water' => '💧 Water',
            'shelter' => '⛺ Shelter',
            'camping_site' => '🏕️ Camping Site',
            'point_of_interest' => '📍 Point of Interest',
            'aid_station' => '🚑 Aid Station',
            'bridge' => '🌉 Bridge',
            'trail_sign' => '🚶 Trail Sign',
            'ttf' => '⚠️ TTF (Technical Trail Feature)',
            'first_nation' => 'First Nation',
            'recreational_site' => '🏞️ Recreational Site',
        ];
    }

    /**
     * Scope for active facilities
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope by facility type
     */
    public function scopeOfType($query, $type)
    {
        return $query->where('facility_type', $type);
    }

    /**
     * Get facility type label
     */
    public function getFacilityTypeLabelAttribute()
    {
        return ucwords(str_replace('_', ' ', $this->facility_type));
    }

    public function town(): BelongsTo
    {
        return $this->belongsTo(Town::class);
    }

    /**
     * Whether this facility skips the Pro sign-up when opened from its town's
     * branded page. Opened anywhere else, the usual Pro rules apply.
     */
    public function opensFreeFromTownPage(): bool
    {
        return $this->town !== null && $this->town->is_active && $this->town->givesFreeFacilities();
    }

    /**
     * Limit to records belonging to the given town, accepting either a model or
     * a slug so controllers can pass a `?town=` query parameter straight in.
     */
    public function scopeInTown($query, Town|string $town)
    {
        if ($town instanceof Town) {
            return $query->where('town_id', $town->id);
        }

        return $query->whereHas('town', fn ($q) => $q->where('slug', $town));
    }
}
