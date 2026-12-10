<?php

namespace Tests\Feature;

use App\Models\Town;
use App\Models\User;
use App\Support\TownLandingPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The branded pages live at the site root (/houston), so they must never
 * shadow a real page and must 404 cleanly when not live.
 */
class TownXploreRoutingTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_landing_path_serves_the_branded_page(): void
    {
        Town::factory()->branded('houston')->create(['name' => 'Houston']);

        $this->get('/houston')
            ->assertOk()
            ->assertViewIs('towns.xplore')
            ->assertSee('Xplore', false);
    }

    public function test_the_master_switch_turns_off_the_page_api_and_links(): void
    {
        config(['towns.xplore_pages_enabled' => false]);
        $town = Town::factory()->branded('houston')->create(['name' => 'Houston']);

        $this->assertFalse($town->hasBrandedPage());
        $this->get('/houston')->assertNotFound();
        $this->getJson("/api/towns/{$town->slug}/xplore")->assertNotFound();
        $this->get(route('towns.show', $town))
            ->assertOk()
            ->assertDontSee('/houston"', false);
    }

    public function test_the_master_switch_keeps_the_admin_sections_editable(): void
    {
        config(['towns.xplore_pages_enabled' => false]);
        $town = Town::factory()->branded('houston')->create(['name' => 'Houston']);
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get(route('admin.towns.sections.index', $town))
            ->assertOk()
            ->assertDontSee('href="'.url('/houston').'"', false);
    }

    public function test_an_unknown_path_is_a_404(): void
    {
        Town::factory()->branded('houston')->create(['name' => 'Houston']);

        $this->get('/not-a-town')->assertNotFound();
    }

    public function test_paths_with_uppercase_or_dots_do_not_match_the_town_route(): void
    {
        Town::factory()->branded('houston')->create(['name' => 'Houston']);

        $this->get('/Houston')->assertNotFound();
        $this->get('/houston.php')->assertNotFound();
    }

    public function test_a_town_with_branding_disabled_is_a_404(): void
    {
        Town::factory()->branded('houston')->create(['name' => 'Houston', 'branding_enabled' => false]);

        $this->get('/houston')->assertNotFound();
    }

    public function test_an_inactive_town_is_a_404(): void
    {
        Town::factory()->branded('houston')->inactive()->create(['name' => 'Houston']);

        $this->get('/houston')->assertNotFound();
    }

    public function test_existing_pages_still_win_over_the_town_route(): void
    {
        $this->get('/hiking-trails')->assertOk()->assertViewIs('towns.index');
        $this->get('/up')->assertOk();
    }

    public function test_existing_route_segments_and_public_folders_are_reserved(): void
    {
        foreach (['map', 'trails', 'hiking-trails', 'admin', 'api', 'login', 'images', 'storage', 'build', 'up'] as $path) {
            $this->assertTrue(TownLandingPath::isReserved($path), "/{$path} should be reserved");
        }

        $this->assertFalse(TownLandingPath::isReserved('houston'));
        $this->assertFalse(TownLandingPath::isReserved('burns-lake'));
    }

    public function test_the_admin_cannot_save_a_landing_path_that_collides_with_a_page(): void
    {
        $town = Town::factory()->create(['name' => 'Houston']);

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->put(route('admin.towns.update', $town), [
                'name' => 'Houston',
                'province' => 'British Columbia',
                'province_code' => 'BC',
                'latitude' => 54.3986,
                'longitude' => -126.6470,
                'radius_km' => 40,
                'map_zoom' => 11,
                'landing_path' => 'map',
            ])
            ->assertSessionHasErrors('landing_path');

        $this->assertNull($town->fresh()->landing_path);
    }
}
