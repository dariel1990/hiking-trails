<?php

namespace Tests\Feature\Api;

use App\Models\Subscription;
use App\Notifications\SubscriptionCanceledNotification;
use App\Services\GooglePlaySubscriptionVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Mockery\MockInterface;
use Tests\TestCase;

class BillingRtdnTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        config(['services.google_play.rtdn_token' => 'shhh']);
    }

    /**
     * @param  array<string, mixed>  $subscriptionNotification
     * @return array<string, mixed>
     */
    private function envelope(array $subscriptionNotification): array
    {
        $data = base64_encode(json_encode([
            'version' => '1.0',
            'packageName' => 'com.xploresmithers.app',
            'subscriptionNotification' => $subscriptionNotification,
        ]));

        return ['message' => ['data' => $data]];
    }

    public function test_wrong_token_is_forbidden(): void
    {
        $this->postJson('/api/billing/rtdn?token=nope', $this->envelope([
            'notificationType' => 2,
            'purchaseToken' => 'tok_x',
        ]))->assertStatus(403);
    }

    public function test_reachable_without_app_key_even_when_one_is_configured(): void
    {
        // With VerifyAppKey active, an unexempted route would 401 a header-less
        // request. Pub/Sub sends no X-App-Key, so the route must be exempt.
        config(['services.app_api_key' => 'a-real-key']);

        $this->postJson('/api/billing/rtdn?token=shhh', $this->envelope([
            'notificationType' => 13,
            'purchaseToken' => 'tok_unknown',
        ]))->assertNoContent();
    }

    public function test_unknown_purchase_token_is_acknowledged_without_creating_a_row(): void
    {
        $this->postJson('/api/billing/rtdn?token=shhh', $this->envelope([
            'notificationType' => 13,
            'purchaseToken' => 'tok_never_seen',
        ]))->assertNoContent();

        $this->assertDatabaseCount('subscriptions', 0);
    }

    public function test_known_token_is_resynced_from_google_and_records_the_notification_type(): void
    {
        $subscription = Subscription::factory()->create([
            'purchase_token' => 'tok_known',
            'status' => 'active',
            'auto_renewing' => true,
        ]);

        $this->mock(GooglePlaySubscriptionVerifier::class, function (MockInterface $m): void {
            $m->shouldReceive('getSubscription')->once()->with('tok_known')->andReturn([
                'subscriptionState' => 'SUBSCRIPTION_STATE_CANCELED',
                'lineItems' => [[
                    'expiryTime' => now()->addDays(5)->toIso8601String(),
                    'autoRenewingPlan' => ['autoRenewEnabled' => false],
                ]],
            ]);
        });

        // notificationType 3 = SUBSCRIPTION_CANCELED
        $this->postJson('/api/billing/rtdn?token=shhh', $this->envelope([
            'notificationType' => 3,
            'purchaseToken' => 'tok_known',
        ]))->assertNoContent();

        $subscription->refresh();
        $this->assertSame('active', $subscription->status);
        $this->assertFalse($subscription->auto_renewing);
        $this->assertSame(3, $subscription->latest_notification_type);
        $this->assertTrue($subscription->isEntitled());
        Notification::assertSentTo($subscription->user, SubscriptionCanceledNotification::class);

        $this->travel(6)->days();
        $this->assertFalse($subscription->fresh()->isEntitled());
    }

    public function test_canceling_after_the_paid_time_ran_out_ends_pro(): void
    {
        $this->assertNotEntitledAfter('SUBSCRIPTION_STATE_CANCELED', now()->subHour()->toIso8601String());
    }

    public function test_a_revoked_purchase_ends_pro_at_once(): void
    {
        $this->assertNotEntitledAfter('SUBSCRIPTION_STATE_EXPIRED', now()->subMinute()->toIso8601String());
    }

    public function test_migration_restores_canceled_subscribers_with_time_left_only(): void
    {
        $canceledOnGoogle = ['platform' => 'android', 'status' => 'canceled', 'raw_payload' => ['subscriptionState' => 'SUBSCRIPTION_STATE_CANCELED']];
        $timeLeft = Subscription::factory()->create([...$canceledOnGoogle, 'expires_at' => now()->addDays(5)]);
        $ranOut = Subscription::factory()->create([...$canceledOnGoogle, 'expires_at' => now()->subDay()]);
        $byAdmin = Subscription::factory()->create([...$canceledOnGoogle, 'expires_at' => now()->addDays(5), 'raw_payload' => ['subscriptionState' => 'SUBSCRIPTION_STATE_ACTIVE']]);

        (require glob(database_path('migrations/*restore_pro_for_canceled_google_play_subscriptions.php'))[0])->up();

        $this->assertTrue($timeLeft->fresh()->isEntitled());
        $this->assertFalse($timeLeft->fresh()->auto_renewing);
        $this->assertSame('canceled', $ranOut->fresh()->status);
        $this->assertSame('canceled', $byAdmin->fresh()->status);
    }

    private function assertNotEntitledAfter(string $state, string $expiryTime): void
    {
        $subscription = Subscription::factory()->create(['purchase_token' => 'tok_known', 'status' => 'active']);

        $this->mock(GooglePlaySubscriptionVerifier::class, function (MockInterface $m) use ($state, $expiryTime): void {
            $m->shouldReceive('getSubscription')->once()->andReturn([
                'subscriptionState' => $state,
                'lineItems' => [['expiryTime' => $expiryTime]],
            ]);
        });

        $this->postJson('/api/billing/rtdn?token=shhh', $this->envelope([
            'notificationType' => 12,
            'purchaseToken' => 'tok_known',
        ]))->assertNoContent();

        $this->assertSame('expired', $subscription->fresh()->status);
        $this->assertFalse($subscription->fresh()->isEntitled());
    }
}
