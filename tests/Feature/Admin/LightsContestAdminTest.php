<?php

namespace Tests\Feature\Admin;

use App\Models\LightsContest;
use App\Models\LightsContestEntry;
use App\Models\LightsContestPhoto;
use App\Models\LightsContestVote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Admin for the Christmas Lights Contest: contests, the houses entered by
 * email (with photos and a map pin), and the live tally.
 */
class LightsContestAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    public function test_non_admins_are_kept_out(): void
    {
        $contest = LightsContest::factory()->create();

        $this->actingAs(User::factory()->create(['is_admin' => false]))
            ->get(route('admin.christmas-lights.index'))
            ->assertRedirect(route('admin.login'));

        $this->actingAs(User::factory()->create(['is_admin' => false]))
            ->get(route('admin.christmas-lights.results', $contest))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_pages_render(): void
    {
        $contest = LightsContest::factory()->create();
        $entry = LightsContestEntry::factory()->for($contest, 'contest')->withPhotos()->create();
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.christmas-lights.index'))->assertOk()->assertSee($contest->title);
        $this->actingAs($admin)->get(route('admin.christmas-lights.create'))->assertOk();
        $this->actingAs($admin)->get(route('admin.christmas-lights.edit', $contest))->assertOk()->assertSee($entry->label());
        $this->actingAs($admin)->get(route('admin.christmas-lights.entries.create', $contest))->assertOk();
        $this->actingAs($admin)->get(route('admin.christmas-lights.entries.edit', [$contest, $entry]))->assertOk();
        $this->actingAs($admin)->get(route('admin.christmas-lights.results', $contest))->assertOk();
    }

    public function test_admin_creates_a_contest_with_local_times_stored_as_utc(): void
    {
        config(['app.local_timezone' => 'America/Vancouver']);

        $this->actingAs($this->admin())
            ->post(route('admin.christmas-lights.store'), [
                'title' => 'Christmas Lights Contest 2026',
                'description' => 'Vote for your favourite!',
                'voting_starts_at' => '2026-12-05T18:00',
                'voting_ends_at' => '2026-12-20T23:59',
                'is_published' => '1',
                'results_published' => '0',
            ])
            ->assertRedirect();

        $contest = LightsContest::sole();
        $this->assertSame('christmas-lights-contest-2026', $contest->slug);
        $this->assertTrue($contest->is_published);
        $this->assertTrue($contest->voting_starts_at->equalTo(Carbon::parse('2026-12-05 18:00', 'America/Vancouver')));
        $this->assertSame(
            Carbon::parse('2026-12-05 18:00', 'America/Vancouver')->utc()->format('Y-m-d H:i:s'),
            $contest->getRawOriginal('voting_starts_at'),
        );
        $this->assertSame('2026-12-05 18:00', $contest->localStartsAt()->format('Y-m-d H:i'));
    }

    public function test_contest_must_close_after_it_opens(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.christmas-lights.store'), [
                'title' => 'Bad dates',
                'voting_starts_at' => '2026-12-20T18:00',
                'voting_ends_at' => '2026-12-05T18:00',
            ])
            ->assertSessionHasErrors(['voting_ends_at' => 'Voting must close after it opens.']);

        $this->assertDatabaseCount('lights_contests', 0);
    }

    public function test_admin_updates_a_contest(): void
    {
        $contest = LightsContest::factory()->ended()->create();

        $this->actingAs($this->admin())
            ->put(route('admin.christmas-lights.update', $contest), [
                'title' => 'Renamed Contest',
                'slug' => $contest->slug,
                'voting_starts_at' => $contest->localStartsAt()->format('Y-m-d\TH:i'),
                'voting_ends_at' => $contest->localEndsAt()->format('Y-m-d\TH:i'),
                'is_published' => '1',
                'results_published' => '1',
            ])
            ->assertRedirect(route('admin.christmas-lights.edit', $contest));

        $contest->refresh();
        $this->assertSame('Renamed Contest', $contest->title);
        $this->assertTrue($contest->results_published);
        $this->assertTrue($contest->canShowResults());
    }

    public function test_photo_upload_stores_a_full_image_and_a_thumbnail_in_temporary_storage(): void
    {
        Storage::fake('public');

        $response = $this->actingAs($this->admin())
            ->post(route('admin.christmas-lights.photos.upload'), [
                'photo' => UploadedFile::fake()->image('lights.jpg', 1200, 900),
            ])
            ->assertOk()
            ->assertJsonStructure(['path', 'thumbnail_path', 'thumbnail_url']);

        $this->assertStringStartsWith('christmas-lights/tmp/', $response->json('path'));
        Storage::disk('public')->assertExists($response->json('path'));
        Storage::disk('public')->assertExists($response->json('thumbnail_path'));
    }

    public function test_photo_upload_rejects_non_images(): void
    {
        $this->actingAs($this->admin())
            ->postJson(route('admin.christmas-lights.photos.upload'), [
                'photo' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('photo');
    }

    public function test_admin_adds_an_entry_and_its_uploaded_photos_move_into_the_entry_folder(): void
    {
        Storage::fake('public');
        $contest = LightsContest::factory()->create();
        Storage::disk('public')->put('christmas-lights/tmp/a.webp', 'full');
        Storage::disk('public')->put('christmas-lights/tmp/thumbs/a.webp', 'thumb');

        $this->actingAs($this->admin())
            ->post(route('admin.christmas-lights.entries.store', $contest), [
                'entry_number' => 1,
                'display_name' => 'The Hendersons',
                'address' => '4342 Alfred Ave, Smithers, BC',
                'latitude' => '54.7801234',
                'longitude' => '-127.1701234',
                'show_address' => '1',
                'is_active' => '1',
                'photos_sync' => '1',
                'photos' => [['path' => 'christmas-lights/tmp/a.webp', 'thumbnail_path' => 'christmas-lights/tmp/thumbs/a.webp']],
            ])
            ->assertRedirect(route('admin.christmas-lights.edit', $contest));

        $entry = LightsContestEntry::sole();
        $photo = $entry->photos()->sole();
        $this->assertSame("christmas-lights/{$contest->id}/{$entry->id}/a.webp", $photo->path);
        Storage::disk('public')->assertExists($photo->path);
        Storage::disk('public')->assertExists($photo->thumbnail_path);
        Storage::disk('public')->assertMissing('christmas-lights/tmp/a.webp');
    }

    public function test_entry_photos_cannot_point_outside_the_temporary_folder(): void
    {
        $contest = LightsContest::factory()->create();

        $this->actingAs($this->admin())
            ->post(route('admin.christmas-lights.entries.store', $contest), [
                'entry_number' => 1,
                'address' => '1 Main St',
                'photos_sync' => '1',
                'photos' => [['path' => 'christmas-lights/tmp/../../.env']],
            ])
            ->assertSessionHasErrors('photos.0.path');
    }

    public function test_entry_numbers_are_unique_within_a_contest(): void
    {
        $contest = LightsContest::factory()->create();
        LightsContestEntry::factory()->for($contest, 'contest')->create(['entry_number' => 3]);
        LightsContestEntry::factory()->create(['entry_number' => 4]);

        $this->actingAs($this->admin())
            ->post(route('admin.christmas-lights.entries.store', $contest), ['entry_number' => 3, 'address' => '1 Main St'])
            ->assertSessionHasErrors(['entry_number' => 'Another entry in this contest already has that number.']);

        $this->actingAs($this->admin())
            ->post(route('admin.christmas-lights.entries.store', $contest), ['entry_number' => 4, 'address' => '1 Main St'])
            ->assertSessionDoesntHaveErrors();
    }

    public function test_updating_an_entry_removes_photos_left_out_and_keeps_the_new_order(): void
    {
        Storage::fake('public');
        $contest = LightsContest::factory()->create();
        $entry = LightsContestEntry::factory()->for($contest, 'contest')->create(['entry_number' => 2]);
        [$keepA, $drop, $keepB] = LightsContestPhoto::factory()->count(3)->for($entry, 'entry')->create();
        Storage::disk('public')->put($drop->path, 'x');

        $this->actingAs($this->admin())
            ->put(route('admin.christmas-lights.entries.update', [$contest, $entry]), [
                'entry_number' => 2,
                'address' => $entry->address,
                'is_active' => '1',
                'photos_sync' => '1',
                'photos' => [['id' => $keepB->id], ['id' => $keepA->id]],
            ])
            ->assertRedirect();

        $this->assertModelMissing($drop);
        Storage::disk('public')->assertMissing($drop->path);
        $this->assertSame([$keepB->id, $keepA->id], $entry->photos()->pluck('id')->all());
    }

    public function test_entry_from_another_contest_cannot_be_edited_through_this_contest(): void
    {
        $contest = LightsContest::factory()->create();
        $otherEntry = LightsContestEntry::factory()->create();

        $this->actingAs($this->admin())
            ->get(route('admin.christmas-lights.entries.edit', [$contest, $otherEntry]))
            ->assertNotFound();
    }

    public function test_admin_reorders_entries(): void
    {
        $contest = LightsContest::factory()->create();
        [$a, $b] = LightsContestEntry::factory()->for($contest, 'contest')->count(2)->create();

        $this->actingAs($this->admin())
            ->postJson(route('admin.christmas-lights.entries.reorder', $contest), ['ids' => [$b->id, $a->id]])
            ->assertOk();

        $this->assertSame([$b->id, $a->id], $contest->entries()->pluck('id')->all());
    }

    public function test_deleting_an_entry_removes_its_votes_and_photo_files(): void
    {
        Storage::fake('public');
        $contest = LightsContest::factory()->create();
        $entry = LightsContestEntry::factory()->for($contest, 'contest')->withPhotos(1)->create();
        $photo = $entry->photos->first();
        Storage::disk('public')->put($photo->path, 'x');
        LightsContestVote::factory()->create(['lights_contest_entry_id' => $entry->id]);

        $this->actingAs($this->admin())
            ->delete(route('admin.christmas-lights.entries.destroy', [$contest, $entry]))
            ->assertRedirect(route('admin.christmas-lights.edit', $contest));

        $this->assertModelMissing($entry);
        $this->assertDatabaseCount('lights_contest_votes', 0);
        Storage::disk('public')->assertMissing($photo->path);
    }

    public function test_results_rank_entries_by_votes_and_export_as_csv(): void
    {
        $contest = LightsContest::factory()->create();
        $low = LightsContestEntry::factory()->for($contest, 'contest')->create(['entry_number' => 1, 'display_name' => 'Low']);
        $high = LightsContestEntry::factory()->for($contest, 'contest')->create(['entry_number' => 2, 'display_name' => 'High']);
        LightsContestVote::factory()->count(1)->create(['lights_contest_entry_id' => $low->id]);
        LightsContestVote::factory()->count(4)->create(['lights_contest_entry_id' => $high->id]);

        $this->actingAs($this->admin())
            ->get(route('admin.christmas-lights.results', $contest))
            ->assertOk()
            ->assertSeeInOrder(['#2 · High', '#1 · Low'])
            ->assertSee('5 votes so far');

        $csv = $this->actingAs($this->admin())
            ->get(route('admin.christmas-lights.results.export', $contest))
            ->assertOk()
            ->streamedContent();

        $lines = array_values(array_filter(explode("\n", $csv)));
        $this->assertSame('Rank,"Entry #",Name,Address,Votes,"Shown on site"', $lines[0]);
        $this->assertStringStartsWith('1,2,High,', $lines[1]);
        $this->assertStringEndsWith(',4,Yes', $lines[1]);
    }

    public function test_deleting_a_contest_removes_everything(): void
    {
        $contest = LightsContest::factory()->create();
        $entry = LightsContestEntry::factory()->for($contest, 'contest')->withPhotos()->create();
        LightsContestVote::factory()->create(['lights_contest_entry_id' => $entry->id]);

        $this->actingAs($this->admin())
            ->delete(route('admin.christmas-lights.destroy', $contest))
            ->assertRedirect(route('admin.christmas-lights.index'));

        $this->assertDatabaseCount('lights_contests', 0);
        $this->assertDatabaseCount('lights_contest_entries', 0);
        $this->assertDatabaseCount('lights_contest_photos', 0);
        $this->assertDatabaseCount('lights_contest_votes', 0);
    }
}
