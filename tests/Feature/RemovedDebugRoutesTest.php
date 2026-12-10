<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The old mail-debug and one-off migration URLs exposed SMTP settings, sent
 * mail and ran migrations for anyone who visited them. They must stay gone.
 */
class RemovedDebugRoutesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function removedPaths(): array
    {
        return [
            'smtp config' => ['/mail-config-full'],
            'mail env' => ['/mail-env'],
            'mail test config' => ['/mail-test-config'],
            'test mail' => ['/test-mail'],
            'sponsorship migrations' => ['/migrate-sponsorships'],
            'carousel migrations' => ['/migrate-carousel-google'],
        ];
    }

    #[DataProvider('removedPaths')]
    public function test_debug_route_is_gone(string $path): void
    {
        Mail::fake();

        $this->get($path)
            ->assertNotFound()
            ->assertDontSee('password', false);

        Mail::assertNothingSent();
    }
}
