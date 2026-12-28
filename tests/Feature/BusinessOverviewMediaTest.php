<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessMedia;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BusinessOverviewMediaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeBusiness(array $attributes = []): Business
    {
        return Business::create(array_merge([
            'name' => 'Test Cafe',
            'business_type' => array_key_first(Business::getBusinessTypes()),
            'description' => 'Unique business description.',
            'latitude' => 54.78,
            'longitude' => -127.17,
            'is_active' => true,
        ], $attributes));
    }

    private function addPhoto(Business $business, string $filename, int $sortOrder, bool $primary = false): BusinessMedia
    {
        return BusinessMedia::create([
            'business_id' => $business->id,
            'media_type' => 'photo',
            'file_path' => 'businesses/'.$filename,
            'is_primary' => $primary,
            'sort_order' => $sortOrder,
        ]);
    }

    private function addVideo(Business $business, int $sortOrder, string $url = 'https://youtu.be/abc123XYZ00'): BusinessMedia
    {
        return BusinessMedia::create([
            'business_id' => $business->id,
            'media_type' => 'video_url',
            'url' => $url,
            'video_provider' => 'youtube',
            'sort_order' => $sortOrder,
        ]);
    }

    private function viewBusiness(Business $business): TestResponse
    {
        return $this->get(route('businesses.public.show', $business->fresh()))->assertOk();
    }

    public function test_media_shows_above_the_description_with_the_primary_photo_then_the_video(): void
    {
        $business = $this->makeBusiness();
        $this->addPhoto($business, 'first.jpg', 0);
        $this->addPhoto($business, 'primary.jpg', 1, primary: true);
        $this->addVideo($business, 2);

        $this->viewBusiness($business)->assertSeeInOrder([
            'data-overview-media',
            'View all 3',
            "openLightbox('all', 1)",
            '⭐ Featured',
            "openLightbox('all', 2)",
            'https://img.youtube.com/vi/abc123XYZ00/hqdefault.jpg',
            "openLightbox('all', 0)",
            '<div class="rich-content',
        ]);
    }

    public function test_extra_media_is_counted_on_the_last_thumbnail(): void
    {
        $business = $this->makeBusiness();
        foreach (range(0, 6) as $order) {
            $this->addPhoto($business, "photo-{$order}.jpg", $order);
        }

        $this->viewBusiness($business)->assertSee('View all 7')->assertSeeText('+2');
    }

    public function test_media_can_sit_below_the_description_or_be_hidden(): void
    {
        $business = $this->makeBusiness(['overview_media_position' => 'below_description']);
        $this->addPhoto($business, 'first.jpg', 0);

        $this->viewBusiness($business)->assertSeeInOrder(['<div class="rich-content', 'data-overview-media'], false);

        $business->update(['overview_media_position' => 'hidden']);

        $this->viewBusiness($business)->assertDontSee('data-overview-media');
    }

    public function test_featured_only_layout_leaves_out_the_video_and_thumbnails(): void
    {
        $business = $this->makeBusiness(['overview_media_layout' => 'featured_only']);
        $this->addPhoto($business, 'first.jpg', 0);
        $this->addPhoto($business, 'second.jpg', 1);
        $this->addVideo($business, 2);

        $this->viewBusiness($business)
            ->assertSee('aria-label="View photo', false)
            ->assertDontSee('aria-label="Play video', false);
    }

    public function test_a_business_without_media_has_no_section(): void
    {
        $this->viewBusiness($this->makeBusiness())->assertDontSee('data-overview-media');
    }

    public function test_youtube_share_links_still_get_a_thumbnail(): void
    {
        $video = $this->addVideo($this->makeBusiness(), 0, 'https://youtu.be/abc123XYZ00?si=share');

        $this->assertSame('https://img.youtube.com/vi/abc123XYZ00/mqdefault.jpg', $video->thumbnail_url);
        $this->assertSame('https://www.youtube.com/embed/abc123XYZ00', $video->embed_url);
    }

    public function test_admin_can_choose_position_and_layout(): void
    {
        $business = $this->makeBusiness();

        $this->saveAsAdmin($business, ['overview_media_position' => 'hidden', 'overview_media_layout' => 'featured_video'])
            ->assertSessionHasNoErrors();

        $business->refresh();
        $this->assertSame('hidden', $business->overview_media_position);
        $this->assertSame('featured_video', $business->overview_media_layout);

        $this->get(route('admin.businesses.edit', $business))
            ->assertOk()
            ->assertSee('<option value="hidden" selected>', false);
        $this->get(route('admin.businesses.create'))
            ->assertOk()
            ->assertSee('<option value="top" selected>', false);
    }

    #[DataProvider('invalidOptions')]
    public function test_unknown_options_are_rejected(string $field): void
    {
        $this->saveAsAdmin($this->makeBusiness(), [$field => 'sideways'])->assertSessionHasErrors($field);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function invalidOptions(): array
    {
        return [
            'position' => ['overview_media_position'],
            'layout' => ['overview_media_layout'],
        ];
    }

    /**
     * @param  array<string, string>  $options
     */
    private function saveAsAdmin(Business $business, array $options): TestResponse
    {
        return $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->put(route('admin.businesses.update', $business), [
                'name' => $business->name,
                'business_type' => $business->business_type,
                'latitude' => 54.78,
                'longitude' => -127.17,
                'is_active' => 1,
                ...$options,
            ]);
    }
}
