<?php

namespace App\Services;

use App\Models\Subscription;
use App\Models\SubscriptionHistory;
use Throwable;

class SubscriptionHistoryRecorder
{
    /**
     * A reporting problem must never break a payment webhook, so failures are
     * reported and swallowed.
     *
     * @param  array<string, mixed>|null  $details
     */
    public function record(string $event, Subscription $subscription, ?array $details = null, ?int $actorId = null, bool $anonymous = false): void
    {
        try {
            $price = $subscription->billingPrice();

            SubscriptionHistory::create([
                'subscription_id' => $subscription->id,
                'user_id' => $anonymous ? null : $subscription->user_id,
                'actor_id' => $actorId,
                'event' => $event,
                'platform' => (string) $subscription->platform,
                'product_id' => $subscription->product_id,
                'status' => (string) $subscription->status,
                'is_trial' => (bool) $subscription->is_trial,
                'is_test' => $subscription->isTestPurchase(),
                'price' => $price['amount'] ?? null,
                'currency' => $price['currency'] ?? null,
                'started_at' => $subscription->created_at,
                'expires_at' => $subscription->expires_at,
                'details' => $details,
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
