<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HeroMapBackgroundTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string}>
     */
    public static function heroPages(): array
    {
        return [
            'home' => ['/'],
            'trails' => ['/trails'],
            'fishing lakes' => ['/fishing-lakes'],
            'ski networks' => ['/trail-networks?type=ski'],
            'mountain bike networks' => ['/trail-networks?type=mountain_biking'],
            'tours' => ['/tours'],
            'local events' => ['/local-events'],
            'businesses' => ['/businesses'],
            'towns' => ['/hiking-trails'],
        ];
    }

    #[DataProvider('heroPages')]
    public function test_hero_uses_the_3d_terrain_map_without_gradients(string $url): void
    {
        $html = $this->get($url)->assertOk()->getContent();

        $heroStart = strpos($html, '<section class="relative');
        $this->assertNotFalse($heroStart);
        $hero = substr($html, $heroStart, strpos($html, '</section>', $heroStart) - $heroStart);

        $this->assertStringContainsString('<div id="hero-map" class="w-full h-full"></div>', $hero);
        $this->assertStringContainsString('bg-forest-900', $hero);
        $this->assertStringContainsString('text-accent-500', $hero);
        $this->assertStringNotContainsString('gradient', $hero);
    }

    #[DataProvider('heroPages')]
    public function test_map_script_is_loaded_exactly_once(string $url): void
    {
        $html = $this->get($url)->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'mapbox-gl-js/v3.10.0/mapbox-gl.js'));
        $this->assertSame(1, substr_count($html, "style: 'mapbox://styles/mapbox/standard'"));
        $this->assertStringContainsString("heroMap.setTerrain({ source: 'mapbox-dem'", $html);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $html);
    }

    public function test_events_hero_uses_the_christmas_lights_snowfall_above_the_map(): void
    {
        $html = $this->get('/local-events')->assertOk()->getContent();

        $this->assertStringContainsString('<canvas class="lights-snowfall pointer-events-none absolute inset-0 z-20 h-full w-full"', $html);
        $this->assertStringContainsString('data-snow-ledge', $html);
        $this->assertStringNotContainsString('events-snow', $html);
    }
}
