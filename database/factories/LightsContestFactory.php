<?php

namespace Database\Factories;

use App\Models\LightsContest;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<LightsContest>
 */
class LightsContestFactory extends Factory
{
    /**
     * A published contest with voting open now.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = 'Christmas Lights Contest '.fake()->unique()->numberBetween(2000, 9999);

        return [
            'title' => $title,
            'slug' => Str::slug($title),
            'description' => fake()->sentence(),
            'voting_starts_at' => now()->subDay(),
            'voting_ends_at' => now()->addWeek(),
            'is_published' => true,
            'results_published' => false,
        ];
    }

    public function votingOpen(): static
    {
        return $this->state(fn () => [
            'voting_starts_at' => now()->subDay(),
            'voting_ends_at' => now()->addWeek(),
        ]);
    }

    public function upcoming(): static
    {
        return $this->state(fn () => [
            'voting_starts_at' => now()->addDay(),
            'voting_ends_at' => now()->addWeek(),
        ]);
    }

    public function ended(): static
    {
        return $this->state(fn () => [
            'voting_starts_at' => now()->subWeeks(2),
            'voting_ends_at' => now()->subDay(),
        ]);
    }

    public function resultsPublished(): static
    {
        return $this->ended()->state(fn () => ['results_published' => true]);
    }

    public function unpublished(): static
    {
        return $this->state(fn () => ['is_published' => false]);
    }
}
