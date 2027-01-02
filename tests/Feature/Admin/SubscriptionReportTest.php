<?php

namespace Tests\Feature\Admin;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SubscriptionReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->actingAs(User::factory()->create(['is_admin' => true, 'name' => 'Site Admin']));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function subscriber(string $name, array $attributes = []): Subscription
    {
        return Subscription::factory()->create([
            'user_id' => User::factory()->create(['name' => $name])->id,
            'product_id' => 'xs_offline_monthly',
            ...$attributes,
        ]);
    }

    /**
     * @return array<string, array{0: array<string, string>, 1: list<string>}>
     */
    public static function filters(): array
    {
        return [
            'current' => [['status' => 'current'], ['Ann Annual', 'Tia Trial']],
            'cancelled, either spelling' => [['status' => 'canceled'], ['Cal Canceled', 'Cam Cancelled']],
            'renewal pending' => [['status' => 'renewal_pending'], ['Pen Pending']],
            'expired includes ended without renewal' => [['status' => 'expired'], ['Eve Ended']],
            'expiring soon' => [['status' => 'expiring_soon'], ['Tia Trial']],
            'platform' => [['platform' => 'ios'], ['Ann Annual']],
            'plan' => [['plan' => 'annual'], ['Ann Annual']],
            'trial' => [['type' => 'trial'], ['Tia Trial']],
            'auto-renew off' => [['renewal' => 'off'], ['Cal Canceled', 'Eve Ended']],
            'test purchases' => [['purchase' => 'test'], ['Tia Trial']],
            'real purchases' => [['purchase' => 'real', 'status' => 'current'], ['Ann Annual']],
            'search by name' => [['search' => 'ann ann'], ['Ann Annual']],
            'search by order id' => [['search' => 'GPA.1'], ['Cal Canceled']],
            'combined with no match' => [['platform' => 'web', 'plan' => 'annual'], []],
        ];
    }

    /**
     * @param  array<string, string>  $query
     * @param  list<string>  $expected
     */
    #[DataProvider('filters')]
    public function test_the_list_and_the_export_use_the_same_filters(array $query, array $expected): void
    {
        $this->subscriber('Ann Annual', ['platform' => 'ios', 'product_id' => 'xs_offline_annual', 'expires_at' => now()->addMonths(10)]);
        $this->subscriber('Tia Trial', ['is_trial' => true, 'expires_at' => now()->addDays(3), 'raw_payload' => ['testPurchase' => []]]);
        $this->subscriber('Cal Canceled', ['status' => 'canceled', 'auto_renewing' => false, 'raw_payload' => ['latestOrderId' => 'GPA.1']]);
        $this->subscriber('Cam Cancelled', ['status' => 'cancelled']);
        $this->subscriber('Pen Pending', ['status' => 'active', 'expires_at' => now()->subHour()]);

        $this->subscriber('Eve Ended', ['status' => 'active', 'auto_renewing' => false, 'expires_at' => now()->subHour()]);

        $listed = $this->get(route('admin.subscriptions.index', $query))->assertOk()->viewData('subscriptions')->pluck('user.name');
        $csv = $this->get(route('admin.subscriptions.export', $query))->assertOk()->streamedContent();

        $this->assertEqualsCanonicalizing($expected, $listed->all());
        $this->assertCount(count($expected) + 1, explode("\n", trim($csv)));
        foreach ($expected as $name) {
            $this->assertStringContainsString($name, $csv);
        }
    }

    public function test_dates_are_filtered_as_local_days(): void
    {
        // 06:00 UTC on 2 March is still 1 March in British Columbia.
        $this->subscriber('Late Evening', ['created_at' => '2026-03-02 06:00:00']);
        $this->subscriber('Next Day', ['created_at' => '2026-03-02 20:00:00']);

        $listed = $this->get(route('admin.subscriptions.index', ['from' => '2026-03-01', 'to' => '2026-03-01']))->viewData('subscriptions');

        $this->assertSame(['Late Evening'], $listed->pluck('user.name')->all());
    }

    public function test_unknown_filter_values_are_ignored(): void
    {
        $this->subscriber('Ann');

        $this->get('/admin/subscriptions?status=nope&from=2026-99-99&sort=password&search[]=x')
            ->assertOk()
            ->assertSee('Ann');
    }

    public function test_it_sorts_by_user_name(): void
    {
        $this->subscriber('Zoe');
        $this->subscriber('Abe');

        $listed = $this->get(route('admin.subscriptions.index', ['sort' => 'name', 'dir' => 'asc']))->viewData('subscriptions');

        $this->assertSame(['Abe', 'Zoe'], $listed->pluck('user.name')->all());
    }

    public function test_cards_count_iphone_and_trial_subscribers(): void
    {
        $this->subscriber('Ann', ['platform' => 'ios']);
        $this->subscriber('Tia', ['platform' => 'ios', 'is_trial' => true]);
        $this->subscriber('Old', ['platform' => 'ios', 'status' => 'expired']);

        $stats = $this->get(route('admin.subscriptions.index'))->viewData('stats');

        $this->assertSame(2, $stats['active']);
        $this->assertSame(2, $stats['ios']);
        $this->assertSame(1, $stats['trial']);
    }

    public function test_only_close_end_dates_are_marked_soon(): void
    {
        $this->subscriber('Ann', ['expires_at' => now()->addDays(300)]);
        $this->get(route('admin.subscriptions.index'))->assertDontSee('(soon)');

        $this->subscriber('Bea', ['expires_at' => now()->addDays(2)]);
        $this->get(route('admin.subscriptions.index'))->assertSee('(soon)');
    }

    /**
     * @return array<string, array{0: string, 1: array<string, mixed>, 2: ?string}>
     */
    public static function prices(): array
    {
        return [
            'google' => ['android', ['lineItems' => [['autoRenewingPlan' => ['recurringPrice' => ['currencyCode' => 'CAD', 'units' => '39', 'nanos' => 990000000]]]]], '39.99 CAD'],
            'google without cents' => ['android', ['lineItems' => [['autoRenewingPlan' => ['recurringPrice' => ['currencyCode' => 'PHP', 'units' => '240']]]]], '240.00 PHP'],
            'apple' => ['ios', ['transaction' => ['price' => 4990, 'currency' => 'CAD']], '4.99 CAD'],
            'apple trial' => ['ios', ['transaction' => ['price' => 0, 'currency' => 'CAD']], null],
            'stripe' => ['web', ['items' => ['data' => [['price' => ['unit_amount' => 3999, 'currency' => 'usd']]]]], '39.99 USD'],
            'nothing stored' => ['web', [], null],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    #[DataProvider('prices')]
    public function test_the_price_is_read_from_each_store(string $platform, array $payload, ?string $expected): void
    {
        $this->assertSame($expected, (new Subscription(['platform' => $platform, 'raw_payload' => $payload]))->priceLabel());
    }

    public function test_the_export_cannot_carry_a_spreadsheet_formula(): void
    {
        $this->subscriber('=HYPERLINK("http://bad.test")');

        $csv = $this->get(route('admin.subscriptions.export'))->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }

    public function test_the_detail_page_shows_history_and_other_subscriptions(): void
    {
        $subscription = $this->subscriber('Ann');
        $other = Subscription::factory()->web()->expired()->create(['user_id' => $subscription->user_id]);

        $this->get(route('admin.subscriptions.show', $subscription))
            ->assertOk()
            ->assertSee('Purchased')
            ->assertSee(route('admin.subscriptions.show', $other));
    }

    public function test_admins_can_no_longer_cancel_for_a_customer(): void
    {
        $subscription = $this->subscriber('Ann');

        $this->assertFalse(Route::has('admin.subscriptions.cancel'));
        $this->get(route('admin.subscriptions.show', $subscription))->assertDontSee('Cancel subscription');
        $this->post("/admin/subscriptions/{$subscription->id}/cancel");
        $this->assertSame('active', $subscription->fresh()->status);
    }

    public function test_members_cannot_see_or_export_reports(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => false]));

        foreach (['admin.subscriptions.index', 'admin.subscriptions.export', 'admin.users.export', 'admin.activity-logs.index', 'admin.activity-logs.export'] as $route) {
            $this->assertNotSame(200, $this->get(route($route))->getStatusCode(), $route);
        }
    }

    public function test_apple_private_email_subscribers_are_hidden_until_shown(): void
    {
        $this->subscriber('Ann');
        $hidden = Subscription::factory()->ios()->create([
            'user_id' => User::factory()->create(['name' => 'Hidden Person', 'email' => 'abc@privaterelay.appleid.com'])->id,
        ]);

        $page = $this->get(route('admin.subscriptions.index'))->assertDontSee('Hidden Person')->assertSee('1 subscription with an Apple private email hidden');
        $this->assertSame(1, $page->viewData('stats')['active']);
        $this->assertStringNotContainsString('Hidden Person', $this->get(route('admin.subscriptions.export'))->streamedContent());

        $shown = $this->get(route('admin.subscriptions.index', ['private_emails' => 'show']))->assertSee('Hidden Person');
        $this->assertSame(2, $shown->viewData('stats')['active']);
        $this->assertStringContainsString('Hidden Person', $this->get(route('admin.subscriptions.export', ['private_emails' => 'show']))->streamedContent());
        $this->assertModelExists($hidden);
    }
}
