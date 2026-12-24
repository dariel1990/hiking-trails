<?php

namespace Database\Factories;

use App\Models\LightsContest;
use App\Models\LightsContestEntry;
use App\Models\LightsContestPhoto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LightsContestEntry>
 */
class LightsContestEntryFactory extends Factory
{
    /**
     * A house in Smithers with a map pin.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lights_contest_id' => LightsContest::factory(),
            'entry_number' => fake()->unique()->numberBetween(1, 100000),
            'display_name' => null,
            'address' => fake()->buildingNumber().' '.fake()->streetName().', Smithers, BC',
            'latitude' => fake()->randomFloat(7, 54.76, 54.79),
            'longitude' => fake()->randomFloat(7, -127.19, -127.15),
            'show_address' => true,
            'description' => null,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    /**
     * A truck parade float: no address or map pin.
     */
    public function paradeFloat(): static
    {
        return $this->state(fn () => [
            'address' => null,
            'latitude' => null,
            'longitude' => null,
            'show_address' => false,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    public function withPhotos(int $count = 2): static
    {
        return $this->has(LightsContestPhoto::factory()->count($count), 'photos');
    }
}
