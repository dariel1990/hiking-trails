<?php

namespace Tests\Feature;

use App\Models\ActivityType;
use App\Models\Business;
use App\Models\Event;
use App\Models\Town;
use App\Models\TownSection;
use App\Models\Trail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TownXplorePageTest extends TestCase
{
    use RefreshDatabase;

    private function makeTown(array $attributes = []): Town
    {
        return Town::factory()->branded('houston')->at(54.3986, -126.6470)->create(array_merge([
            'name' => 'Houston',
            'slug' => 'houston-bc',
            'welcome_line' => 'Welcome to the Steelhead Capital.',
            'website_url' => 'https://houston.example',
            'color' => '#C2410C',
            'color_secondary' => '#1F3A2E',
            'color_accent' => '#F2B33D',
        ], $attributes));
    }

    private function makeTrail(Town $town, array $attributes = []): Trail
    {
        return Trail::create(array_merge([
            'town_id' => $town->id,
            'name' => 'Test Trail',
            'description' => 'A trail used in tests.',
            'location_type' => 'trail',
            'geometry_type' => 'linestring',
            'status' => 'active',
            'difficulty_level' => 3,
            'distance_km' => 5,
            'elevation_gain_m' => 100,
            'estimated_time_hours' => 2,
            'trail_type' => 'loop',
            'start_coordinates' => [(float) $town->latitude, (float) $town->longitude],
        ], $attributes));
    }

    public function test_it_renders_the_hero_menu_and_sections_in_order(): void
    {
        $town = $this->makeTown();
        TownSection::factory()->for($town)->create(['title' => 'Fish', 'anchor' => 'fish', 'sort_order' => 2]);
        TownSection::factory()->for($town)->create(['title' => 'Hike', 'anchor' => 'hike', 'sort_order' => 0]);
        TownSection::factory()->for($town)->create(['title' => 'Bike', 'anchor' => 'bike', 'sort_order' => 1]);

        $this->get('/houston')
            ->assertOk()
            ->assertSee('Welcome to the Steelhead Capital.')
            ->assertSeeInOrder(['href="#hike"', 'href="#bike"', 'href="#fish"'], false)
            ->assertSeeInOrder(['id="hike"', 'id="bike"', 'id="fish"'], false);
    }

    public function test_hidden_sections_are_left_out(): void
    {
        $town = $this->makeTown();
        TownSection::factory()->for($town)->create(['title' => 'Hike', 'anchor' => 'hike']);
        TownSection::factory()->for($town)->hidden()->create(['title' => 'Secret Spot', 'anchor' => 'secret']);

        $this->get('/houston')
            ->assertOk()
            ->assertDontSee('Secret Spot')
            ->assertDontSee('id="secret"', false);
    }

    public function test_each_section_has_the_app_and_website_buttons(): void
    {
        $town = $this->makeTown();
        TownSection::factory()->for($town)->create([
            'title' => 'Hike',
            'anchor' => 'hike',
            'external_url' => 'https://houston.example/trails',
        ]);
        TownSection::factory()->for($town)->create(['title' => 'Bike', 'anchor' => 'bike', 'external_url' => null]);

        $this->get('/houston')
            ->assertOk()
            ->assertSee('Explore Houston in the Xplore app')
            ->assertSee(route('map', ['town' => 'houston-bc']), false)
            ->assertSee('Visit Houston website')
            ->assertSee('https://houston.example/trails', false)
            // A section without its own link falls back to the town website.
            ->assertSee('href="https://houston.example"', false);
    }

    public function test_the_branding_colours_are_applied_as_css_variables(): void
    {
        $this->makeTown();

        $this->get('/houston')
            ->assertOk()
            ->assertSee('--brand-primary: #C2410C;', false)
            ->assertSee('--brand-secondary: #1F3A2E;', false)
            ->assertSee('--brand-accent: #F2B33D;', false);
    }

    public function test_missing_colours_fall_back_to_the_xplore_palette(): void
    {
        $this->makeTown(['color' => null, 'color_secondary' => null, 'color_accent' => null]);

        $this->get('/houston')
            ->assertOk()
            ->assertSee('--brand-primary: '.Town::DEFAULT_BRAND_COLORS['primary'].';', false);
    }

    public function test_it_has_seo_tags_and_a_canonical_url(): void
    {
        $this->makeTown(['meta_description' => 'Hike, bike and fish around Houston, BC.']);

        $this->get('/houston')
            ->assertOk()
            ->assertSee('<title>Xplore Houston', false)
            ->assertSee('<meta name="description" content="Hike, bike and fish around Houston, BC.">', false)
            ->assertSee('<link rel="canonical" href="'.url('/houston').'">', false)
            ->assertSee('property="og:title"', false)
            ->assertSee('property="og:url" content="'.url('/houston').'"', false);
    }

    public function test_section_images_are_lazy_loaded(): void
    {
        $town = $this->makeTown();
        TownSection::factory()->for($town)->create([
            'anchor' => 'hike',
            'image_1' => 'images/towns/placeholders/scene-mountains.svg',
        ]);

        $this->get('/houston')
            ->assertOk()
            ->assertSee(asset('images/towns/placeholders/scene-mountains.svg'), false)
            ->assertSee('loading="lazy"', false);
    }

    public function test_it_lists_the_towns_own_trails_and_lakes(): void
    {
        $town = $this->makeTown();
        $other = Town::factory()->create(['name' => 'Telkwa']);
        $this->makeTrail($town, ['name' => 'Buck Flats Trail']);
        $this->makeTrail($town, ['name' => 'Day Lake', 'location_type' => 'fishing_lake', 'geometry_type' => 'point']);
        $this->makeTrail($other, ['name' => 'Telkwa Only Trail']);
        $this->makeTrail($town, ['name' => 'Closed Trail', 'status' => 'closed']);

        TownSection::factory()->for($town)->listing(TownSection::LISTING_TRAILS)->create(['anchor' => 'hike']);
        TownSection::factory()->for($town)->listing(TownSection::LISTING_LAKES)->create(['anchor' => 'fish']);

        $this->get('/houston')
            ->assertOk()
            ->assertSeeInOrder(['id="hike"', 'Buck Flats Trail', 'id="fish"', 'Day Lake'], false)
            ->assertDontSee('Telkwa Only Trail')
            ->assertDontSee('Closed Trail');
    }

    public function test_a_trail_listing_can_be_filtered_by_activity(): void
    {
        $town = $this->makeTown();
        $biking = ActivityType::create(['name' => 'Mountain Biking', 'slug' => 'mountain-biking', 'icon' => 'x', 'color' => '#000000']);

        $this->makeTrail($town, ['name' => 'Flow Trail'])->activities()->attach($biking);
        $this->makeTrail($town, ['name' => 'Walking Path']);

        TownSection::factory()->for($town)
            ->listing(TownSection::LISTING_TRAILS, ['activities' => ['mountain-biking']])
            ->create(['anchor' => 'bike']);

        $this->get('/houston')
            ->assertOk()
            ->assertSee('Flow Trail')
            ->assertDontSee('Walking Path');
    }

    public function test_a_business_listing_shows_matching_types(): void
    {
        $town = $this->makeTown();
        foreach (['Riverside Cafe' => 'cafe', 'Tackle Shack' => 'outdoor_gear'] as $name => $type) {
            Business::create([
                'town_id' => $town->id,
                'name' => $name,
                'business_type' => $type,
                'latitude' => 54.3986,
                'longitude' => -126.6470,
                'is_active' => true,
            ]);
        }

        TownSection::factory()->for($town)
            ->listing(TownSection::LISTING_BUSINESSES, ['business_types' => ['cafe']])
            ->create(['anchor' => 'eat-stay']);

        $this->get('/houston')
            ->assertOk()
            ->assertSee('Riverside Cafe')
            ->assertDontSee('Tackle Shack');
    }

    public function test_editing_a_section_refreshes_the_cached_page(): void
    {
        $town = $this->makeTown();
        $section = TownSection::factory()->for($town)->create(['title' => 'Hike', 'anchor' => 'hike']);

        $this->get('/houston')->assertSee('Hike');

        $section->update(['title' => 'Hike &amp; Wander']);

        $this->get('/houston')->assertSee('Hike &amp;amp; Wander', false);
    }

    public function test_the_footer_shows_contact_details(): void
    {
        $this->makeTown(['contact_phone' => '250-555-0142', 'contact_address' => 'Houston, BC V0J 1Z0']);

        $this->get('/houston')
            ->assertOk()
            ->assertSee('250-555-0142')
            ->assertSee('href="tel:2505550142"', false)
            ->assertSee('Houston, BC V0J 1Z0');
    }

    public function test_the_seo_town_page_links_to_the_branded_page(): void
    {
        $town = $this->makeTown();

        $this->get(route('towns.show', $town))
            ->assertOk()
            ->assertSee('href="'.url('/houston').'"', false);
    }

    public function test_a_bundled_hero_image_and_its_credit_are_shown_on_both_town_pages(): void
    {
        $town = $this->makeTown([
            'hero_image' => 'images/towns/heroes/burns-lake.webp',
            'hero_credit' => 'Photo: Duane Conlon, CC BY 2.0',
        ]);

        $this->get('/houston')
            ->assertOk()
            ->assertSee('src="'.asset('images/towns/heroes/burns-lake.webp').'"', false)
            ->assertSee('Photo: Duane Conlon, CC BY 2.0');

        $this->get(route('towns.show', $town))
            ->assertOk()
            ->assertSee(asset('images/towns/heroes/burns-lake.webp'), false)
            ->assertSee('Photo: Duane Conlon, CC BY 2.0');
    }

    public function test_it_has_the_towns_own_header_and_footer_instead_of_the_sites(): void
    {
        $town = $this->makeTown(['logo' => 'images/towns/placeholders/houston-logo.svg']);
        TownSection::factory()->for($town)->create(['title' => 'Hike', 'anchor' => 'hike']);
        TownSection::factory()->for($town)->create(['title' => 'Fish', 'anchor' => 'fish']);

        $this->get('/houston')
            ->assertOk()
            ->assertSee('<link rel="icon" href="'.asset('images/towns/placeholders/houston-logo.svg').'">', false)
            ->assertSeeInOrder(['<header', 'Xplore</span> Houston', 'href="#hike"', 'href="#fish"', 'Open the map', '</header>'], false)
            ->assertSeeInOrder(['<footer', 'Contact Houston', 'Privacy', 'Terms', 'Powered by', '</footer>'], false)
            ->assertDontSee('Navigation - Enhanced with XploreSmithers styling', false)
            ->assertDontSee('id="xs-review-modal"', false)
            ->assertDontSee('id="xs-pro-modal"', false);
    }

    public function test_a_town_without_a_logo_for_dark_backgrounds_shows_its_logo_on_a_white_tile_in_the_footer(): void
    {
        $this->makeTown(['logo' => 'images/towns/placeholders/houston-logo.svg', 'logo_on_dark' => null]);

        $this->get('/houston')
            ->assertOk()
            ->assertDontSee('class="has-logo-on-dark', false)
            ->assertDontSee('class="xplore-logo-on-dark', false)
            ->assertSeeInOrder(['<header', '<span class="xplore-logo flex', 'rounded-xl bg-white', 'src="'.asset('images/towns/placeholders/houston-logo.svg').'"', '</span>', '</header>'], false)
            ->assertSeeInOrder(['<footer', '<span class="xplore-logo flex', 'rounded-xl bg-white', 'src="'.asset('images/towns/placeholders/houston-logo.svg').'"', '</span>', '</footer>'], false)
            ->assertSee('.xplore-houston > header .xplore-logo { width: 3rem; height: 3rem; }', false)
            ->assertDontSee('border-radius: 0;', false);
    }

    public function test_a_town_with_a_logo_for_dark_backgrounds_uses_it_in_the_footer(): void
    {
        $this->makeTown(['logo' => 'images/towns/placeholders/houston-logo.svg', 'logo_on_dark' => 'images/towns/houston/xplore-houston-logo-white.png']);

        $this->get('/houston')
            ->assertOk()
            ->assertSeeInOrder(['<header', 'src="'.asset('images/towns/placeholders/houston-logo.svg').'"', 'src="'.asset('images/towns/houston/xplore-houston-logo-white.png').'"', '</header>'], false)
            ->assertSeeInOrder(['<footer', 'src="'.asset('images/towns/houston/xplore-houston-logo-white.png').'"', '</footer>'], false);
    }

    public function test_the_header_links_back_to_the_main_site_except_inside_the_app(): void
    {
        $this->makeTown();
        TownSection::factory()->for(Town::first())->create(['title' => 'Hike', 'anchor' => 'hike']);
        $mainSite = route('home');

        $this->get('/houston')
            ->assertOk()
            ->assertSeeInOrder(['<header', 'href="#hike"', 'class="xplore-nav-divider', 'href="'.$mainSite.'" data-main-site-link', 'fa-arrow-left', e(setting('site_name')), 'Open the map', '</header>'], false)
            ->assertSeeInOrder(['id="town-menu"', 'src="'.asset(setting('header_logo_path')).'"', 'Back to', '</header>'], false)
            ->assertSeeInOrder(['id="town-menu"', 'Back to '.e(setting('site_name')), '</header>'], false);

        $this->withHeader('User-Agent', 'Mozilla/5.0 (Linux; Android 14; wv) XploreSmithersApp')
            ->get('/houston')
            ->assertOk()
            ->assertDontSee('data-main-site-link', false);
    }

    public function test_the_store_buttons_are_hidden_inside_the_app(): void
    {
        config([
            'services.ios_app.app_store_url' => 'https://apps.apple.com/app/id1',
            'services.android_app.play_store_url' => 'https://play.google.com/store/apps/details?id=x',
        ]);
        $this->makeTown();

        $this->get('/houston')->assertOk()->assertSee('Google Play');

        $this->withHeader('User-Agent', 'Mozilla/5.0 (Linux; Android 14; wv) XploreSmithersApp')
            ->get('/houston')
            ->assertOk()
            ->assertDontSee('Google Play');
    }

    public function test_it_shows_the_real_trail_and_lake_counts_at_a_glance(): void
    {
        $town = $this->makeTown(['radius_km' => 40]);
        $this->makeTrail($town, ['name' => 'Trail One']);
        $this->makeTrail($town, ['name' => 'Trail Two']);
        $this->makeTrail($town, ['name' => 'Day Lake', 'location_type' => 'fishing_lake', 'geometry_type' => 'point']);
        $this->makeTrail($town, ['name' => 'Closed Trail', 'status' => 'closed']);

        $this->get('/houston')
            ->assertOk()
            ->assertSeeInOrder(['2</p>', 'trails to walk, run and ride', '1</p>', 'fishing lake nearby', '40', 'of backcountry around town'], false)
            ->assertSee('Plan it on the map');
    }

    public function test_upcoming_events_linked_to_the_town_are_listed(): void
    {
        $town = $this->makeTown();
        Event::factory()->create(['title' => 'Steelhead Derby', 'town_id' => $town->id, 'location' => 'Houston, BC']);
        Event::factory()->past()->create(['title' => 'Last Year Fair', 'town_id' => $town->id]);

        $this->get('/houston')
            ->assertOk()
            ->assertSee('Coming up in Houston')
            ->assertSee('Steelhead Derby')
            ->assertDontSee('Last Year Fair');
    }

    public function test_the_events_block_is_left_out_when_nothing_is_on(): void
    {
        $this->makeTown();

        $this->get('/houston')->assertOk()->assertDontSee('Coming up in Houston');
    }

    public function test_it_ends_with_an_invitation_to_the_map(): void
    {
        $this->makeTown();

        $this->get('/houston')
            ->assertOk()
            ->assertSeeInOrder(['Every trail and lake around Houston, mapped', route('map', ['town' => 'houston-bc']), '<footer'], false);
    }

    public function test_a_section_photo_shows_its_credit(): void
    {
        $town = $this->makeTown();
        TownSection::factory()->for($town)->create([
            'anchor' => 'fish',
            'image_1' => 'images/towns/burns-lake/fish.webp',
            'image_credit' => 'Photo: Murray Foubister, CC BY-SA 2.0',
        ]);

        $this->get('/houston')
            ->assertOk()
            ->assertSeeInOrder([asset('images/towns/burns-lake/fish.webp'), 'Photo: Murray Foubister, CC BY-SA 2.0'], false);
    }
}
