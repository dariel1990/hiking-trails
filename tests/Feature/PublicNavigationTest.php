<?php

namespace Tests\Feature;

use App\Models\LightsContest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The public header groups its links into "Explore" and "Things to Do"
 * dropdowns, keeps Home, Local Businesses and Towns top-level, and shows
 * the map as a button.
 */
class PublicNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_header_shows_grouped_navigation(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder([
                'Home',
                'Xplore',
                route('trails.index'),
                route('fishing-lakes.index'),
                route('trail-networks.index', ['type' => 'ski']),
                route('trail-networks.index', ['type' => 'mountain_biking']),
                'Things to Do',
                route('tours.index'),
                route('local-events.index'),
                route('businesses.public.index'),
                route('towns.index'),
                route('map'),
            ]);
    }

    public function test_christmas_lights_appears_under_things_to_do_with_live_badge_while_contest_runs(): void
    {
        LightsContest::factory()->create();

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder(['Things to Do', route('local-events.index'), route('christmas-lights'), 'Live']);
    }

    public function test_christmas_lights_is_hidden_without_a_contest(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee(route('christmas-lights'))
            ->assertDontSee('>Live<', false);
    }

    public function test_active_page_marks_its_dropdown_item_as_current(): void
    {
        $this->get(route('home'))->assertDontSee('aria-current="page"', false);

        $this->get(route('trails.index'))
            ->assertOk()
            ->assertSeeInOrder(['Xplore', route('trails.index'), 'aria-current="page"', 'Hiking Trails'], false);
    }

    public function test_trail_network_links_highlight_by_type(): void
    {
        $this->get(route('trail-networks.index', ['type' => 'ski']))
            ->assertOk()
            ->assertSeeInOrder([e(route('trail-networks.index', ['type' => 'ski'])), 'aria-current="page"', 'Ski Trails'], false);

        $this->get(route('trail-networks.index', ['type' => 'mountain_biking']))
            ->assertOk()
            ->assertSeeInOrder([e(route('trail-networks.index', ['type' => 'mountain_biking'])), 'aria-current="page"', 'Mountain Bike Trails'], false);
    }
}
