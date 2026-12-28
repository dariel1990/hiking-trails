<?php

namespace Tests\Feature\Admin;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * "Photos with Santa" button, switched on in Settings → Events. Inside the apps
 * it opens the SmugMug gallery once the URL is set, and pops up a "still
 * processing" message before then. On the website, while "app only" is on, it
 * asks visitors to download the app and never reveals the gallery URL.
 */
class SantaGalleryBannerTest extends TestCase
{
    use RefreshDatabase;

    private const GALLERY_URL = 'https://example.smugmug.com/Santa-2026';

    private const APP_STORE_URL = 'https://apps.apple.com/app/xplore-smithers/id123';

    private const PLAY_STORE_URL = 'https://play.google.com/store/apps/details?id=com.xploresmithers';

    private const APP_USER_AGENT = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 XploreSmithersApp/1.0';

    private const IPHONE_SAFARI_USER_AGENT = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 Version/18.0 Mobile/15E148 Safari/604.1';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.ios_app.app_store_url' => self::APP_STORE_URL,
            'services.android_app.play_store_url' => self::PLAY_STORE_URL,
        ]);
    }

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    private function inApp(): static
    {
        return $this->withHeader('User-Agent', self::APP_USER_AGENT);
    }

    /**
     * @return array<string, string|null>
     */
    private function eventsPayload(array $overrides = []): array
    {
        return array_merge([
            'group' => 'events',
            'event_page_layout' => 'premium',
            'event_accent_color' => '#2C5F5D',
            'event_christmas_accent_color' => '#B3202A',
            'santa_button_enabled' => '1',
            'santa_gallery_url' => self::GALLERY_URL,
            'santa_gallery_label' => 'Photos with Santa',
            'santa_gallery_pending_message' => 'The elves are still developing the photos.',
            'santa_gallery_app_only' => '1',
            'santa_gallery_app_message' => 'Download the app to see Santa.',
        ], $overrides);
    }

    public function test_in_the_app_the_button_opens_the_gallery(): void
    {
        Setting::set('santa_gallery_url', self::GALLERY_URL);

        $this->inApp()->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.self::GALLERY_URL.'" target="_blank"', false)
            ->assertSee('Photos with Santa')
            ->assertDontSee('Elves at work')
            ->assertDontSee('Get the app to see them!');
    }

    public function test_in_the_app_without_a_url_the_button_pops_up_the_processing_message(): void
    {
        $this->inApp()->get(route('home'))
            ->assertOk()
            ->assertSee('Photos with Santa')
            ->assertSee('@click="popup = true"', false)
            ->assertSee('Elves at work')
            ->assertSee('Santa&#039;s elves are still developing the photos', false)
            ->assertDontSee('Get the app to see them!');
    }

    public function test_on_the_website_the_button_asks_visitors_to_get_the_app(): void
    {
        Setting::set('santa_gallery_url', self::GALLERY_URL);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Photos with Santa')
            ->assertSee('@click="popup = true"', false)
            ->assertSee('Get the app to see them!')
            ->assertSee('Santa&#039;s photos live in the Xplore Smithers app!', false)
            ->assertSee(self::APP_STORE_URL)
            ->assertSee(self::PLAY_STORE_URL, false)
            ->assertDontSee(self::GALLERY_URL)
            ->assertDontSee('Elves at work');
    }

    public function test_on_an_iphone_browser_only_the_app_store_is_offered(): void
    {
        $this->withHeader('User-Agent', self::IPHONE_SAFARI_USER_AGENT)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Get the app to see them!')
            ->assertSee(self::APP_STORE_URL)
            ->assertDontSee(self::PLAY_STORE_URL, false);
    }

    public function test_on_an_android_browser_only_google_play_is_offered(): void
    {
        $this->withHeader('User-Agent', 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Mobile Safari/537.36')
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Get the app to see them!')
            ->assertSee(self::PLAY_STORE_URL, false)
            ->assertDontSee(self::APP_STORE_URL);
    }

    public function test_a_custom_get_the_app_message_shows(): void
    {
        Setting::set('santa_gallery_app_message', 'Grab the app for your Santa pics!');

        $this->get(route('home'))->assertSee('Grab the app for your Santa pics!');
    }

    public function test_with_app_only_off_the_website_opens_the_gallery(): void
    {
        Setting::set('santa_gallery_app_only', false);
        Setting::set('santa_gallery_url', self::GALLERY_URL);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.self::GALLERY_URL.'"', false)
            ->assertDontSee('Get the app to see them!');
    }

    public function test_without_store_links_the_website_falls_back_to_the_gallery(): void
    {
        config([
            'services.ios_app.app_store_url' => null,
            'services.android_app.play_store_url' => null,
        ]);
        Setting::set('santa_gallery_url', self::GALLERY_URL);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.self::GALLERY_URL.'"', false)
            ->assertDontSee('Get the app to see them!');
    }

    public function test_a_custom_processing_message_shows_in_the_app(): void
    {
        Setting::set('santa_gallery_pending_message', 'Rudolph is still sorting the photos!');

        $this->inApp()->get(route('home'))->assertSee('Rudolph is still sorting the photos!');
    }

    public function test_turning_the_button_off_hides_it(): void
    {
        Setting::set('santa_button_enabled', false);
        Setting::set('santa_gallery_url', self::GALLERY_URL);

        $this->inApp()->get(route('home'))
            ->assertOk()
            ->assertDontSee('Photos with Santa')
            ->assertDontSee(self::GALLERY_URL);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Photos with Santa');
    }

    public function test_the_button_uses_custom_text(): void
    {
        Setting::set('santa_gallery_label', 'See your Santa photos');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('See your Santa photos');
    }

    public function test_the_button_shows_the_santa_icon_on_the_button(): void
    {
        Setting::set('santa_gallery_url', self::GALLERY_URL);
        Setting::set('santa_gallery_label', '🎅 Photos with Santa');

        $response = $this->inApp()->get(route('home'))->assertOk();

        $this->assertSame(1, substr_count($response->getContent(), '🎅'));
        $response->assertSee('Photos with Santa');
    }

    /**
     * @return array<string, array{0: string, 1: array<string, string>}>
     */
    public static function buttonPages(): array
    {
        return [
            'home' => ['home', []],
            'hiking trails' => ['trails.index', []],
            'fishing lakes' => ['fishing-lakes.index', []],
            'ski trails' => ['trail-networks.index', ['type' => 'ski']],
            'mountain bike trails' => ['trail-networks.index', ['type' => 'mountain_biking']],
            'tours' => ['tours.index', []],
            'local events' => ['local-events.index', []],
            'businesses' => ['businesses.public.index', []],
            'towns' => ['towns.index', []],
        ];
    }

    /**
     * @param  array<string, string>  $parameters
     */
    #[DataProvider('buttonPages')]
    public function test_the_listed_pages_open_the_gallery_in_the_app(string $routeName, array $parameters): void
    {
        Setting::set('santa_gallery_url', self::GALLERY_URL);

        $this->inApp()->get(route($routeName, $parameters))
            ->assertOk()
            ->assertSee('href="'.self::GALLERY_URL.'"', false)
            ->assertSee('Photos with Santa');
    }

    /**
     * @param  array<string, string>  $parameters
     */
    #[DataProvider('buttonPages')]
    public function test_the_listed_pages_ask_website_visitors_to_get_the_app(string $routeName, array $parameters): void
    {
        Setting::set('santa_gallery_url', self::GALLERY_URL);

        $this->get(route($routeName, $parameters))
            ->assertOk()
            ->assertSee('Get the app to see them!')
            ->assertDontSee(self::GALLERY_URL);
    }

    public function test_other_pages_do_not_show_the_button(): void
    {
        Setting::set('santa_gallery_url', self::GALLERY_URL);

        $this->inApp()->get(route('trail-networks.index'))->assertOk()->assertDontSee(self::GALLERY_URL);
        $this->inApp()->get(route('christmas-lights'))->assertDontSee(self::GALLERY_URL);
        $this->inApp()->get(route('terms'))->assertDontSee(self::GALLERY_URL);
    }

    public function test_the_settings_page_has_the_santa_fields(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.settings.edit', ['tab' => 'events']))
            ->assertOk()
            ->assertSee('name="santa_button_enabled"', false)
            ->assertSee('name="santa_gallery_url"', false)
            ->assertSee('name="santa_gallery_label"', false)
            ->assertSee('name="santa_gallery_pending_message"', false)
            ->assertSee('name="santa_gallery_app_only"', false)
            ->assertSee('name="santa_gallery_app_message"', false)
            ->assertSee('name="santa_button_icon"', false)
            ->assertSee('Photo gallery link')
            ->assertSee('Photo gallery button text')
            ->assertDontSee('Santa photos');
    }

    public function test_admin_can_save_the_santa_settings(): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.settings.update'), $this->eventsPayload())
            ->assertRedirect(route('admin.settings.edit', ['tab' => 'events']))
            ->assertSessionHasNoErrors();

        $this->assertSame(self::GALLERY_URL, setting('santa_gallery_url'));
        $this->assertTrue(setting('santa_gallery_app_only'));
        $this->inApp()->get(route('home'))->assertSee('href="'.self::GALLERY_URL.'"', false);
    }

    public function test_admin_can_turn_app_only_off(): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.settings.update'), $this->eventsPayload(['santa_gallery_app_only' => '0']))
            ->assertSessionHasNoErrors();

        $this->assertFalse(setting('santa_gallery_app_only'));
    }

    public function test_clearing_the_url_brings_back_the_processing_message_in_the_app(): void
    {
        Setting::set('santa_gallery_url', self::GALLERY_URL);

        $this->actingAs($this->admin())
            ->put(route('admin.settings.update'), $this->eventsPayload(['santa_gallery_url' => '']))
            ->assertSessionHasNoErrors();

        $this->inApp()->get(route('home'))
            ->assertDontSee(self::GALLERY_URL)
            ->assertSee('Elves at work');
    }

    public function test_admin_can_switch_the_button_off(): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.settings.update'), $this->eventsPayload(['santa_button_enabled' => '0']))
            ->assertSessionHasNoErrors();

        $this->assertFalse(setting('santa_button_enabled'));
        $this->get(route('home'))->assertDontSee('Photos with Santa');
    }

    public function test_an_invalid_url_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.settings.update'), $this->eventsPayload(['santa_gallery_url' => 'not a url']))
            ->assertSessionHasErrors('santa_gallery_url');

        $this->assertNull(setting('santa_gallery_url'));
    }

    public function test_blank_messages_and_button_text_are_rejected(): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.settings.update'), $this->eventsPayload([
                'santa_gallery_label' => '',
                'santa_gallery_pending_message' => '',
                'santa_gallery_app_message' => '',
            ]))
            ->assertSessionHasErrors(['santa_gallery_label', 'santa_gallery_pending_message', 'santa_gallery_app_message']);
    }

    public function test_the_button_can_be_reused_for_another_gallery_with_its_own_icon(): void
    {
        $galleryUrl = 'https://www.camusphotography.ca/Event-folder/Truck-Parade-2026';

        $this->actingAs($this->admin())
            ->put(route('admin.settings.update'), $this->eventsPayload([
                'santa_gallery_url' => $galleryUrl,
                'santa_gallery_label' => 'Truck Parade 2026',
                'santa_button_icon' => '🚚',
                'santa_gallery_app_only' => '0',
            ]))
            ->assertSessionHasNoErrors();

        $this->post(route('logout'));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.$galleryUrl.'" target="_blank"', false)
            ->assertSeeInOrder(['🚚', 'Truck Parade 2026'])
            ->assertDontSee('🎅')
            ->assertDontSee('Get the app to see them!');
    }

    public function test_a_blank_icon_falls_back_to_santa(): void
    {
        Setting::set('santa_button_icon', '');

        $this->get(route('home'))->assertOk()->assertSeeInOrder(['🎅', 'Photos with Santa']);
    }
}
