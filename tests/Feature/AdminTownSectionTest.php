<?php

namespace Tests\Feature;

use App\Models\Town;
use App\Models\TownSection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminTownSectionTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Eat & Stay',
            'icon' => 'fas fa-bed',
            'body' => 'Cafés and motels.',
            'listing_type' => 'businesses',
            'business_types' => ['cafe', 'accommodation'],
            'external_url' => 'https://houston.example/stay',
            'is_visible' => '1',
        ], $overrides);
    }

    public function test_guests_and_non_admins_cannot_manage_sections(): void
    {
        $town = Town::factory()->create();

        $this->get(route('admin.towns.sections.index', $town))->assertRedirect();

        $this->actingAs(User::factory()->create(['is_admin' => false]))
            ->post(route('admin.towns.sections.store', $town), $this->payload())
            ->assertRedirect(route('admin.login'));

        $this->assertDatabaseCount('town_sections', 0);
    }

    public function test_an_admin_can_list_and_open_the_forms(): void
    {
        $town = Town::factory()->create();
        $section = TownSection::factory()->for($town)->create(['title' => 'Hike']);

        $this->actingAs($this->admin())->get(route('admin.towns.sections.index', $town))->assertOk()->assertSee('Hike');
        $this->actingAs($this->admin())->get(route('admin.towns.sections.create', $town))->assertOk();
        $this->actingAs($this->admin())->get(route('admin.towns.sections.edit', [$town, $section]))->assertOk();
    }

    public function test_an_admin_can_add_a_section_and_the_anchor_comes_from_the_title(): void
    {
        Storage::fake('public');
        $town = Town::factory()->create();
        TownSection::factory()->for($town)->create(['sort_order' => 4]);

        $this->actingAs($this->admin())
            ->post(route('admin.towns.sections.store', $town), $this->payload([
                'image_1' => UploadedFile::fake()->image('stay.jpg', 1200, 900),
            ]))
            ->assertRedirect(route('admin.towns.sections.index', $town));

        $section = $town->sections()->where('title', 'Eat & Stay')->firstOrFail();
        $this->assertSame('eat-stay', $section->anchor);
        $this->assertSame(5, $section->sort_order);
        $this->assertSame(['business_types' => ['cafe', 'accommodation']], $section->listing_filter);
        Storage::disk('public')->assertExists($section->image_1);
    }

    public function test_validation_rejects_bad_input(): void
    {
        $town = Town::factory()->create();
        TownSection::factory()->for($town)->create(['anchor' => 'hike']);

        $this->actingAs($this->admin())
            ->post(route('admin.towns.sections.store', $town), $this->payload([
                'title' => '',
                'anchor' => 'hike',
                'listing_type' => 'spaceships',
                'business_types' => ['casino'],
                'app_link_url' => 'javascript:alert(1)',
                'icon' => 'fas fa-x" onclick="alert(1)',
            ]))
            ->assertSessionHasErrors(['title', 'listing_type', 'business_types.0', 'app_link_url', 'icon']);

        $this->actingAs($this->admin())
            ->post(route('admin.towns.sections.store', $town), $this->payload(['anchor' => 'hike']))
            ->assertSessionHasErrors('anchor');
    }

    public function test_the_same_anchor_is_allowed_on_different_towns(): void
    {
        $houston = Town::factory()->create();
        $burnsLake = Town::factory()->create();
        TownSection::factory()->for($houston)->create(['anchor' => 'hike']);

        $this->actingAs($this->admin())
            ->post(route('admin.towns.sections.store', $burnsLake), $this->payload(['title' => 'Hike', 'anchor' => 'hike']))
            ->assertSessionHasNoErrors();
    }

    public function test_an_admin_can_update_and_remove_a_photo(): void
    {
        Storage::fake('public');
        $town = Town::factory()->create();
        Storage::disk('public')->put('towns/1/sections/old.jpg', 'x');
        $section = TownSection::factory()->for($town)->create(['image_1' => 'towns/1/sections/old.jpg']);

        $this->actingAs($this->admin())
            ->put(route('admin.towns.sections.update', [$town, $section]), $this->payload([
                'title' => 'Stay',
                'anchor' => $section->anchor,
                'remove_image_1' => '1',
            ]))
            ->assertRedirect();

        $section->refresh();
        $this->assertSame('Stay', $section->title);
        $this->assertNull($section->image_1);
        Storage::disk('public')->assertMissing('towns/1/sections/old.jpg');
    }

    public function test_referenced_images_are_never_deleted_from_disk(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('trail-photos/shared.jpg', 'x');
        $town = Town::factory()->create();
        $section = TownSection::factory()->for($town)->create(['image_1' => '/storage/trail-photos/shared.jpg']);

        $this->actingAs($this->admin())->delete(route('admin.towns.sections.destroy', [$town, $section]));

        $this->assertModelMissing($section);
        Storage::disk('public')->assertExists('trail-photos/shared.jpg');
    }

    public function test_an_admin_can_toggle_visibility(): void
    {
        $town = Town::factory()->create();
        $section = TownSection::factory()->for($town)->create();

        $this->actingAs($this->admin())->patch(route('admin.towns.sections.toggle-visible', [$town, $section]));

        $this->assertFalse($section->fresh()->is_visible);
    }

    public function test_a_section_from_another_town_cannot_be_edited_through_this_town(): void
    {
        $town = Town::factory()->create();
        $foreign = TownSection::factory()->for(Town::factory())->create();

        $this->actingAs($this->admin())
            ->get(route('admin.towns.sections.edit', [$town, $foreign]))
            ->assertNotFound();
    }

    public function test_an_admin_can_reorder_sections_and_foreign_ids_are_ignored(): void
    {
        $town = Town::factory()->create();
        [$a, $b, $c] = TownSection::factory()->for($town)->count(3)->sequence(
            ['sort_order' => 0], ['sort_order' => 1], ['sort_order' => 2]
        )->create();
        $foreign = TownSection::factory()->for(Town::factory())->create(['sort_order' => 9]);

        $this->actingAs($this->admin())
            ->post(route('admin.towns.sections.reorder', $town), ['order' => [$c->id, $foreign->id, $a->id, $b->id]])
            ->assertRedirect();

        $this->assertSame([$c->id, $a->id, $b->id], $town->sections()->pluck('id')->all());
        $this->assertSame(9, $foreign->fresh()->sort_order);
    }
}
