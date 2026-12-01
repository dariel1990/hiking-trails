<?php

namespace Database\Factories;

use App\Models\Town;
use App\Models\TownSection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TownSection>
 */
class TownSectionFactory extends Factory
{
    protected $model = TownSection::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->words(2, true);

        return [
            'town_id' => Town::factory(),
            'anchor' => str($title)->slug()->toString(),
            'title' => ucwords($title),
            'icon' => 'fa-solid fa-person-hiking',
            'body' => fake()->paragraph(),
            'listing_type' => TownSection::LISTING_NONE,
            'listing_filter' => null,
            'external_url' => fake()->url(),
            'sort_order' => 0,
            'is_visible' => true,
        ];
    }

    public function hidden(): static
    {
        return $this->state(fn () => ['is_visible' => false]);
    }

    public function listing(string $type, ?array $filter = null): static
    {
        return $this->state(fn () => ['listing_type' => $type, 'listing_filter' => $filter]);
    }
}
