<?php

namespace App\Models;

use Database\Factories\LightsContestPhotoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A photo of a contest entry, stored on the public disk with a thumbnail.
 */
class LightsContestPhoto extends Model
{
    /** @use HasFactory<LightsContestPhotoFactory> */
    use HasFactory;

    protected $fillable = [
        'lights_contest_entry_id',
        'path',
        'thumbnail_path',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (LightsContestPhoto $photo) {
            Storage::disk('public')->delete(array_filter([$photo->path, $photo->thumbnail_path]));
        });
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(LightsContestEntry::class, 'lights_contest_entry_id');
    }

    public function getUrlAttribute(): string
    {
        return asset('storage/'.$this->path);
    }

    public function getThumbnailUrlAttribute(): string
    {
        return asset('storage/'.($this->thumbnail_path ?: $this->path));
    }
}
