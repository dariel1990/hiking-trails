<?php

namespace App\Observers;

use App\Models\Subscription;
use App\Services\SubscriptionHistoryRecorder;
use Illuminate\Support\Carbon;

/**
 * Writes the subscription history shown to admins. Like {@see SubscriptionObserver}
 * it works from column changes, so every store and the admin panel are covered and
 * repeated syncs add nothing.
 */
class SubscriptionHistoryObserver
{
    public function __construct(private readonly SubscriptionHistoryRecorder $recorder) {}

    public function created(Subscription $subscription): void
    {
        $event = match (true) {
            $subscription->status === 'expired' => 'expired',
            in_array($subscription->status, ['canceled', 'cancelled'], true) => 'canceled',
            (bool) $subscription->is_trial => 'trial_started',
            default => 'purchased',
        };

        $this->recorder->record($event, $subscription);
    }

    public function updated(Subscription $subscription): void
    {
        if ($subscription->wasChanged('expires_at') && request()->routeIs('admin.subscriptions.extend')) {
            $this->recorder->record('admin_extended', $subscription, actorId: auth()->id());

            return;
        }

        if ($subscription->wasChanged('product_id')) {
            $this->recorder->record('plan_changed', $subscription, ['from' => $subscription->getOriginal('product_id')]);
        }

        $event = $this->lifecycleEvent($subscription);

        if ($event !== null) {
            $this->recorder->record($event, $subscription);
        }

        if ($subscription->wasChanged('auto_renewing') && $subscription->status === 'active') {
            $this->recorder->record($subscription->auto_renewing ? 'renewal_turned_on' : 'renewal_turned_off', $subscription);
        }
    }

    private function lifecycleEvent(Subscription $subscription): ?string
    {
        if ($subscription->wasChanged('is_trial') && ! $subscription->is_trial && $subscription->status === 'active') {
            return 'trial_converted';
        }

        if ($subscription->wasChanged('status')) {
            return match ($subscription->status) {
                'active' => 'reactivated',
                'in_grace_period', 'on_hold' => 'payment_failed',
                'canceled', 'cancelled' => 'canceled',
                'expired' => 'expired',
                default => null,
            };
        }

        return $this->wasRenewed($subscription) ? 'renewed' : null;
    }

    /**
     * The end date moved on by more than a day. Stores nudge it by seconds or
     * hours on ordinary syncs, which is not a renewal.
     */
    private function wasRenewed(Subscription $subscription): bool
    {
        $previous = $subscription->getOriginal('expires_at');

        return $subscription->status === 'active'
            && ! $subscription->is_trial
            && $subscription->wasChanged('expires_at')
            && $previous instanceof Carbon
            && $subscription->expires_at !== null
            && $subscription->expires_at->gt($previous->copy()->addDay());
    }
}
