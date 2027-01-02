<?php

namespace Tests\Feature\Api;

use App\Models\Subscription;
use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class IosTrialRefusalTest extends TestCase
{
    use RefreshDatabase;

    private const BODY = ['productId' => 'xs_offline_annual', 'transactionId' => '704891234567890123'];

    private string $keyPath = '';

    private string $publicKey = '';

    protected function setUp(): void
    {
        parent::setUp();

        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
        openssl_pkey_export($key, $pem);
        $this->publicKey = openssl_pkey_get_details($key)['key'];
        $this->keyPath = (string) tempnam(sys_get_temp_dir(), 'p8');
        file_put_contents($this->keyPath, $pem);

        config()->set('services.app_store', [
            'issuer_id' => 'issuer-1',
            'key_id' => 'KEY1',
            'private_key' => $this->keyPath,
            'bundle_id' => 'com.xploresmithers.app',
        ]);
    }

    protected function tearDown(): void
    {
        @unlink($this->keyPath);

        parent::tearDown();
    }

    public function test_it_needs_a_signed_in_user(): void
    {
        $this->postJson('/api/billing/ios-trial-refusal', self::BODY)->assertUnauthorized();
    }

    public function test_it_signs_the_refusal_apple_expects_after_pro_from_any_store(): void
    {
        foreach (['web', 'android', 'ios'] as $store) {
            $user = User::factory()->create();
            $factory = Subscription::factory()->expired();
            ($store === 'android' ? $factory : $factory->{$store}())->create(['user_id' => $user->id]);
            Sanctum::actingAs($user);

            $jws = $this->postJson('/api/billing/ios-trial-refusal', self::BODY)->assertOk()->json('refusal');

            $header = new \stdClass;
            $claims = (array) JWT::decode($jws, new Key($this->publicKey, 'ES256'), $header);

            $this->assertSame(['typ' => 'JWT', 'alg' => 'ES256', 'kid' => 'KEY1'], (array) $header);
            $this->assertFalse($claims['allowIntroductoryOffer']);
            $this->assertSame('introductory-offer-eligibility', $claims['aud']);
            $this->assertSame('issuer-1', $claims['iss']);
            $this->assertSame('com.xploresmithers.app', $claims['bid']);
            $this->assertSame(self::BODY['productId'], $claims['productId']);
            $this->assertSame(self::BODY['transactionId'], $claims['transactionId']);
            $this->assertTrue(Str::isUuid($claims['nonce']));
            $this->assertArrayNotHasKey('exp', $claims);
        }
    }

    public function test_a_new_customer_keeps_the_trial(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/billing/ios-trial-refusal', self::BODY)->assertOk()->assertExactJson(['refusal' => null]);
    }

    public function test_it_checks_the_plan_and_customer_id(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/billing/ios-trial-refusal', ['productId' => 'nope', 'transactionId' => 'a b'])
            ->assertUnprocessable()->assertJsonValidationErrors(['productId', 'transactionId']);
    }

    public function test_a_missing_apple_key_is_reported(): void
    {
        config()->set('services.app_store.private_key', null);
        $user = User::factory()->create();
        Subscription::factory()->web()->expired()->create(['user_id' => $user->id]);
        Sanctum::actingAs($user);

        $this->postJson('/api/billing/ios-trial-refusal', self::BODY)->assertUnprocessable();
    }
}
