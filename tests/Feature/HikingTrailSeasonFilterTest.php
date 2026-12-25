<?php

namespace Tests\Feature;

use App\Models\ActivityType;
use App\Models\Town;
use App\Models\Trail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Summer / Winter tabs on /trails, matching the fishing lakes page.
 */
class HikingTrailSeasonFilterTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeTrail(string $name, ?ActivityType $activity = null, array $attributes = []): Trail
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

        if ($activity) {
            $trail->activities()->attach($activity->id);
        }

        return $trail;
    }

    private function activity(string $slug, string $season): ActivityType
    {
        return ActivityType::create([
            'name' => ucwords(str_replace('-', ' ', $slug)),
            'slug' => $slug,
            'icon' => '🥾',
            'color' => '#3b82f6',
            'is_active' => true,
            'season_applicable' => $season,
        ]);
    }

    private function makeTrails(): void
    {
        $this->makeTrail('Hiking Route', $this->activity('hiking', 'summer'));
        $this->makeTrail('Snowshoe Route', $this->activity('snowshoeing', 'winter'));
        $this->makeTrail('Walking Route', $this->activity('walking', 'both'));
        $this->makeTrail('Winter Pick Route', null, ['best_seasons' => ['Winter']]);
        $this->makeTrail('Mystery Route');
    }

    public function test_summer_lists_summer_trails_but_not_winter_ones(): void
    {
        $this->makeTrails();

        $this->get(route('trails.index', ['season' => 'summer']))
            ->assertOk()
            ->assertSee('Hiking Route')
            ->assertSee('Walking Route')
            ->assertSee('Mystery Route')
            ->assertDontSee('Snowshoe Route')
            ->assertDontSee('Winter Pick Route');
    }

    public function test_winter_lists_winter_trails_but_not_summer_ones(): void
    {
        $this->makeTrails();

        $this->get(route('trails.index', ['season' => 'winter']))
            ->assertOk()
            ->assertSee('Snowshoe Route')
            ->assertSee('Walking Route')
            ->assertSee('Winter Pick Route')
            ->assertSee('Mystery Route')
            ->assertDontSee('Hiking Route');
    }

    public function test_summer_is_the_default_also_for_old_season_links(): void
    {
        $this->makeTrails();

        foreach ([[], ['season' => 'spring']] as $query) {
            $html = $this->get(route('trails.index', $query))
                ->assertOk()
                ->assertSee('Hiking Route')
                ->assertDontSee('Snowshoe Route')
                ->getContent();

            $this->assertMatchesRegularExpression('/aria-current="page"[^>]*>\s*☀️ Summer/u', $html);
        }
    }

    public function test_the_tabs_sit_in_the_list_header_and_keep_other_filters(): void
    {
        Town::factory()->create(['slug' => 'houston-bc']);

        $html = $this->get(route('trails.index', ['season' => 'winter', 'town' => 'houston-bc', 'hiking_page' => 2]))
            ->assertOk()
            ->getContent();

        $this->assertSame(1, substr_count($html, 'aria-label="Hiking season"'));
        $this->assertMatchesRegularExpression('/<h3[^>]*>Hiking Trails<\/h3>.*aria-label="Hiking season".*x-ref="grid"/su', $html);
        $this->assertMatchesRegularExpression('/aria-current="page"[^>]*>\s*❄️ Winter/u', $html);
        $this->assertStringContainsString('href="'.e(route('trails.index').'?town=houston-bc&season=summer').'"', $html);
        $this->assertStringContainsString("@click.prevent=\"setSeason('summer')\"", $html);
        $this->assertStringContainsString('hikingTrailsPage(', $html);
    }

    public function test_the_season_rides_along_with_the_filters_form_without_a_dropdown(): void
    {
        $html = $this->get(route('trails.index', ['season' => 'winter']))->assertOk()->getContent();

        $this->assertStringContainsString('<input type="hidden" name="season" id="filter-season" value="winter"', $html);
        $this->assertStringNotContainsString('<select name="season"', $html);
        $this->assertStringNotContainsString('Remove Season filter', $html);
    }

    public function test_the_list_endpoint_returns_totals_and_keeps_the_season(): void
    {
        $this->makeTrails();

        $response = $this->getJson(route('trails.index', ['season' => 'winter', 'ajax_type' => 'hiking', 'hiking_page' => 1]))
            ->assertOk()
            ->assertJson(['total' => 4, 'count' => 4, 'has_more' => false]);

        $this->assertStringContainsString('Snowshoe Route', $response->json('html'));
        $this->assertStringNotContainsString('Hiking Route', $response->json('html'));
    }

    public function test_empty_season_explains_and_offers_the_other_season(): void
    {
        $this->makeTrail('Hiking Route', $this->activity('hiking', 'summer'));

        $this->get(route('trails.index', ['season' => 'winter']))
            ->assertOk()
            ->assertSee('No trails are listed for winter hiking yet.')
            ->assertSee('See summer trails');
    }

    public function test_headings_name_the_activity_picked_in_the_filters(): void
    {
        $this->makeTrails();

        $this->get(route('trails.index', ['activity' => 'snowshoeing', 'season' => 'winter']))
            ->assertOk()
            ->assertSee('Discover Snowshoeing Trails')
            ->assertSee('Ethical Snowshoeing Trails')
            ->assertDontSee('Ethical Hiking Trails');

        foreach ([[], ['activity' => 'unknown']] as $query) {
            $this->get(route('trails.index', $query))
                ->assertOk()
                ->assertSee('Discover Hiking Trails')
                ->assertSee('Ethical Hiking Trails');
        }
    }
}
