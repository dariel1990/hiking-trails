<?php

namespace Tests\Feature\Api;

use App\Models\User;
use App\Notifications\PasswordChangedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ChangePasswordTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    /**
     * @return array<string, string>
     */
    private function payload(string $currentPassword): array
    {
        return [
            'current_password' => $currentPassword,
            'password' => 'NewPassw0rd!',
            'password_confirmation' => 'NewPassw0rd!',
        ];
    }

    public function test_the_right_current_password_changes_it(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->putJson('/api/me/password', $this->payload('password'))->assertNoContent();

        $this->assertTrue(Hash::check('NewPassw0rd!', $user->fresh()->password));
        Notification::assertSentTo($user, PasswordChangedNotification::class);
    }

    public function test_a_wrong_current_password_says_so(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->putJson('/api/me/password', $this->payload('not-my-password'))
            ->assertUnprocessable()
            ->assertJson(['message' => 'Current password is incorrect']);

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_a_google_account_is_told_it_has_no_password(): void
    {
        $user = User::create(['name' => 'Google User', 'email' => 'google@example.com', 'google_id' => '123']);
        Sanctum::actingAs($user->fresh());

        $this->putJson('/api/me/password', $this->payload('anything1'))
            ->assertUnprocessable()
            ->assertJson(['message' => 'This account signs in with Google or Apple, so it has no password to change.']);
    }

    public function test_the_profile_says_whether_the_account_has_a_password(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/me')->assertOk()->assertJson(['has_password' => true]);

        Sanctum::actingAs(User::create(['name' => 'Google User', 'email' => 'google@example.com', 'google_id' => '123'])->fresh());
        $this->getJson('/api/me')->assertOk()->assertJson(['has_password' => false]);
    }
}
