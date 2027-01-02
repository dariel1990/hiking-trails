<?php

namespace Database\Factories;

use App\Models\SubscriptionHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubscriptionHistory>
 */
class SubscriptionHistoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'subscription_id' => fake()->numberBetween(1, 9999),
            'user_id' => User::factory(),
            'actor_id' => null,
            'event' => 'purchased',
            'platform' => 'ios',
            'product_id' => 'xs_offline_monthly',
            'status' => 'active',
            'is_trial' => false,
            'is_test' => false,
            'price' => 4.99,
            'currency' => 'CAD',
            'started_at' => now(),
            'expires_at' => now()->addMonth(),
            'details' => null,
        ];
    }
}
