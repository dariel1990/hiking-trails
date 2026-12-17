<?php

namespace Tests\Feature;

use App\Models\Town;
use App\Models\Trail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminTownTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Houston',
            'province' => 'British Columbia',
            'province_code' => 'BC',
            'latitude' => 54.3986,
            'longitude' => -126.6470,
            'radius_km' => 40,
            'map_zoom' => 11,
            'sort_order' => 3,
            'is_active' => '1',
            'is_indexable' => 'auto',
            'color' => '#2C5F5D',
        ], $overrides);
    }

    public function test_a_guest_cannot_reach_the_town_admin(): void
    {
        $this->get(route('admin.towns.index'))->assertRedirect();
    }

    public function test_an_admin_can_list_towns(): void
    {
        Town::factory()->create(['name' => 'Houston']);

        $this->actingAs($this->makeAdmin())
            ->get(route('admin.towns.index'))
            ->assertOk()
            ->assertSee('Houston');
    }

    public function test_an_admin_can_open_the_create_form(): void
    {
        $this->actingAs($this->makeAdmin())
            ->get(route('admin.towns.create'))
            ->assertOk()
            ->assertSee('Add a town');
    }

    public function test_an_admin_can_create_a_town_and_the_slug_is_generated(): void
    {
        $this->actingAs($this->makeAdmin())
            ->post(route('admin.towns.store'), $this->payload())
            ->assertRedirect(route('admin.towns.index'));

        $town = Town::firstWhere('name', 'Houston');

        $this->assertNotNull($town);
        $this->assertSame('houston-bc', $town->slug);
        $this->assertNull($town->is_indexable, 'The "auto" choice should store null.');
    }

    public function test_the_indexing_choice_maps_onto_the_nullable_column(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->post(route('admin.towns.store'), $this->payload([
            'name' => 'Always', 'is_indexable' => 'index',
        ]));
        $this->assertTrue(Town::firstWhere('name', 'Always')->is_indexable);

        $this->actingAs($admin)->post(route('admin.towns.store'), $this->payload([
            'name' => 'Never', 'is_indexable' => 'noindex',
        ]));
        $this->assertFalse(Town::firstWhere('name', 'Never')->is_indexable);
    }

    public function test_an_admin_can_edit_a_town(): void
    {
        $town = Town::factory()->create(['name' => 'Houston', 'slug' => 'houston-bc']);

        $this->actingAs($this->makeAdmin())
            ->get(route('admin.towns.edit', $town))
            ->assertOk()
            ->assertSee('/hiking-trails/houston-bc');

        $this->actingAs($this->makeAdmin())
            ->put(route('admin.towns.update', $town), $this->payload([
                'name' => 'Houston',
                'slug' => 'houston-bc',
                'tagline' => 'Waterfall country.',
            ]))
            ->assertRedirect(route('admin.towns.index'));

        $this->assertSame('Waterfall country.', $town->fresh()->tagline);
    }

    public function test_a_duplicate_slug_is_rejected(): void
    {
        Town::factory()->create(['slug' => 'houston-bc']);

        $this->actingAs($this->makeAdmin())
            ->post(route('admin.towns.store'), $this->payload(['slug' => 'houston-bc']))
            ->assertSessionHasErrors('slug');
    }

    public function test_an_admin_can_toggle_and_delete_a_town(): void
    {
        $town = Town::factory()->create();
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->patch(route('admin.towns.toggle-active', $town));
        $this->assertFalse($town->fresh()->is_active);

        $this->actingAs($admin)->delete(route('admin.towns.destroy', $town));
        $this->assertModelMissing($town);
    }

    public function test_deleting_a_town_leaves_its_trails_in_place(): void
    {
        $town = Town::factory()->create();

        $trail = Trail::create([
            'town_id' => $town->id,
            'name' => 'Orphan Trail',
            'location_type' => 'trail',
            'geometry_type' => 'linestring',
            'status' => 'active',
            'trail_type' => 'loop',
            'start_coordinates' => [54.0, -127.0],
        ]);

        $this->actingAs($this->makeAdmin())->delete(route('admin.towns.destroy', $town));

        $this->assertModelExists($trail);
        $this->assertNull($trail->fresh()->town_id);
    }

    public function test_the_town_select_appears_on_the_other_admin_forms(): void
    {
        Town::factory()->create(['name' => 'Houston']);
        $admin = $this->makeAdmin();

        foreach (['admin.trails.create', 'admin.facilities.create', 'admin.businesses.create', 'admin.tours.create'] as $route) {
            $this->actingAs($admin)
                ->get(route($route))
                ->assertOk()
                ->assertSee('name="town_id"', false)
                ->assertSee('Houston, BC');
        }
    }

    public function test_an_admin_can_set_a_town_map_colour(): void
    {
        $this->actingAs($this->makeAdmin())
            ->post(route('admin.towns.store'), $this->payload(['name' => 'Coloured', 'color' => '#0E7490']))
            ->assertRedirect(route('admin.towns.index'));

        $this->assertSame('#0E7490', Town::firstWhere('name', 'Coloured')->color);
    }

    public function test_a_malformed_colour_is_rejected(): void
    {
        $this->actingAs($this->makeAdmin())
            ->post(route('admin.towns.store'), $this->payload(['color' => 'teal']))
            ->assertSessionHasErrors('color');
    }

    public function test_the_colour_picker_appears_on_the_town_form(): void
    {
        $town = Town::factory()->create(['color' => '#B91C1C']);

        $this->actingAs($this->makeAdmin())
            ->get(route('admin.towns.edit', $town))
            ->assertOk()
            ->assertSee('type="color"', false)
            ->assertSee('#B91C1C', false);
    }

    // ------------------------------------------------------------- filtering

    public function test_the_town_list_can_be_searched_by_name(): void
    {
        Town::factory()->create(['name' => 'Houston', 'slug' => 'houston-bc']);
        Town::factory()->create(['name' => 'Telkwa', 'slug' => 'telkwa-bc']);

        $this->actingAs($this->makeAdmin())
            ->get(route('admin.towns.index', ['search' => 'Houston']))
            ->assertOk()
            ->assertSee('Houston')
            ->assertDontSee('Telkwa');
    }

    public function test_search_also_matches_slug_tagline_and_province(): void
    {
        Town::factory()->create(['name' => 'Houston', 'slug' => 'houston-bc', 'tagline' => 'Waterfall country']);
        Town::factory()->create(['name' => 'Telkwa', 'slug' => 'telkwa-bc', 'tagline' => 'Riverside trails']);

        $admin = $this->makeAdmin();

        foreach (['houston-bc', 'Waterfall'] as $term) {
            $this->actingAs($admin)
                ->get(route('admin.towns.index', ['search' => $term]))
                ->assertOk()
                ->assertSee('Houston')
                ->assertDontSee('Telkwa', false);
        }
    }

    public function test_the_status_filter_separates_published_from_hidden(): void
    {
        Town::factory()->create(['name' => 'Livetown']);
        Town::factory()->inactive()->create(['name' => 'Hiddentown']);

        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->get(route('admin.towns.index', ['status' => 'published']))
            ->assertOk()
            ->assertSee('Livetown')
            ->assertDontSee('Hiddentown');

        $this->actingAs($admin)
            ->get(route('admin.towns.index', ['status' => 'hidden']))
            ->assertOk()
            ->assertSee('Hiddentown')
            ->assertDontSee('Livetown');
    }

    public function test_the_no_trails_filter_finds_towns_with_nothing_assigned(): void
    {
        $withTrails = Town::factory()->create(['name' => 'Populated']);
        Town::factory()->create(['name' => 'Barren']);

        Trail::create([
            'town_id' => $withTrails->id,
            'name' => 'A Trail',
            'location_type' => 'trail',
            'geometry_type' => 'linestring',
            'status' => 'active',
            'trail_type' => 'loop',
            'start_coordinates' => [54.0, -127.0],
        ]);

        $this->actingAs($this->makeAdmin())
            ->get(route('admin.towns.index', ['status' => 'empty']))
            ->assertOk()
            ->assertSee('Barren')
            ->assertDontSee('Populated');
    }

    public function test_search_and_status_combine(): void
    {
        Town::factory()->create(['name' => 'Houston']);
        Town::factory()->inactive()->create(['name' => 'Houston Hidden']);

        $this->actingAs($this->makeAdmin())
            ->get(route('admin.towns.index', ['search' => 'Houston', 'status' => 'hidden']))
            ->assertOk()
            ->assertSee('Houston Hidden')
            // The published Houston must be excluded by the status half.
            ->assertSee('1</span>', false);
    }

    /**
     * The tabs report the search-filtered set, not site-wide totals - otherwise
     * a tab could promise results a search has already excluded.
     */
    public function test_the_tab_counts_respect_an_active_search(): void
    {
        Town::factory()->create(['name' => 'Houston']);
        Town::factory()->create(['name' => 'Telkwa']);
        Town::factory()->inactive()->create(['name' => 'Stewart']);

        $html = $this->actingAs($this->makeAdmin())
            ->get(route('admin.towns.index', ['search' => 'Houston']))
            ->assertOk()
            ->getContent();

        // "All" reflects the one search hit, not the three towns that exist.
        preg_match('/All\s*<span[^>]*>(\d+)<\/span>/s', $html, $matches);
        $this->assertSame('1', $matches[1]);
    }

    public function test_the_empty_state_distinguishes_no_match_from_no_towns(): void
    {
        $admin = $this->makeAdmin();

        // Nothing exists at all.
        $this->actingAs($admin)
            ->get(route('admin.towns.index'))
            ->assertOk()
            ->assertSee('No towns yet');

        Town::factory()->create(['name' => 'Houston']);

        // Something exists, but nothing matched.
        $this->actingAs($admin)
            ->get(route('admin.towns.index', ['search' => 'Nowhere']))
            ->assertOk()
            ->assertSee('No towns match this filter')
            ->assertSee('Clear filters');
    }

    public function test_searching_preserves_the_active_status_tab(): void
    {
        Town::factory()->inactive()->create(['name' => 'Hiddentown']);

        $this->actingAs($this->makeAdmin())
            ->get(route('admin.towns.index', ['status' => 'hidden']))
            ->assertOk()
            // A hidden input carries the tab through the search form.
            ->assertSee('name="status" value="hidden"', false);
    }

    public function test_an_admin_can_save_branding_and_upload_a_logo(): void
    {
        Storage::fake('public');
        $town = Town::factory()->create(['name' => 'Houston', 'slug' => 'houston-bc']);

        $this->actingAs($this->makeAdmin())
            ->put(route('admin.towns.update', $town), $this->payload([
                'slug' => 'houston-bc',
                'landing_path' => ' /Houston ',
                'branding_enabled' => '1',
                'color_secondary' => '#1F3A2E',
                'color_accent' => '#F2B33D',
                'welcome_line' => 'Welcome to Houston.',
                'contact_phone' => '250-555-0142',
                'contact_email' => 'visit@houston.example',
                'logo' => UploadedFile::fake()->image('logo.png', 240, 240),
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.towns.index'));

        $town->refresh();
        $this->assertSame('houston', $town->landing_path);
        $this->assertTrue($town->branding_enabled);
        $this->assertSame('#F2B33D', $town->color_accent);
        $this->assertTrue($town->hasBrandedPage());
        Storage::disk('public')->assertExists($town->logo);

        $this->actingAs($this->makeAdmin())->delete(route('admin.towns.logo.delete', $town));

        Storage::disk('public')->assertMissing($town->logo);
        $this->assertNull($town->fresh()->logo);
    }

    public function test_an_admin_can_upload_and_remove_a_logo_for_dark_backgrounds(): void
    {
        Storage::fake('public');
        $town = Town::factory()->create(['name' => 'Houston', 'slug' => 'houston-bc', 'logo' => 'images/towns/houston/xplore-houston-logo.png']);

        $this->actingAs($this->makeAdmin())
            ->put(route('admin.towns.update', $town), $this->payload([
                'slug' => 'houston-bc',
                'logo_on_dark' => UploadedFile::fake()->image('logo-white.png', 240, 240),
            ]))
            ->assertSessionHasNoErrors();

        $town->refresh();
        $this->assertSame('images/towns/houston/xplore-houston-logo.png', $town->logo);
        Storage::disk('public')->assertExists($town->logo_on_dark);
        $this->actingAs($this->makeAdmin())->get(route('admin.towns.edit', $town))
            ->assertOk()
            ->assertSee('Logo for dark backgrounds')
            ->assertSee(route('admin.towns.logo-on-dark.delete', $town), false);

        $uploaded = $town->logo_on_dark;
        $this->actingAs($this->makeAdmin())->delete(route('admin.towns.logo-on-dark.delete', $town));

        Storage::disk('public')->assertMissing($uploaded);
        $this->assertNull($town->fresh()->logo_on_dark);
        $this->assertSame('images/towns/houston/xplore-houston-logo.png', $town->fresh()->logo);
    }

    public function test_the_logo_for_dark_backgrounds_must_be_a_png_or_webp(): void
    {
        $town = Town::factory()->create(['slug' => 'houston-bc']);

        $this->actingAs($this->makeAdmin())
            ->put(route('admin.towns.update', $town), $this->payload([
                'slug' => 'houston-bc',
                'logo_on_dark' => UploadedFile::fake()->image('logo-white.jpg', 240, 240),
            ]))
            ->assertSessionHasErrors('logo_on_dark');

        $this->assertNull($town->fresh()->logo_on_dark);
    }

    public function test_branding_validation_rejects_bad_values(): void
    {
        Town::factory()->create(['landing_path' => 'houston']);

        $this->actingAs($this->makeAdmin())
            ->post(route('admin.towns.store'), $this->payload([
                'landing_path' => 'houston',
                'color_accent' => 'red',
                'contact_email' => 'not-an-email',
                'logo' => UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml'),
            ]))
            ->assertSessionHasErrors(['landing_path', 'color_accent', 'contact_email', 'logo']);

        $this->actingAs($this->makeAdmin())
            ->post(route('admin.towns.store'), $this->payload(['landing_path' => 'burns--lake!']))
            ->assertSessionHasErrors('landing_path');
    }

    public function test_the_edit_form_links_to_the_section_manager(): void
    {
        $town = Town::factory()->branded('houston')->create();

        $this->actingAs($this->makeAdmin())
            ->get(route('admin.towns.edit', $town))
            ->assertOk()
            ->assertSee(route('admin.towns.sections.index', $town), false)
            ->assertSee(url('/houston'), false);
    }

    public function test_removing_a_bundled_hero_image_never_deletes_the_file_from_disk(): void
    {
        $town = Town::factory()->create(['hero_image' => 'images/towns/heroes/houston.webp']);

        $this->actingAs($this->makeAdmin())->delete(route('admin.towns.hero-image.delete', $town));

        $this->assertNull($town->fresh()->hero_image);
        $this->assertFileExists(public_path('images/towns/heroes/houston.webp'));
    }
}
