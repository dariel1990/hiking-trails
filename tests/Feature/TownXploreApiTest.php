<?php

namespace Tests\Feature;

use App\Models\Town;
use App\Models\TownSection;
use App\Models\Trail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * GET /api/towns/{town}/xplore — the branded page's content for the apps.
 */
class TownXploreApiTest extends TestCase
{
    use RefreshDatabase;

    private function makeTown(array $attributes = []): Town
    {
        return Town::factory()->branded('houston')->create(array_merge([
            'name' => 'Houston',
            'slug' => 'houston-bc',
            'color' => '#C2410C',
            'logo' => 'images/towns/placeholders/houston-logo.svg',
        ], $attributes));
    }

    public function test_it_returns_branding_and_sections_without_an_app_key(): void
    {
        $town = $this->makeTown();
        TownSection::factory()->for($town)->create(['title' => 'Fish', 'anchor' => 'fish', 'sort_order' => 1]);
        TownSection::factory()->for($town)->create(['title' => 'Hike', 'anchor' => 'hike', 'sort_order' => 0, 'body' => '**Great** trails.']);
        TownSection::factory()->for($town)->hidden()->create(['title' => 'Hidden', 'anchor' => 'hidden']);

        $this->getJson('/api/towns/houston-bc/xplore')
            ->assertOk()
            ->assertJsonPath('data.title', 'Xplore Houston')
            ->assertJsonPath('data.web_url', url('/houston'))
            ->assertJsonPath('data.branding.colors.primary', '#C2410C')
            ->assertJsonPath('data.branding.logo_url', asset('images/towns/placeholders/houston-logo.svg'))
            ->assertJsonPath('data.branding.logo_on_dark_url', null)
            ->assertJsonPath('data.sections.0.anchor', 'hike')
            ->assertJsonPath('data.sections.0.body_html', '<p><strong>Great</strong> trails.</p>')
            ->assertJsonPath('data.sections.0.app_link.url', route('map', ['town' => 'houston-bc']))
            ->assertJsonPath('data.sections.1.anchor', 'fish')
            ->assertJsonCount(2, 'data.sections')
            ->assertJsonStructure(['data' => [
                'id', 'name', 'slug', 'title', 'welcome_line', 'web_url', 'map_url',
                'branding' => ['colors' => ['primary', 'secondary', 'accent'], 'logo_url', 'hero_image_url'],
                'contact' => ['phone', 'email', 'address', 'website_url'],
                'app_stores' => ['app_store_url', 'google_play_url'],
                'sections' => [['id', 'anchor', 'title', 'icon', 'body_html', 'images', 'app_link', 'external_link', 'listing_type', 'items']],
            ]]);
    }

    public function test_the_landing_path_also_works_as_the_identifier(): void
    {
        $this->makeTown();

        $this->getJson('/api/towns/houston/xplore')->assertOk()->assertJsonPath('data.slug', 'houston-bc');
    }

    public function test_listing_items_are_included(): void
    {
        $town = $this->makeTown();
        Trail::create([
            'town_id' => $town->id,
            'name' => 'Buck Flats Trail',
            'description' => 'Test',
            'location_type' => 'trail',
            'geometry_type' => 'linestring',
            'status' => 'active',
            'difficulty_level' => 2,
            'distance_km' => 4.5,
            'elevation_gain_m' => 50,
            'estimated_time_hours' => 1,
            'trail_type' => 'loop',
            'start_coordinates' => [54.4, -126.6],
        ]);
        TownSection::factory()->for($town)->listing(TownSection::LISTING_TRAILS)->create(['anchor' => 'hike']);

        $this->getJson('/api/towns/houston-bc/xplore')
            ->assertOk()
            ->assertJsonPath('data.sections.0.items.0.name', 'Buck Flats Trail')
            ->assertJsonPath('data.sections.0.items.0.type', 'trail')
            ->assertJsonPath('data.sections.0.items.0.distance_km', 4.5);
    }

    public function test_it_is_a_404_for_unknown_inactive_or_unbranded_towns(): void
    {
        $this->getJson('/api/towns/nowhere/xplore')->assertNotFound();

        $this->makeTown(['is_active' => false]);
        $this->getJson('/api/towns/houston-bc/xplore')->assertNotFound();

        Town::factory()->create(['slug' => 'telkwa-bc']);
        $this->getJson('/api/towns/telkwa-bc/xplore')->assertNotFound();
    }
}
