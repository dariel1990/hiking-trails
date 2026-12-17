<?php

namespace App\Http\Resources;

use App\Http\Controllers\TownLandingController;
use App\Models\Town;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Everything the branded "Xplore [Town]" page shows, for the apps.
 *
 * @mixin Town
 */
class TownXploreResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'title' => "Xplore {$this->name}",
            'welcome_line' => $this->welcome_line ?: $this->tagline,
            'web_url' => $this->landingUrl(),
            'map_url' => route('map', ['town' => $this->slug]),
            'branding' => [
                'colors' => $this->brandColors(),
                'logo_url' => $this->logoUrl(),
                'logo_on_dark_url' => $this->logoOnDarkUrl(),
                'hero_image_url' => $this->heroImageUrl(),
                'hero_credit' => $this->hero_credit,
            ],
            'contact' => [
                'phone' => $this->contact_phone,
                'email' => $this->contact_email,
                'address' => $this->contact_address,
                'website_url' => $this->website_url,
            ],
            'app_stores' => [
                'app_store_url' => config('services.ios_app.app_store_url'),
                'google_play_url' => config('services.android_app.play_store_url'),
            ],
            'sections' => TownSectionResource::collection(TownLandingController::sectionsFor($this->resource)),
        ];
    }
}
