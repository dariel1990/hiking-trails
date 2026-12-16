<?php

namespace Tests\Feature;

use App\Models\Town;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeChooseTownTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_home_page_has_a_card_for_each_live_town_page(): void
    {
        Town::factory()->branded('houston')->create(['name' => 'Houston', 'sort_order' => 1, 'welcome_line' => 'Naturally Amazing.']);
        Town::factory()->branded('burns-lake')->create(['name' => 'Burns Lake', 'sort_order' => 2]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder([
                'data-continue-town="houston"', 'data-continue-town="burns-lake"',
                'Choose your town',
                'href="'.route('towns.xplore', 'houston').'"', 'Xplore Houston', 'Naturally Amazing.',
                'href="'.route('towns.xplore', 'burns-lake').'"', 'Xplore Burns Lake',
            ], false);
    }

    public function test_towns_without_a_live_page_are_left_out(): void
    {
        Town::factory()->branded('houston')->create(['name' => 'Houston']);
        Town::factory()->branded('burns-lake')->create(['name' => 'Burns Lake', 'branding_enabled' => false]);
        Town::factory()->branded('granisle')->inactive()->create(['name' => 'Granisle']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Xplore Houston')
            ->assertDontSee('Xplore Burns Lake')
            ->assertDontSee('Xplore Granisle');
    }

    public function test_the_section_is_hidden_when_no_town_page_is_live(): void
    {
        Town::factory()->create(['name' => 'Smithers']);

        $this->get(route('home'))->assertOk()->assertDontSee('Choose your town')->assertDontSee('data-continue-town', false);
    }

    public function test_the_section_is_hidden_when_town_pages_are_switched_off(): void
    {
        config(['towns.xplore_pages_enabled' => false]);
        Town::factory()->branded('houston')->create(['name' => 'Houston']);

        $this->get(route('home'))->assertOk()->assertDontSee('Choose your town')->assertDontSee('data-continue-town', false);
    }

    public function test_a_town_page_remembers_itself_for_the_home_page(): void
    {
        Town::factory()->branded('houston')->create(['name' => 'Houston']);

        $this->get('/houston')->assertOk()->assertSee("localStorage.setItem('xplore_town', 'houston')", false);
    }
}
