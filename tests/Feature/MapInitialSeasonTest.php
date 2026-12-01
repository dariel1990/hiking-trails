<?php

namespace Tests\Feature;

use App\Models\ActivityType;
use App\Models\Trail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * "View on Interactive Map" (/map?trail=...) opens the map on the season the trail or
 * lake shows under, so a winter-only one isn't hidden behind the default Summer tab.
 */
class MapInitialSeasonTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  list<string>  $activitySeasons
     */
    private function makeTrail(string $slug, string $locationType, array $activitySeasons = [], bool $activitiesActive = true): Trail
    {
        $trail = Trail::create([
            'name' => ucwords(str_replace('-', ' ', $slug)),
            'slug' => $slug,
            'description' => 'Used in tests.',
            'location_type' => $locationType,
            'geometry_type' => $locationType === 'trail' ? 'linestring' : 'point',
            'status' => 'active',
            'difficulty_level' => 2,
            'distance_km' => 3,
            'elevation_gain_m' => 50,
            'estimated_time_hours' => 1,
            'trail_type' => 'loop',
            'start_coordinates' => [54.78, -127.17],
        ]);

        foreach ($activitySeasons as $index => $season) {
            $trail->activities()->attach(ActivityType::create([
                'name' => "{$slug} activity {$index}",
                'slug' => "{$slug}-activity-{$index}",
                'icon' => '⛷️',
                'color' => '#3b82f6',
                'is_active' => $activitiesActive,
                'season_applicable' => $season,
            ])->id);
        }

        return $trail;
    }

    private function assertMapOpensOn(string $season, ?string $trailSlug): void
    {
        $html = $this->get(route('map', array_filter(['trail' => $trailSlug])))->assertOk()->getContent();

        $this->assertStringContainsString("this.currentSeason = '{$season}';", $html);
        $this->assertMatchesRegularExpression('/data-season="'.$season.'" class="season-btn active /', $html);
        $other = $season === 'summer' ? 'winter' : 'summer';
        $this->assertMatchesRegularExpression('/data-season="'.$other.'" class="season-btn  flex/', $html);
    }

    public function test_a_winter_only_trail_opens_the_map_on_winter(): void
    {
        $this->makeTrail('snowshoe-loop', 'trail', ['winter']);

        $this->assertMapOpensOn('winter', 'snowshoe-loop');
    }

    public function test_an_ice_fishing_lake_opens_the_map_on_winter(): void
    {
        $this->makeTrail('ice-lake', 'fishing_lake', ['winter']);

        $this->assertMapOpensOn('winter', 'ice-lake');
    }

    public function test_items_shown_in_summer_keep_the_summer_default(): void
    {
        $this->makeTrail('summer-trail', 'trail', ['summer']);
        $this->makeTrail('mixed-trail', 'trail', ['summer', 'winter']);
        $this->makeTrail('year-round-lake', 'fishing_lake', ['both', 'winter']);
        $this->makeTrail('plain-lake', 'fishing_lake');

        foreach (['summer-trail', 'mixed-trail', 'year-round-lake', 'plain-lake'] as $slug) {
            $this->assertMapOpensOn('summer', $slug);
        }
    }

    public function test_inactive_winter_activities_do_not_switch_the_season(): void
    {
        $this->makeTrail('retired-ski-trail', 'trail', ['winter'], activitiesActive: false);

        $this->assertMapOpensOn('summer', 'retired-ski-trail');
    }

    public function test_a_linked_lake_opens_the_fishing_tab_once_on_arrival(): void
    {
        $this->makeTrail('ice-lake', 'fishing_lake', ['winter']);

        $html = $this->get(route('map', ['trail' => 'ice-lake']))->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            "/if \(!this\._urlTrailTabActivated\) \{\s*this\._urlTrailTabActivated = true;\s*this\.activateLocationTab\(trail\.location_type === 'fishing_lake' \? 'fishing_lake' : 'trail'\);\s*\}\s*this\.focusOnTrail\(trail/",
            $html,
            'The tab switches before the lake is focused, since a tab click closes open panels.',
        );
    }

    public function test_the_map_defaults_to_summer_without_a_trail_or_with_an_unknown_one(): void
    {
        $this->assertMapOpensOn('summer', null);
        $this->assertMapOpensOn('summer', 'no-such-trail');
    }
}
