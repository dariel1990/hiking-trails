<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_home_page_links_to_events(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(route('local-events.index'), false)
            ->assertSee('Events');
    }

    public function test_home_hero_fits_below_the_header_and_shows_the_map(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('min-h-[calc(100vh-5rem)]', false)
            ->assertSee('<div id="hero-map" class="w-full h-full"></div>', false)
            ->assertDontSee('bg-black bg-opacity-50 z-20', false)
            ->assertSee('What do you want to do?')
            ->assertDontSee('Explore the Map')
            ->assertSee('bg-accent-500', false);
    }

    public function test_home_hero_uses_no_gradients(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $heroStart = strpos($html, '<section class="relative min-h-[calc(100vh-5rem)]');
        $this->assertNotFalse($heroStart);
        $hero = substr($html, $heroStart, strpos($html, '</section>', $heroStart) - $heroStart);

        $this->assertStringNotContainsString('gradient', $hero);
        $this->assertStringContainsString('bg-forest-900', $hero);
        $this->assertStringContainsString('<span class="text-accent-500 text-shadow-lg">', $hero);
    }

    public function test_home_hero_map_uses_3d_terrain(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee("style: 'mapbox://styles/mapbox/standard'", false)
            ->assertSee('pitch: 65,', false)
            ->assertSee("heroMap.setTerrain({ source: 'mapbox-dem'", false)
            ->assertSee('prefers-reduced-motion: reduce', false)
            ->assertDontSee('.addTo(heroMap)', false);
    }
}
