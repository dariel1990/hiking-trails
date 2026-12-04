<?php

namespace Database\Factories;

use App\Models\LightsContestEntry;
use App\Models\LightsContestPhoto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LightsContestPhoto>
 */
class LightsContestPhotoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $filename = fake()->unique()->lexify('????????????').'.webp';

        return [
            'lights_contest_entry_id' => LightsContestEntry::factory(),
            'path' => 'christmas-lights/test/'.$filename,
            'thumbnail_path' => 'christmas-lights/test/thumbs/'.$filename,
            'sort_order' => 0,
        ];
    }
}
