<?php

namespace Tests\Feature;

use App\Models\Trail;
use App\Models\TrailMedia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The home page loads slowly in the apps' WebView: they wait for the whole page.
 * Inside the apps the hero is a still image instead of the live 3D map, and trail
 * cards load small thumbnails lazily.
 */
class HomePageWeightTest extends TestCase
{
    use RefreshDatabase;

    private const IOS_APP_UA = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 XploreSmithersApp/1.0';

    private const BROWSER_UA = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 Version/17.0 Safari/605.1.15';

    public function test_app_hero_is_a_still_image_without_the_map_library(): void
    {
        $html = $this->withHeader('User-Agent', self::IOS_APP_UA)->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('api.mapbox.com/styles/v1/mapbox/satellite-v9/static/', $html);
        $this->assertStringContainsString('fetchpriority="high"', $html);
        $this->assertStringNotContainsString('<div id="hero-map"', $html);
        $this->assertStringNotContainsString('mapbox-gl-js/v3.10.0/mapbox-gl.js', $html);
        $this->assertStringNotContainsString('new mapboxgl.Map', $html);
    }

    public function test_browser_hero_keeps_the_live_map_with_a_deferred_library(): void
    {
        $html = $this->withHeader('User-Agent', self::BROWSER_UA)->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('<div id="hero-map" class="w-full h-full"></div>', $html);
        $this->assertStringContainsString('mapbox-gl-js/v3.10.0/mapbox-gl.js" defer></script>', $html);
        $this->assertStringNotContainsString('satellite-v9/static/', $html);
    }

    public function test_app_promo_banner_uses_the_small_webp(): void
    {
        config([
            'services.ios_app.app_store_url' => 'https://apps.apple.com/app/id1',
            'services.android_app.play_store_url' => 'https://play.google.com/store/apps/details?id=x',
        ]);

        $html = $this->withHeader('User-Agent', self::BROWSER_UA)->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('images/xplore-smithers-app-promo.webp', $html);
        $this->assertStringNotContainsString('images/xplore-smithers-app-promo.png', $html);
        $this->assertLessThan(60 * 1024, filesize(public_path('images/xplore-smithers-app-promo.webp')));
    }

    public function test_trail_cards_load_the_thumbnail_lazily(): void
    {
        $trail = $this->makeTrail('Thumbnail Trail', featured: true);
        $this->addPhoto($trail, 'trail-media/full.webp', 'trail-media/thumbs/small.webp', featured: true);

        $html = $this->get('/')->assertOk()->getContent();

        $thumb = Storage::url('trail-media/thumbs/small.webp');
        $this->assertStringContainsString('src="'.$thumb.'" alt="Thumbnail Trail" class="w-full h-full object-cover" loading="lazy"', $html);
        $this->assertStringNotContainsString(Storage::url('trail-media/full.webp'), $html);
    }

    public function test_card_image_prefers_the_featured_photo_thumbnail(): void
    {
        $trail = $this->makeTrail('Pick');
        $this->addPhoto($trail, 'trail-media/first.webp', 'trail-media/thumbs/first.webp');
        $this->addPhoto($trail, 'trail-media/hero.webp', 'trail-media/thumbs/hero.webp', featured: true, sortOrder: 1);

        $this->assertSame(Storage::url('trail-media/thumbs/hero.webp'), $trail->fresh()->cardImageUrl());
    }

    public function test_card_image_falls_back_to_the_full_image_without_a_thumbnail(): void
    {
        $trail = $this->makeTrail('Old Upload');
        $this->addPhoto($trail, 'trail-media/old.jpg', null);

        $this->assertSame(Storage::url('trail-media/old.jpg'), $trail->fresh()->cardImageUrl());
    }

    public function test_card_image_is_null_without_photos(): void
    {
        $this->assertNull($this->makeTrail('Bare')->cardImageUrl());
    }

    public function test_card_image_uses_loaded_media_without_querying(): void
    {
        $trail = $this->makeTrail('Loaded');
        $this->addPhoto($trail, 'trail-media/a.webp', 'trail-media/thumbs/a.webp', featured: true);
        $loaded = Trail::with('trailMedia')->find($trail->id);

        $queries = 0;
        DB::listen(function () use (&$queries): void {
            $queries++;
        });

        $this->assertSame(Storage::url('trail-media/thumbs/a.webp'), $loaded->cardImageUrl());
        $this->assertSame(0, $queries);
    }

    private function makeTrail(string $name, bool $featured = false): Trail
    {
        return Trail::create([
            'name' => $name,
            'description' => 'A trail.',
            'location_type' => 'trail',
            'geometry_type' => 'linestring',
            'status' => 'active',
            'is_featured' => $featured,
            'difficulty_level' => 2,
            'distance_km' => 5,
            'elevation_gain_m' => 100,
            'estimated_time_hours' => 2,
            'trail_type' => 'loop',
            'start_coordinates' => [54.78, -127.17],
            'route_coordinates' => [[54.78, -127.17], [54.79, -127.18]],
        ]);
    }

    private function addPhoto(Trail $trail, string $path, ?string $thumbnail, bool $featured = false, int $sortOrder = 0): TrailMedia
    {
        return TrailMedia::create([
            'trail_id' => $trail->id,
            'media_type' => 'photo',
            'filename' => basename($path),
            'original_name' => basename($path),
            'storage_path' => $path,
            'thumbnail_path' => $thumbnail,
            'is_featured' => $featured,
            'sort_order' => $sortOrder,
        ]);
    }
}
