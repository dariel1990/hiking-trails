<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Town;
use App\Models\TownSection;
use App\Models\Trail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Pages opened while the apps are in a town's mode ("XploreTown/houston" in the
 * user agent): the app supplies the header and the way back to Xplore Smithers.
 */
class AppTownModeTest extends TestCase
{
    use RefreshDatabase;

    private const APP = 'Mozilla/5.0 (Linux; Android 14; wv) XploreSmithersApp/1.0';

    private const SITE_FOOTER = 'Enhanced Footer inspired by XploreSmithers';

    private Town $houston;

    protected function setUp(): void
    {
        parent::setUp();

        config(['towns.xplore_pages_enabled' => true]);
        $this->houston = Town::factory()->branded('houston')->create(['name' => 'Houston', 'slug' => 'houston-bc']);
        TownSection::factory()->for($this->houston)->create(['title' => 'Hike', 'anchor' => 'hike']);
        Town::factory()->branded('burns-lake')->create(['name' => 'Burns Lake', 'slug' => 'burns-lake-bc', 'branding_enabled' => false]);
    }

    public function test_the_town_page_swaps_its_header_for_a_row_of_section_links(): void
    {
        $this->withHeader('User-Agent', self::APP.' XploreTown/houston')
            ->get('/houston')
            ->assertOk()
            ->assertSeeInOrder(['class="xplore-section-bar', 'href="#hike"', '</header>'], false)
            ->assertDontSee('id="town-menu"', false);
    }

    public function test_site_pages_leave_out_the_site_footer_and_lead_back_to_the_town(): void
    {
        $trail = $this->makeTrail();
        $business = $this->makeBusiness();
        $this->withHeader('User-Agent', self::APP.' XploreTown/houston');

        $this->get("/trails/{$trail->id}")->assertOk()->assertDontSee(self::SITE_FOOTER, false);
        $this->get(route('businesses.public.show', $business->slug))
            ->assertOk()
            ->assertSee('Back to Xplore Houston')
            ->assertSee('href="'.$this->houston->landingUrl().'"', false)
            ->assertDontSee('Back to Local Businesses')
            ->assertDontSee('Explore More of Smithers')
            ->assertDontSee(self::SITE_FOOTER, false);
    }

    /** @return array<string, array{string}> */
    public static function otherVisitors(): array
    {
        return [
            'an app version without town mode' => [self::APP],
            'a town that does not exist' => [self::APP.' XploreTown/nowhere'],
            'a town whose page is switched off' => [self::APP.' XploreTown/burns-lake'],
            'a browser that sends the token' => ['Mozilla/5.0 (Macintosh) Chrome/143.0 Safari/537.36 XploreTown/houston'],
        ];
    }

    #[DataProvider('otherVisitors')]
    public function test_everyone_else_gets_the_usual_pages(string $userAgent): void
    {
        $business = $this->makeBusiness();
        $this->withHeader('User-Agent', $userAgent);

        $this->get('/houston')
            ->assertOk()
            ->assertSee('id="town-menu"', false)
            ->assertDontSee('xplore-section-bar', false);
        $this->get(route('businesses.public.show', $business->slug))
            ->assertOk()
            ->assertSee('Back to Local Businesses')
            ->assertSee('Explore More of Smithers')
            ->assertSee(self::SITE_FOOTER, false);
    }

    private function makeBusiness(): Business
    {
        return Business::create(['name' => 'Salt Boutique', 'business_type' => 'retail', 'latitude' => 54.78, 'longitude' => -127.16, 'is_active' => true]);
    }

    private function makeTrail(): Trail
    {
        return Trail::create([
            'town_id' => $this->houston->id,
            'name' => 'Byman Falls Trail',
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
    }
}
