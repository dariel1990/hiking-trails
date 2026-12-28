<?php

namespace Tests\Feature\Api;

use App\Models\Trail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FavoriteTrailTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeTrail(array $overrides = []): Trail
    {
        return Trail::create(array_merge([
            'name' => 'Test Trail',
            'description' => '<p>A quiet walk.</p>',
            'difficulty_level' => 2.0,
            'distance_km' => 5.5,
            'elevation_gain_m' => 150,
            'estimated_time_hours' => 1.5,
            'trail_type' => 'loop',
            'start_coordinates' => [54.78, -127.17],
            'status' => 'active',
        ], $overrides));
    }

    public function test_favorites_require_signing_in(): void
    {
        $trail = $this->makeTrail();

        $this->getJson('/api/me/favorites')->assertUnauthorized();
        $this->putJson("/api/me/favorites/{$trail->id}")->assertUnauthorized();
        $this->deleteJson("/api/me/favorites/{$trail->id}")->assertUnauthorized();
    }

    public function test_saved_trails_are_listed_newest_first(): void
    {
        $first = $this->makeTrail(['name' => 'First']);
        $second = $this->makeTrail(['name' => 'Second']);
        Sanctum::actingAs(User::factory()->create());

        $this->putJson("/api/me/favorites/{$first->id}")->assertNoContent();
        $this->putJson("/api/me/favorites/{$second->id}")->assertNoContent();

        $this->getJson('/api/me/favorites')
            ->assertOk()
            ->assertJsonCount(2, 'favorites')
            ->assertJsonPath('favorites.0.name', 'Second')
            ->assertJsonPath('favorites.1.trail_id', $first->id)
            ->assertJsonPath('favorites.1.description', 'A quiet walk.')
            ->assertJsonStructure(['favorites' => [['trail_id', 'name', 'description', 'image_url', 'saved_at']]]);
    }

    public function test_saving_twice_keeps_one_copy(): void
    {
        $trail = $this->makeTrail();
        Sanctum::actingAs(User::factory()->create());

        $this->putJson("/api/me/favorites/{$trail->id}")->assertNoContent();
        $this->putJson("/api/me/favorites/{$trail->id}")->assertNoContent();

        $this->assertDatabaseCount('favorite_trails', 1);
    }

    public function test_removing_a_favorite_only_affects_the_signed_in_account(): void
    {
        $trail = $this->makeTrail();
        $other = User::factory()->create();
        $other->favoriteTrails()->attach($trail);
        $user = User::factory()->create();
        $user->favoriteTrails()->attach($trail);
        Sanctum::actingAs($user);

        $this->deleteJson("/api/me/favorites/{$trail->id}")->assertNoContent();
        $this->deleteJson("/api/me/favorites/{$trail->id}")->assertNoContent();

        $this->getJson('/api/me/favorites')->assertExactJson(['favorites' => []]);
        $this->assertDatabaseHas('favorite_trails', ['user_id' => $other->id, 'trail_id' => $trail->id]);
    }

    public function test_an_unknown_trail_is_not_found(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/me/favorites/999999')->assertNotFound();
    }

    public function test_a_closed_trail_stays_in_the_list(): void
    {
        $user = User::factory()->create();
        $user->favoriteTrails()->attach($this->makeTrail(['status' => 'closed']));
        Sanctum::actingAs($user);

        $this->getJson('/api/me/favorites')->assertJsonCount(1, 'favorites');
    }

    public function test_deleting_the_account_removes_its_favorites(): void
    {
        $user = User::factory()->create();
        $user->favoriteTrails()->attach($this->makeTrail());
        Sanctum::actingAs($user);

        $this->deleteJson('/api/me')->assertNoContent();

        $this->assertDatabaseCount('favorite_trails', 0);
    }
}
