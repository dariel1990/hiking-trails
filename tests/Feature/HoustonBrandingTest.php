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
                'id="tours"', 'Houston Waterfalls Tour', '1 stop', 'Byman Falls', route('tours.show', 'houston-waterfalls-tour'),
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
