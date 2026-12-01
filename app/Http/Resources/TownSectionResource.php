<?php

namespace App\Http\Resources;

use App\Models\Business;
use App\Models\TownSection;
use App\Models\Trail;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TownSection
 */
class TownSectionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $items = $this->relationLoaded('items') ? $this->getRelation('items') : $this->listingItems();

        return [
            'id' => $this->id,
            'anchor' => $this->anchor,
            'title' => $this->title,
            'icon' => $this->icon,
            'body_html' => $this->bodyHtml()?->toHtml(),
            'images' => $this->imageUrls(),
            'image_credit' => $this->image_credit,
            'app_link' => [
                'label' => $this->appLinkLabel(),
                'url' => $this->appLinkUrl(),
            ],
            'external_link' => $this->externalUrl() ? [
                'label' => $this->externalLabel(),
                'url' => $this->externalUrl(),
            ] : null,
            'listing_type' => $this->listing_type,
            'items' => $items->map(fn ($item) => $this->itemPayload($item))->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function itemPayload(Trail|Business $item): array
    {
        if ($item instanceof Business) {
            $media = $item->media->firstWhere('is_primary', true) ?? $item->media->where('media_type', 'photo')->first();

            return [
                'type' => 'business',
                'id' => $item->id,
                'name' => $item->name,
                'slug' => $item->slug,
                'business_type' => $item->business_type,
                'thumbnail_url' => $media?->thumbnail_url,
                'url' => route('businesses.public.show', $item->slug),
            ];
        }

        return [
            'type' => $item->isFishingLake() ? 'fishing_lake' : 'trail',
            'id' => $item->id,
            'name' => $item->name,
            'slug' => $item->slug,
            'difficulty_level' => $item->difficulty_level !== null ? (float) $item->difficulty_level : null,
            'distance_km' => $item->distance_km !== null ? (float) $item->distance_km : null,
            'thumbnail_url' => $item->trailMedia->first()?->thumbnail_url,
            'url' => url("/trails/{$item->id}"),
        ];
    }
}
