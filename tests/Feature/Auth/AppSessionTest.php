<?php

namespace Tests\Feature\Auth;

use App\Http\Middleware\AuthenticateAppUser;
use App\Models\LightsContest;
use App\Models\LightsContestEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The apps send their API token when opening a website page, which signs the
 * user in there for as long as the token lasts.
 */
class AppSessionTest extends TestCase
{
    use RefreshDatabase;

    private const APP = 'Mozilla/5.0 (Linux; Android 15; wv) Chrome/143.0 Mobile Safari/537.36 XploreSmithersApp/1.0';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_app_user_can_vote_without_signing_in_again(): void
    {
        $contest = LightsContest::factory()->create();
        $entry = LightsContestEntry::factory()->for($contest, 'contest')->create();
        $user = User::factory()->create();

        $this->openInApp(route('christmas-lights'), $this->tokenFor($user))
            ->assertOk()
            ->assertSee('isGuest: false', false);

        $this->freshRequest()
            ->postJson(route('christmas-lights.vote', $contest), ['entry_id' => $entry->id])
            ->assertOk();

        $this->assertDatabaseHas('lights_contest_votes', ['user_id' => $user->id, 'lights_contest_entry_id' => $entry->id]);
    }

    public function test_protected_page_opens_on_the_first_request(): void
    {
        $this->openInApp(route('settings.profile'), $this->tokenFor(User::factory()->create()))->assertOk();
    }

    public function test_opening_login_with_a_token_returns_to_the_page_that_needed_it(): void
    {
        $this->get(route('christmas-lights.sign-in'))->assertRedirect(route('login'));

        $this->openInApp(route('login'), $this->tokenFor(User::factory()->create()))
            ->assertRedirect(route('christmas-lights.sign-in'));
        $this->freshRequest()->get(route('christmas-lights.sign-in'))->assertRedirect(route('christmas-lights'));
    }

    public function test_unknown_token_is_a_guest(): void
    {
        $this->openInApp(route('login'), '999|not-a-token')->assertOk();
        $this->assertGuest();
    }

    public function test_deactivated_user_is_a_guest(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->openInApp(route('login'), $this->tokenFor($user))->assertOk();
        $this->assertGuest();
    }

    public function test_signing_out_of_the_app_ends_the_web_session(): void
    {
        $user = User::factory()->create();
        $rememberToken = $user->remember_token;
        $this->openInApp(route('settings.profile'), $this->tokenFor($user))->assertOk();

        $user->tokens()->delete();

        $this->freshRequest()->get(route('settings.profile'))->assertRedirect(route('login'));
        $this->assertSame($rememberToken, $user->fresh()->remember_token);
    }

    public function test_deactivating_the_account_ends_the_web_session(): void
    {
        $user = User::factory()->create();
        $this->openInApp(route('settings.profile'), $this->tokenFor($user))->assertOk();

        $user->update(['is_active' => false]);

        $this->freshRequest()->get(route('settings.profile'))->assertRedirect(route('login'));
    }

    public function test_switching_accounts_in_the_app_switches_the_website(): void
    {
        [$first, $second] = User::factory()->count(2)->create();

        $this->openInApp(route('settings.profile'), $this->tokenFor($first))->assertOk();
        $this->assertAuthenticatedAs($first);

        $this->openInApp(route('settings.profile'), $this->tokenFor($second))->assertOk();
        $this->assertAuthenticatedAs($second);
    }

    public function test_opening_another_page_keeps_the_csrf_token(): void
    {
        $token = $this->tokenFor(User::factory()->create());

        $this->openInApp(route('settings.profile'), $token)->assertOk();
        $csrfToken = session()->token();
        $this->openInApp(route('settings.account'), $token)->assertOk();

        $this->assertSame($csrfToken, session()->token());
    }

    public function test_browser_sign_in_does_not_depend_on_tokens(): void
    {
        $user = User::factory()->create();

        $this->post(route('login.post'), ['email' => $user->email, 'password' => 'password'])->assertRedirect();

        $this->freshRequest()->get(route('settings.profile'))->assertOk();
        $this->assertFalse(session()->has(AuthenticateAppUser::SESSION_KEY));
    }

    public function test_app_session_cannot_open_the_admin_area(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->openInApp(route('admin.dashboard'), $this->tokenFor($admin))->assertRedirect(route('admin.login'));
        $this->freshRequest()->get(route('admin.login'))->assertOk();

        $this->freshRequest()
            ->post(route('admin.login.post'), ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
        $this->freshRequest()->get(route('admin.christmas-lights.index'))->assertOk();
    }

    /** @return array<string, array{string}> */
    public static function pagesThatCouldSellPro(): array
    {
        return ['the Pro page' => ['/pro'], 'any other page' => ['/christmas-lights']];
    }

    #[DataProvider('pagesThatCouldSellPro')]
    public function test_web_plans_are_not_offered_in_the_app(string $path): void
    {
        config(['services.stripe.enabled' => true, 'subscriptions.enabled' => true]);
        LightsContest::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get($path)
            ->assertOk()
            ->assertSee(route('pro.checkout'), false);

        $this->withHeader('User-Agent', self::APP)
            ->get($path)
            ->assertOk()
            ->assertDontSee(route('pro.checkout'), false);
    }

    public function test_web_checkout_is_refused_in_the_app(): void
    {
        config(['services.stripe.enabled' => true, 'subscriptions.enabled' => true]);

        $this->actingAs(User::factory()->create())
            ->withHeader('User-Agent', self::APP)
            ->post(route('pro.checkout'), ['plan' => 'monthly'])
            ->assertRedirect(route('pro.show'));
    }

    private function tokenFor(User $user): string
    {
        return $user->createToken('android')->plainTextToken;
    }

    /**
     * Opens a page the way the app does. The header goes with this request only;
     * links followed inside the page rely on the session.
     */
    private function openInApp(string $url, string $token): TestResponse
    {
        return $this->freshRequest()->get($url, [
            'User-Agent' => self::APP,
            AuthenticateAppUser::HEADER => $token,
        ]);
    }

    /**
     * Forgets the user kept in memory so the next request reads the session.
     */
    private function freshRequest(): static
    {
        Auth::forgetGuards();

        return $this;
    }
}
