<?php

namespace Tests\Feature;

use App\Models\Business;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InactiveBusinessPageTest extends TestCase
{
    use RefreshDatabase;

    private function makeBusiness(array $attributes = []): Business
    {
        return Business::create(array_merge([
            'name' => 'Bugwood Bean',
            'business_type' => 'cafe',
            'latitude' => 54.7824,
            'longitude' => -127.1686,
            'is_active' => true,
        ], $attributes));
    }

    public function test_an_active_business_page_is_ok(): void
    {
        $business = $this->makeBusiness();

        $this->get(route('businesses.public.show', $business->slug))->assertOk();
    }

    public function test_an_inactive_business_page_is_410_and_suggests_similar_active_businesses(): void
    {
        $gone = $this->makeBusiness(['name' => 'Chesters Chicken', 'is_active' => false]);
        $this->makeBusiness(['name' => 'Mountain Eatery']);
        $this->makeBusiness(['name' => 'Closed Cafe', 'is_active' => false]);
        $this->makeBusiness(['name' => 'Ski Shop', 'business_type' => 'retail']);

        $this->get(route('businesses.public.show', $gone->slug))
            ->assertStatus(410)
            ->assertSee('Chesters Chicken is no longer listed')
            ->assertSee('name="robots" content="noindex"', false)
            ->assertSee('Mountain Eatery')
            ->assertDontSee('Closed Cafe')
            ->assertDontSee('Ski Shop')
            ->assertSee(route('businesses.public.index'), false);
    }

    public function test_an_unknown_business_is_404(): void
    {
        $this->get('/businesses/does-not-exist')->assertNotFound();
    }

    public function test_robots_txt_blocks_javascript_template_urls_and_points_at_this_sites_sitemap(): void
    {
        $robots = file_get_contents(public_path('robots.txt'));

        $this->assertStringContainsString('Disallow: /*$%7B', $robots);
        $this->assertStringContainsString('Disallow: /*${', $robots);
        $this->assertStringContainsString('Sitemap: https://trails.xploresmithers.com/sitemap.xml', $robots);
    }
}
