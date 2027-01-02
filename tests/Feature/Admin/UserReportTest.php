<?php

namespace Tests\Feature\Admin;

use App\Models\Subscription;
use App\Models\User;
use App\Models\UserActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->actingAs(User::factory()->createQuietly(['is_admin' => true, 'name' => 'Site Admin', 'created_at' => '2025-01-01']));
    }

    /**
     * @return array<string, array{0: array<string, string>, 1: list<string>}>
     */
    public static function filters(): array
    {
        return [
            'pro' => [['plan' => 'pro'], ['Pia Pro']],
            'past' => [['plan' => 'past'], ['Pat Past']],
            'never subscribed' => [['plan' => 'free'], ['Site Admin', 'Fay Free']],
            'admins' => [['role' => 'admin'], ['Site Admin']],
            'suspended' => [['status' => 'suspended'], ['Fay Free']],
            'not verified' => [['verified' => 'no'], ['Fay Free']],
            'google' => [['method' => 'google'], ['Pia Pro']],
            'active this week' => [['activity' => '7'], ['Pia Pro']],
            'inactive' => [['activity' => 'inactive'], ['Pat Past']],
            'no activity' => [['activity' => 'unknown'], ['Site Admin', 'Fay Free']],
            'joined range' => [['from' => '2024-12-30', 'to' => '2025-01-02'], ['Site Admin']],
            'search by phone' => [['search' => '555-0101'], ['Pat Past']],
        ];
    }

    /**
     * @param  array<string, string>  $query
     * @param  list<string>  $expected
     */
    #[DataProvider('filters')]
    public function test_the_list_and_the_export_use_the_same_filters(array $query, array $expected): void
    {
        $pro = User::factory()->createQuietly(['name' => 'Pia Pro', 'google_id' => 'g1']);
        $past = User::factory()->createQuietly(['name' => 'Pat Past', 'phone' => '250-555-0101']);
        User::factory()->unverified()->createQuietly(['name' => 'Fay Free', 'is_active' => false]);

        Subscription::factory()->active()->create(['user_id' => $pro->id]);
        Subscription::factory()->expired()->create(['user_id' => $past->id]);

        $pro->createToken('ios')->accessToken->forceFill(['last_used_at' => now()->subDay()])->save();
        UserActivityLog::factory()->create(['user_id' => $past->id, 'created_at' => now()->subDays(120)]);

        $listed = $this->get(route('admin.users.index', $query))->assertOk()->viewData('users')->pluck('name');
        $csv = $this->get(route('admin.users.export', $query))->assertOk()->streamedContent();

        $this->assertEqualsCanonicalizing($expected, $listed->all());
        $this->assertCount(count($expected) + 1, explode("\n", trim($csv)));
    }

    public function test_last_active_ignores_failed_sign_ins_and_changes_made_by_an_admin(): void
    {
        $user = User::factory()->createQuietly();
        UserActivityLog::factory()->create(['user_id' => $user->id, 'event' => 'sign_in_failed']);
        UserActivityLog::factory()->create(['user_id' => $user->id, 'event' => 'registered', 'actor_id' => auth()->id()]);

        $listed = $this->get(route('admin.users.index', ['activity' => 'unknown']))->viewData('users');

        $this->assertTrue($listed->contains($user));
    }

    public function test_the_user_page_shows_subscriptions_devices_and_activity(): void
    {
        $user = User::factory()->create(['name' => 'Pia Pro']);
        $subscription = Subscription::factory()->ios()->create(['user_id' => $user->id]);
        $user->createToken('ios');

        $this->get(route('admin.users.show', $user))
            ->assertOk()
            ->assertSee(route('admin.subscriptions.show', $subscription))
            ->assertSee('iOS app')
            ->assertSee('Account created');
    }

    public function test_an_unknown_user_page_is_not_found(): void
    {
        $this->get('/admin/users/999999')->assertNotFound();
        $this->get('/admin/users/abc')->assertNotFound();
    }

    public function test_apple_private_email_accounts_are_hidden_until_shown(): void
    {
        User::factory()->createQuietly(['name' => 'Hidden Person', 'email' => 'abc@privaterelay.appleid.com']);

        $page = $this->get(route('admin.users.index'))->assertDontSee('Hidden Person')->assertSee('1 account with an Apple private email hidden');
        $this->assertSame(1, $page->viewData('stats')['total']);
        $this->assertStringNotContainsString('Hidden Person', $this->get(route('admin.users.export'))->streamedContent());

        $shown = $this->get(route('admin.users.index', ['private_emails' => 'show']))->assertSee('Hidden Person');
        $this->assertSame(2, $shown->viewData('stats')['total']);
        $this->assertStringContainsString('Hidden Person', $this->get(route('admin.users.export', ['private_emails' => 'show']))->streamedContent());
    }
}
