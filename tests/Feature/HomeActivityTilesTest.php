<?php

namespace Tests\Feature;

use App\Models\ActivityType;
use App\Models\Trail;
use App\Models\TrailNetwork;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The "What do you want to do?" tiles in the home page hero.
 */
class HomeActivityTilesTest extends TestCase
{
    use RefreshDatabase;

    public function test_main_activities_link_to_their_pages(): void
    {
        $this->makeTrail('Bike Trail', $this->activity('Mountain Biking', 'mountain-biking'));
        $this->makeTrail('Quiet Lake', $this->activity('Fishing', 'fishing'), ['location_type' => 'fishing_lake']);
        $this->makeNetwork('nordic_skiing');

        $this->assertSame([
            'Hiking' => route('trails.index'),
            'Biking' => route('trails.index', ['activity' => 'mountain-biking']),
            'Skiing' => route('trail-networks.index', ['type' => 'ski']),
            'Fishing' => route('fishing-lakes.index'),
        ], $this->tiles());
    }

    public function test_only_hiking_shows_when_nothing_else_is_available(): void
    {
        $this->makeNetwork('nordic_skiing', isActive: false);

        $this->assertSame(['Hiking'], array_keys($this->tiles()));
    }

    public function test_grouped_activities_do_not_get_their_own_tile(): void
    {
        foreach (['hiking', 'mountain-biking', 'cross-country-skiing', 'downhill-skiing', 'back-country-skiing', 'fishing', 'ice-fishing'] as $slug) {
            $this->makeTrail("Trail {$slug}", $this->activity($slug, $slug));
        }

        $this->assertSame(['Hiking', 'Biking'], array_keys($this->tiles()));
    }

    public function test_other_activities_with_trails_follow_the_main_ones_including_new_ones(): void
    {
        $this->makeTrail('River Run', $this->activity('Kayak', 'kayak'));
        $this->makeTrail('Cliff', $this->activity('Climbing', 'climbing', 'both'));

        $this->assertSame([
            'Hiking' => route('trails.index'),
            'Climbing' => route('trails.index', ['activity' => 'climbing']),
            'Kayak' => route('trails.index', ['activity' => 'kayak']),
        ], $this->tiles());
    }

    public function test_winter_activities_open_the_winter_list(): void
    {
        $this->makeTrail('Frozen Route', $this->activity('Snowshoeing', 'snowshoeing', 'winter'));

        $url = $this->tiles()['Snowshoeing'];

        $this->assertStringContainsString('season=winter', $url);
        $this->get($url)->assertOk()->assertSee('Frozen Route');
    }

    public function test_activities_without_open_trails_are_hidden(): void
    {
        $this->activity('Camping', 'camping');
        $this->makeTrail('Closed', $this->activity('Offroad', 'offroad'), ['status' => 'closed']);
        $this->makeTrail('Lake Only', $this->activity('Swimming', 'swimming'), ['location_type' => 'fishing_lake']);
        $this->makeTrail('Off', $this->activity('Kayak', 'kayak', isActive: false));
        $this->makeTrail('Hidden Network', $this->activity('Fat Biking', 'fat-biking'), [
            'trail_network_id' => $this->makeNetwork('mountain_biking', isActive: false)->id,
        ]);

        $this->assertSame(['Hiking', 'Fishing'], array_keys($this->tiles()));
    }

    /**
     * @return array<string, string> Tile URLs keyed by label, in display order.
     */
    private function tiles(): array
    {
        $response = $this->get(route('home'))->assertOk();
        $tiles = array_column($response->viewData('activityTiles'), 'url', 'label');

        foreach ($tiles as $label => $url) {
            $response->assertSeeInOrder(['href="'.e($url).'"', $label], false);
        }

        return $tiles;
    }

    private function activity(string $name, string $slug, string $season = 'summer', bool $isActive = true): ActivityType
    {
        return ActivityType::create([
            'name' => $name,
            'slug' => $slug,
            'icon' => '🥾',
            'color' => '#3b82f6',
            'is_active' => $isActive,
            'season_applicable' => $season,
        ]);
    }

    private function makeNetwork(string $type, bool $isActive = true): TrailNetwork
    {
        return TrailNetwork::create([
            'network_name' => "Network {$type}",
            'slug' => "network-{$type}",
            'type' => $type,
            'season' => 'both',
            'latitude' => 54.78,
            'longitude' => -127.17,
            'is_active' => $isActive,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeTrail(string $name, ActivityType $activity, array $attributes = []): Trail
    {
        $trail = Trail::create(array_merge([
            'name' => $name,
            'description' => 'A trail used in tests.',
            'location_type' => 'trail',
            'geometry_type' => 'linestring',
            'status' => 'active',
            'difficulty_level' => 3,
            'distance_km' => 5,
            'elevation_gain_m' => 100,
            'estimated_time_hours' => 2,
            'trail_type' => 'loop',
            'start_coordinates' => [54.0, -127.0],
        ], $attributes));

        $trail->activities()->attach($activity->id);

        return $trail;
    }

    /**
     * Large phone text used to push the top of the page wider than the screen, cutting its edges.
     */
    public function test_home_hero_stays_within_the_screen_with_large_text(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('relative z-30 w-full min-w-0', false)
            ->assertSee('flex flex-wrap justify-center mt-4', false);
    }
}
