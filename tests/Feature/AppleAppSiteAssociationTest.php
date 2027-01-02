<?php

namespace Tests\Feature;

use Tests\TestCase;

class AppleAppSiteAssociationTest extends TestCase
{
    public function test_iphone_app_is_allowed_to_open_shared_pages(): void
    {
        $response = $this->get('/.well-known/apple-app-site-association');

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('applinks.details.0.appIDs.0', 'MX87QK6VWB.com.xploresmithers.app')
            ->assertJsonFragment(['/' => '/trails*'])
            ->assertJsonFragment(['/' => '/tours*'])
            ->assertJsonMissing(['/' => '/admin*']);
    }

    public function test_file_is_missing_when_no_app_is_configured(): void
    {
        config(['services.ios_app.universal_link_app_id' => null]);

        $this->get('/.well-known/apple-app-site-association')->assertNotFound();
    }
}
