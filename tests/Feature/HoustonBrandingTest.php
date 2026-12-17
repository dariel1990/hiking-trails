<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\Tour;
use App\Models\Town;
use App\Models\TownSection;
use App\Models\Trail;
use App\Support\TownLandingPath;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The live /houston page in the District of Houston's own branding, which was
 * signed off at /houston-draft.
 */
class HoustonBrandingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['towns.xplore_pages_enabled' => true]);
    }

    /** What the seeder gave Houston before the District's branding arrived. */
    private const PLACEHOLDER_BRANDING = [
        'color' => '#C2410C',
        'color_secondary' => '#1F3A2E',
        'color_accent' => '#F2B33D',
        'logo' => 'images/towns/placeholders/houston-logo.svg',
        'welcome_line' => 'Steelhead rivers, waterfall back roads and forest trails, right off Highway 16.',
        'contact_phone' => '250-555-0142',
        'contact_email' => null,
        'contact_address' => 'Houston, BC V0J 1Z0',
    ];

    public function test_the_migration_puts_the_districts_branding_on_the_live_page(): void
    {
        $town = Town::factory()->branded('houston')->create(['name' => 'Houston', 'slug' => 'houston-bc'] + self::PLACEHOLDER_BRANDING);

        $this->brandingMigration()->up();

        $this->get('/houston')
            ->assertOk()
            ->assertSee('--brand-primary: #485D53;', false)
            ->assertSee('--brand-secondary: #282829;', false)
            ->assertSee('--brand-accent: #ACE3EF;', false)
            ->assertSee('250-845-2238')
            ->assertSee('doh@houston.ca')
            ->assertSee('3367 12th Street, PO Box 370, Houston, BC V0J 1Z0')
            ->assertSee('Naturally Amazing')
            ->assertSee("traditional territories of the Wet'suwet'en people", false)
            ->assertSee(asset('images/towns/houston/logo.png'), false)
            ->assertDontSee('noindex', false)
            ->assertDontSee('Not live and not indexed');
        $this->assertFileExists(public_path('images/towns/houston/logo.png'));

        $this->brandingMigration()->down();
        $this->assertEquals(self::PLACEHOLDER_BRANDING, $town->fresh()->only(array_keys(self::PLACEHOLDER_BRANDING)));
    }

    public function test_the_migration_keeps_what_an_admin_already_changed(): void
    {
        $town = Town::factory()->branded('houston')->create(
            ['name' => 'Houston', 'slug' => 'houston-bc', 'color' => '#123456', 'logo' => 'towns/3/own.png'] + self::PLACEHOLDER_BRANDING
        );

        $this->brandingMigration()->up();

        $town->refresh();
        $this->assertSame('#123456', $town->color);
        $this->assertSame('towns/3/own.png', $town->logo);
        $this->assertSame('250-845-2238', $town->contact_phone);
    }

    public function test_houstons_look_stays_off_other_towns(): void
    {
        Town::factory()->branded('burns-lake')->create(['name' => 'Burns Lake']);

        $this->get('/burns-lake')
            ->assertOk()
            ->assertDontSee("Wet'suwet'en", false)
            ->assertDontSee('text-transform: uppercase; letter-spacing: -0.02em', false);
    }

    public function test_the_logo_migration_gives_houston_its_xplore_logos(): void
    {
        $town = Town::factory()->branded('houston')->create(['name' => 'Houston', 'slug' => 'houston-bc', 'logo' => 'images/towns/houston/logo.png']);
        $migration = $this->logoMigration();
        $migration->down();
        $migration->up();

        $town->refresh();
        $this->assertSame('images/towns/houston/xplore-houston-logo.png', $town->logo);
        $this->assertSame('images/towns/houston/xplore-houston-logo-white.png', $town->logo_on_dark);
        $this->assertFileExists(public_path($town->logo));
        $this->assertFileExists(public_path($town->logo_on_dark));

        $this->get('/houston')
            ->assertOk()
            ->assertSee('<link rel="icon" href="'.asset('images/towns/houston/xplore-houston-logo.png').'">', false)
            ->assertSeeInOrder(['<header', 'has-logo-on-dark', asset('images/towns/houston/xplore-houston-logo-white.png'), '</header>'], false)
            ->assertSeeInOrder(['<footer', asset('images/towns/houston/xplore-houston-logo-white.png'), '</footer>'], false)
            ->assertSee('.xplore-houston > header .has-logo-on-dark .xplore-logo { display: none; }', false);

        $migration->down();
        $this->assertSame('images/towns/houston/logo.png', $town->fresh()->logo);
        $migration->up();
    }

    public function test_the_logo_migration_keeps_a_logo_an_admin_uploaded(): void
    {
        $town = Town::factory()->branded('houston')->create(['name' => 'Houston', 'slug' => 'houston-bc']);
        $migration = $this->logoMigration();
        $migration->down();
        $town->forceFill(['logo' => 'towns/3/own.png'])->save();

        $migration->up();
        $this->assertSame('towns/3/own.png', $town->fresh()->logo);
        $this->assertSame('images/towns/houston/xplore-houston-logo-white.png', $town->fresh()->logo_on_dark);

        $migration->down();
        $this->assertSame('towns/3/own.png', $town->fresh()->logo);
        $migration->up();
    }

    public function test_the_logo_migration_leaves_other_towns_alone(): void
    {
        $burnsLake = Town::factory()->branded('burns-lake')->create(['name' => 'Burns Lake', 'slug' => 'burns-lake-bc', 'logo' => 'images/towns/houston/logo.png']);
        $migration = $this->logoMigration();
        $migration->down();
        $migration->up();

        $burnsLake->refresh();
        $this->assertSame('images/towns/houston/logo.png', $burnsLake->logo);
        $this->assertNull($burnsLake->logo_on_dark);
    }

    private function logoMigration(): Migration
    {
        return require glob(database_path('migrations/*_add_logo_on_dark_to_towns_table.php'))[0];
    }

    private function brandingMigration(): Migration
    {
        return require glob(database_path('migrations/*_apply_district_branding_to_houston.php'))[0];
    }

    public function test_the_page_shows_top_picks_as_a_carousel_and_the_live_page_does_not(): void
    {
        $town = Town::factory()->branded('houston')->create(['name' => 'Houston']);
        TownSection::factory()->for($town)->create(['title' => 'Hike', 'anchor' => 'hike', 'listing_type' => TownSection::LISTING_TRAILS]);
        Trail::create([
            'town_id' => $town->id,
            'name' => 'Aitken Falls Trail',
            'description' => 'A trail used in tests.',
            'location_type' => 'trail',
            'geometry_type' => 'linestring',
            'difficulty_level' => 2,
            'distance_km' => 2.1,
            'elevation_gain_m' => 50,
            'estimated_time_hours' => 1,
            'trail_type' => 'loop',
            'start_coordinates' => [54.4, -126.6],
            'status' => 'active',
        ]);

        $this->get('/houston')
            ->assertOk()
            ->assertSeeInOrder(['aria-roledescription="carousel"', 'Aitken Falls Trail', 'Next: Top picks: Hike'], false)
            ->assertDontSee('class="xplore-rail', false);
    }

    public function test_the_page_lists_houstons_own_tours_and_facilities(): void
    {
        $town = Town::factory()->branded('houston')->create(['name' => 'Houston']);
        $other = Town::factory()->create(['name' => 'Smithers']);
        $tour = ['tour_type' => 'waterfalls', 'is_active' => true];
        $waterfalls = Tour::create($tour + ['town_id' => $town->id, 'title' => 'Houston Waterfalls Tour', 'slug' => 'houston-waterfalls-tour']);
        $waterfalls->stops()->create(['stop_order' => 1, 'stop_label' => 'Byman Falls']);
        Tour::create($tour + ['town_id' => $other->id, 'title' => 'Smithers Art Tour', 'slug' => 'smithers-art-tour']);
        Tour::create(['is_active' => false] + $tour + ['town_id' => $town->id, 'title' => 'Unfinished Tour', 'slug' => 'unfinished-tour']);

        $place = ['facility_type' => 'point_of_interest', 'latitude' => 54.4, 'longitude' => -126.6, 'is_active' => true];
        $centre = Facility::create($place + ['town_id' => $town->id, 'name' => 'Houston Visitor Centre']);
        Facility::create($place + ['town_id' => $other->id, 'name' => 'Smithers Station']);
        Facility::create(['is_active' => false] + $place + ['town_id' => $town->id, 'name' => 'Closed Shelter']);

        $this->get('/houston')
            ->assertOk()
            ->assertSeeInOrder([
                'href="#tours"', 'href="#facilities"',
                'id="tours"', 'Houston Waterfalls Tour', '1 stop', 'Byman Falls', e(route('map', ['tour' => 'houston-waterfalls-tour', 'town' => $town->slug])),
                'id="facilities"', e(route('map', ['facility' => $centre->id, 'from' => 'houston'])), 'Point of Interest', 'Houston Visitor Centre',
            ], false)
            ->assertDontSee('Smithers Art Tour')
            ->assertDontSee('Unfinished Tour')
            ->assertDontSee('Smithers Station')
            ->assertDontSee('Closed Shelter');
    }

    public function test_only_houstons_own_facility_skips_the_pro_sign_up_on_the_map(): void
    {
        $houston = Town::factory()->branded('houston')->create(['name' => 'Houston']);
        $burnsLake = Town::factory()->branded('burns-lake')->create(['name' => 'Burns Lake']);
        $place = ['facility_type' => 'point_of_interest', 'latitude' => 54.4, 'longitude' => -126.6, 'is_active' => true];
        $centre = Facility::create($place + ['town_id' => $houston->id, 'name' => 'Houston Visitor Centre']);
        $other = Facility::create($place + ['town_id' => $burnsLake->id, 'name' => 'Burns Lake Museum']);

        $this->get($houston->facilityMapUrl($centre))->assertOk()->assertViewHas('freeFacilityId', $centre->id);

        $this->assertStringNotContainsString('from=', $burnsLake->facilityMapUrl($other));

        foreach ([
            ['facility' => $centre->id],
            ['facility' => $other->id, 'from' => 'houston'],
            ['facility' => $other->id, 'from' => 'burns-lake'],
            ['facility' => 'abc', 'from' => 'houston'],
            ['facility' => [$centre->id], 'from' => ['houston']],
            [],
        ] as $query) {
            $this->get(route('map', $query))->assertOk()->assertViewHas('freeFacilityId', null);
        }
    }

    public function test_the_map_navigation_takes_on_the_branding_of_the_town_it_is_opened_for(): void
    {
        $houston = Town::factory()->branded('houston')->create(['name' => 'Houston', 'slug' => 'houston-bc']);
        $smithers = Town::factory()->create(['name' => 'Smithers', 'slug' => 'smithers-bc']);
        $switchedOff = Town::factory()->branded('burns-lake')->create(['name' => 'Burns Lake', 'slug' => 'burns-lake-bc', 'branding_enabled' => false]);
        TownSection::factory()->for($houston)->create(['title' => 'Hike', 'anchor' => 'hike', 'sort_order' => 1]);
        TownSection::factory()->for($houston)->create(['title' => 'Fish', 'anchor' => 'fish', 'sort_order' => 2]);
        TownSection::factory()->for($houston)->create(['title' => 'Hidden', 'anchor' => 'hidden', 'is_visible' => false]);
        Tour::create(['tour_type' => 'waterfalls', 'is_active' => true, 'town_id' => $houston->id, 'title' => 'Houston Waterfalls Tour', 'slug' => 'houston-waterfalls-tour']);

        foreach ([['town' => 'houston-bc'], ['facility' => 1, 'from' => 'houston']] as $query) {
            $this->get(route('map', $query))
                ->assertOk()
                ->assertSee('data-town-brand="'.$houston->id.'"', false)
                ->assertSee('data-nav-town="'.$houston->id.'"', false)
                ->assertSee('class="xplore-town xplore-houston site-nav-town"', false)
                ->assertSeeInOrder([
                    'href="'.$houston->landingUrl().'#hike"',
                    'href="'.$houston->landingUrl().'#fish"',
                    'href="'.$houston->landingUrl().'#tours"',
                ], false)
                ->assertDontSee('#hidden"', false)
                ->assertDontSee('#facilities"', false)
                ->assertDontSee('Open the map')
                ->assertSeeInOrder(['href="'.$houston->landingUrl().'#tours"', 'data-main-site-link', 'Back to '.e(setting('site_name'))], false)
                ->assertDontSee('mx-auto max-w-6xl', false)
                ->assertSee('.xplore-houston > header', false);
        }

        foreach ([[], ['town' => 'smithers-bc'], ['town' => 'burns-lake-bc'], ['town' => 'nowhere'], ['town' => ['houston-bc']]] as $query) {
            $this->get(route('map', $query))
                ->assertOk()
                ->assertSee('id="site-nav" data-town-brand=""', false)
                ->assertDontSee('data-nav-town="'.$smithers->id.'"', false)
                ->assertDontSee('data-nav-town="'.$switchedOff->id.'"', false);
        }
    }

    public function test_a_tour_opened_from_the_houston_page_keeps_houston_active_on_the_map(): void
    {
        $houston = Town::factory()->branded('houston')->create(['name' => 'Houston', 'slug' => 'houston-bc']);

        $this->get(route('map', ['tour' => 'houston-waterfalls-tour', 'town' => 'houston-bc']))
            ->assertOk()
            ->assertSee('data-town-brand="'.$houston->id.'"', false);
    }

    public function test_phones_get_a_home_button_beside_the_map_search_except_inside_the_app(): void
    {
        $this->get(route('map'))
            ->assertOk()
            ->assertSeeInOrder(['id="mobile-search-bar"', 'href="'.route('home').'" aria-label="Home"', 'id="mobile-search-trigger"'], false);

        $this->withHeader('User-Agent', 'Mozilla/5.0 (Linux; Android 14; wv) XploreSmithersApp')
            ->get(route('map'))
            ->assertOk()
            ->assertDontSee('aria-label="Home" title="Home"', false);
    }

    public function test_other_pages_keep_the_normal_navigation(): void
    {
        Town::factory()->branded('houston')->create(['name' => 'Houston', 'slug' => 'houston-bc']);

        $this->get('/trails?town=houston-bc')
            ->assertOk()
            ->assertSee('id="site-nav" data-town-brand=""', false)
            ->assertDontSee('data-nav-town', false);
    }

    public function test_the_page_hides_tours_and_facilities_when_there_are_none(): void
    {
        Town::factory()->branded('houston')->create(['name' => 'Houston']);

        $this->get('/houston')
            ->assertOk()
            ->assertDontSee('#tours', false)
            ->assertDontSee('#facilities', false);
    }

    public function test_the_old_draft_address_goes_to_the_live_page(): void
    {
        $this->get('/houston-draft')->assertRedirect('/houston');
    }

    public function test_houston_draft_is_reserved_as_a_landing_path(): void
    {
        $this->assertTrue(TownLandingPath::isReserved('houston-draft'));
    }
}
