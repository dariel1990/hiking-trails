<?php

namespace Database\Factories;

use App\Models\LightsContestEntry;
use App\Models\LightsContestVote;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LightsContestVote>
 */
class LightsContestVoteFactory extends Factory
{
    /**
     * A vote for an entry; the contest follows the entry's.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lights_contest_entry_id' => LightsContestEntry::factory(),
            'lights_contest_id' => fn (array $attributes) => LightsContestEntry::find($attributes['lights_contest_entry_id'])->lights_contest_id,
            'user_id' => User::factory(),
            'ip_address' => fake()->ipv4(),
        ];
    }
}
