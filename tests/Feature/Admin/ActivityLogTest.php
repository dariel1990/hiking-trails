<?php

namespace Tests\Feature\Admin;

use App\Http\Middleware\AuthenticateAppUser;
use App\Models\Subscription;
use App\Models\SubscriptionHistory;
use App\Models\User;
use App\Models\UserActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    private function admin(): User
    {
        return User::factory()->createQuietly(['is_admin' => true]);
    }

    /**
     * @return list<string>
     */
    private function eventsFor(User $user): array
    {
        return UserActivityLog::query()->where('user_id', $user->id)->orderBy('id')->pluck('event')->all();
    }

    public function test_website_sign_in_failure_and_sign_out_are_logged(): void
    {
        $user = User::factory()->createQuietly(['password' => 'secret-pass']);

        $this->post(route('login.post'), ['email' => $user->email, 'password' => 'wrong']);
        $this->post(route('login.post'), ['email' => $user->email, 'password' => 'secret-pass']);
        $this->post(route('logout'));

        $this->assertSame(['sign_in_failed', 'signed_in', 'signed_out'], $this->eventsFor($user));
        $this->assertDatabaseHas('user_activity_logs', ['event' => 'signed_in', 'channel' => 'web', 'ip_address' => '127.0.0.1']);
    }

    public function test_attempts_on_unknown_addresses_are_not_logged(): void
    {
        $this->post(route('login.post'), ['email' => 'nobody@example.com', 'password' => 'wrong']);

        $this->assertDatabaseCount('user_activity_logs', 0);
    }

    public function test_a_suspended_sign_in_is_logged_once_as_blocked(): void
    {
        $user = User::factory()->createQuietly(['password' => 'secret-pass', 'is_active' => false]);

        $this->post(route('login.post'), ['email' => $user->email, 'password' => 'secret-pass']);

        $this->assertSame(['sign_in_blocked'], $this->eventsFor($user));
    }

    public function test_app_sign_in_and_sign_out_are_logged_with_the_device(): void
    {
        $user = User::factory()->createQuietly(['password' => 'secret-pass']);

        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'wrong', 'device_name' => 'ios']);
        $token = $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'secret-pass', 'device_name' => 'ios'])
            ->assertOk()->json('token');
        $this->postJson('/api/auth/logout', [], ['Authorization' => "Bearer {$token}"])->assertNoContent();

        $this->assertSame(['sign_in_failed', 'signed_in', 'signed_out'], $this->eventsFor($user));
        $this->assertSame(['app', 'iOS app'], [UserActivityLog::first()->channel, UserActivityLog::first()->deviceLabel()]);
    }

    public function test_an_app_opening_a_website_page_is_not_a_sign_in(): void
    {
        $user = User::factory()->createQuietly(['is_active' => true]);
        $token = $user->createToken('ios')->plainTextToken;

        $this->get(route('login'), [AuthenticateAppUser::HEADER => $token]);

        $this->assertAuthenticatedAs($user);
        $this->assertSame([], $this->eventsFor($user));
    }

    public function test_changes_by_an_admin_record_who_made_them(): void
    {
        $admin = $this->admin();
        $user = User::factory()->createQuietly(['email' => 'old@example.com', 'is_admin' => false, 'is_active' => true]);

        $this->actingAs($admin);
        $user->update(['email' => 'new@example.com', 'password' => 'another-pass', 'is_admin' => true, 'is_active' => false]);

        $this->assertSame(['email_changed', 'password_changed', 'role_changed', 'deactivated'], $this->eventsFor($user));
        $this->assertSame([$admin->id], UserActivityLog::query()->distinct()->pluck('actor_id')->all());
        $this->assertSame('old@example.com → new@example.com', UserActivityLog::firstWhere('event', 'email_changed')->detailsLabel());
    }

    public function test_an_automatic_password_rehash_is_not_logged_as_a_password_change(): void
    {
        $user = User::factory()->createQuietly();
        User::query()->whereKey($user->id)->toBase()->update(['password' => Hash::make('secret-pass', ['rounds' => 5])]);

        $this->post(route('login.post'), ['email' => $user->email, 'password' => 'secret-pass']);

        $this->assertSame(['signed_in'], $this->eventsFor($user));
    }

    public function test_sign_in_still_works_when_logging_fails(): void
    {
        $user = User::factory()->createQuietly(['password' => 'secret-pass']);
        Schema::drop('user_activity_logs');

        $this->post(route('login.post'), ['email' => $user->email, 'password' => 'secret-pass']);

        $this->assertAuthenticatedAs($user);
    }

    public function test_deleting_a_user_keeps_only_anonymous_records(): void
    {
        $user = User::factory()->create();
        $subscription = Subscription::factory()->ios()->create([
            'user_id' => $user->id,
            'raw_payload' => ['transaction' => ['price' => 4990, 'currency' => 'CAD']],
        ]);
        $user->update(['email' => 'private@example.com']);

        $user->delete();

        $this->assertDatabaseMissing('subscriptions', ['id' => $subscription->id]);
        $this->assertSame(['purchased', 'account_deleted'], SubscriptionHistory::query()->orderBy('id')->pluck('event')->all());
        $this->assertDatabaseHas('subscription_histories', ['event' => 'account_deleted', 'user_id' => null, 'price' => 4.99, 'product_id' => $subscription->product_id]);
        $this->assertSame(0, SubscriptionHistory::query()->whereNotNull('user_id')->count());

        $logs = UserActivityLog::all();
        $this->assertTrue($logs->contains('event', 'account_deleted'));
        $this->assertTrue($logs->every(fn (UserActivityLog $log): bool => $log->user_id === null && $log->ip_address === null));
        $this->assertStringNotContainsString('private@example.com', $logs->toJson());
    }

    public function test_subscription_changes_build_a_history(): void
    {
        $subscription = Subscription::factory()->trialing()->create();

        $subscription->update(['is_trial' => false, 'expires_at' => now()->addMonth()]);
        $subscription->update(['expires_at' => now()->addMonths(2)]);
        $subscription->update(['expires_at' => $subscription->expires_at->addMinutes(5)]);
        $subscription->update(['auto_renewing' => false]);
        $subscription->update(['status' => 'expired']);

        $this->assertSame(
            ['trial_started', 'trial_converted', 'renewed', 'renewal_turned_off', 'expired'],
            $subscription->histories()->orderBy('id')->pluck('event')->all(),
        );
    }

    public function test_an_admin_extension_is_recorded_with_the_admin(): void
    {
        $admin = $this->admin();
        $subscription = Subscription::factory()->active()->create();

        $this->actingAs($admin)->post(route('admin.subscriptions.extend', $subscription), ['days' => 30]);

        $this->assertDatabaseHas('subscription_histories', ['subscription_id' => $subscription->id, 'event' => 'admin_extended', 'actor_id' => $admin->id]);
    }

    public function test_the_log_page_filters_and_exports_both_logs(): void
    {
        $admin = $this->admin();
        $user = User::factory()->createQuietly(['name' => 'Pia Pro']);
        UserActivityLog::factory()->create(['user_id' => $user->id, 'event' => 'signed_in', 'channel' => 'app']);
        UserActivityLog::factory()->create(['event' => 'password_changed']);
        SubscriptionHistory::factory()->create(['user_id' => $user->id, 'event' => 'renewed']);
        SubscriptionHistory::factory()->create(['user_id' => null, 'event' => 'account_deleted']);

        $this->actingAs($admin);

        $logs = $this->get(route('admin.activity-logs.index', ['event' => 'signed_in', 'source' => 'app', 'search' => 'pia']))->assertOk()->viewData('logs');
        $this->assertSame([$user->id], $logs->pluck('user_id')->all());

        $this->get(route('admin.activity-logs.index', ['log' => 'subscriptions']))->assertOk()->assertSee('Renewed')->assertSee('Deleted user');

        $this->assertStringContainsString('Pia Pro', $this->get(route('admin.activity-logs.export', ['event' => 'signed_in']))->streamedContent());
        $csv = $this->get(route('admin.activity-logs.export', ['log' => 'subscriptions', 'event' => 'renewed']))->streamedContent();
        $this->assertStringContainsString('4.99', $csv);
        $this->assertStringNotContainsString('Deleted user', $csv);
    }

    public function test_old_activity_is_pruned_and_subscription_history_is_kept(): void
    {
        $old = UserActivityLog::factory()->create(['created_at' => now()->subMonths(13)]);
        $recent = UserActivityLog::factory()->create(['created_at' => now()->subMonths(11)]);
        $history = SubscriptionHistory::factory()->create(['created_at' => now()->subYears(3)]);

        $this->artisan('model:prune', ['--model' => [UserActivityLog::class]])->assertSuccessful();

        $this->assertModelMissing($old);
        $this->assertModelExists($recent);
        $this->assertModelExists($history);
    }
}
