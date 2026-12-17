<?php

namespace Tests\Feature;

use App\Models\LightsContest;
use App\Models\LightsContestEntry;
use App\Models\LightsContestVote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The public Christmas Lights Contest page: one vote per signed-in, verified
 * user, which they can change until voting closes. Counts stay hidden until
 * voting has closed and an admin publishes the results.
 */
class ChristmasLightsContestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_page_shows_the_current_published_contest_and_its_entries(): void
    {
        $contest = LightsContest::factory()->create(['title' => 'Smithers Lights 2026']);
        LightsContestEntry::factory()->for($contest, 'contest')->withPhotos()->create([
            'entry_number' => 7,
            'display_name' => 'The Hendersons',
            'address' => '4342 Alfred Ave, Smithers, BC',
        ]);

        $this->get(route('christmas-lights'))
            ->assertOk()
            ->assertSee('Smithers Lights 2026')
            ->assertSee('#7 · The Hendersons')
            ->assertSee('4342 Alfred Ave, Smithers, BC')
            ->assertSee('Lights tour')
            ->assertSee('canvas class="lights-snowfall', false)
            ->assertSee('data-snow-ledge', false)
            ->assertSee('class="lights-string', false)
            ->assertDontSee('three.module.js', false);
    }

    public function test_page_can_be_shared_with_a_link_preview(): void
    {
        $contest = LightsContest::factory()->create(['title' => 'Smithers Lights 2026']);
        $entry = LightsContestEntry::factory()->for($contest, 'contest')->withPhotos()->create();

        $this->get(route('christmas-lights'))
            ->assertOk()
            ->assertSee('<meta property="og:url" content="'.route('christmas-lights').'">', false)
            ->assertSee('<meta property="og:title" content="Smithers Lights 2026">', false)
            ->assertSee('<meta property="og:image"', false)
            ->assertSee('@click="share()"', false)
            ->assertSee('@click="share('.$entry->id.')"', false)
            ->assertSee('id="lights-share-title"', false);
    }

    public function test_an_older_contest_is_shared_by_its_own_link(): void
    {
        LightsContest::factory()->create();
        $older = LightsContest::factory()->create(['slug' => 'lights-2025']);

        $this->get(route('christmas-lights.show', $older))
            ->assertOk()
            ->assertSee('<meta property="og:url" content="'.route('christmas-lights.show', $older).'">', false);
    }

    public function test_page_is_not_found_without_a_published_contest(): void
    {
        LightsContest::factory()->unpublished()->create();

        $this->get(route('christmas-lights'))->assertNotFound();
    }

    public function test_unpublished_contest_cannot_be_opened_by_slug(): void
    {
        $contest = LightsContest::factory()->unpublished()->create();

        $this->get(route('christmas-lights.show', $contest))->assertNotFound();
    }

    public function test_hidden_entries_and_hidden_addresses_are_not_shown(): void
    {
        $contest = LightsContest::factory()->create();
        LightsContestEntry::factory()->for($contest, 'contest')->inactive()->create(['display_name' => 'Hidden House']);
        LightsContestEntry::factory()->for($contest, 'contest')->create([
            'display_name' => 'Private House',
            'address' => '99 Secret Rd, Smithers',
            'show_address' => false,
        ]);

        $this->get(route('christmas-lights'))
            ->assertOk()
            ->assertDontSee('Hidden House')
            ->assertSee('Private House')
            ->assertDontSee('99 Secret Rd');
    }

    public function test_nav_link_appears_only_while_a_contest_is_published(): void
    {
        $this->get(route('home'))->assertDontSee(route('christmas-lights'));

        LightsContest::factory()->create();

        $this->get(route('home'))->assertSee(route('christmas-lights'));
    }

    public function test_hero_spacing_survives_the_app_webview_removing_pt_20(): void
    {
        LightsContest::factory()->create();

        $html = $this->get(route('christmas-lights'))->assertOk()->getContent();
        $hero = substr($html, strpos($html, 'class="lights-hero'));
        $hero = substr($hero, 0, strpos($hero, '</section>'));

        $this->assertStringContainsString('pt-[5rem]', $hero);
        $this->assertDoesNotMatchRegularExpression('/class="[^"]*(?<![\w:-])(pt|mt)-20(?![\w-])/', $hero);
    }

    public function test_home_page_promotes_an_open_contest_after_the_hero(): void
    {
        $contest = LightsContest::factory()->create(['title' => 'Smithers Lights Showdown']);
        LightsContestEntry::factory()->for($contest, 'contest')->withPhotos(1)->count(2)->create();
        LightsContestEntry::factory()->for($contest, 'contest')->inactive()->create();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('id="home-lights-title"', false)
            ->assertSee('Smithers Lights Showdown')
            ->assertSee('Voting is open')
            ->assertSee('See the houses &amp; vote', false)
            ->assertSee('2 houses in the running')
            ->assertSeeInOrder(['home-lights-title', 'Values Before Business'], false);
    }

    public function test_home_promo_can_share_the_contest(): void
    {
        LightsContest::factory()->create(['title' => 'Smithers Lights Showdown']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('x-data="lightsShareSheet()"', false)
            ->assertSee('@click="openShare(', false)
            ->assertSee('id="lights-share-title"', false)
            ->assertSee('function lightsShareSheet()', false);
    }

    public function test_home_page_has_no_promo_without_a_published_contest(): void
    {
        LightsContest::factory()->unpublished()->create();

        $this->get(route('home'))->assertOk()->assertDontSee('home-lights-title', false);
    }

    public function test_home_promo_announces_winners_once_results_are_published(): void
    {
        LightsContest::factory()->ended()->resultsPublished()->create();

        $this->get(route('home'))->assertSee('And the winners are…')->assertSee('See the winners');
    }

    public function test_home_promo_is_hidden_a_month_after_voting_closes(): void
    {
        LightsContest::factory()->create([
            'voting_starts_at' => now()->subDays(60),
            'voting_ends_at' => now()->subDays(31),
        ]);

        $this->get(route('home'))->assertOk()->assertDontSee('home-lights-title', false);
    }

    public function test_guest_is_asked_to_sign_in_and_cannot_vote(): void
    {
        $contest = LightsContest::factory()->create();
        $entry = LightsContestEntry::factory()->for($contest, 'contest')->create();

        $this->get(route('christmas-lights'))->assertSee('Sign in to vote');

        $this->postJson(route('christmas-lights.vote', $contest), ['entry_id' => $entry->id])->assertUnauthorized();
        $this->assertDatabaseCount('lights_contest_votes', 0);
    }

    public function test_sign_in_link_returns_the_user_to_the_contest_after_login(): void
    {
        $this->get(route('christmas-lights.sign-in'))->assertRedirect(route('login'));
        $this->assertSame(route('christmas-lights.sign-in'), session('url.intended'));

        $this->actingAs(User::factory()->create())
            ->get(route('christmas-lights.sign-in'))
            ->assertRedirect(route('christmas-lights'));
    }

    public function test_unverified_user_cannot_vote(): void
    {
        $contest = LightsContest::factory()->create();
        $entry = LightsContestEntry::factory()->for($contest, 'contest')->create();

        $this->actingAs(User::factory()->unverified()->create())
            ->postJson(route('christmas-lights.vote', $contest), ['entry_id' => $entry->id])
            ->assertForbidden();

        $this->assertDatabaseCount('lights_contest_votes', 0);
    }

    public function test_verified_user_can_vote_and_change_their_vote(): void
    {
        $contest = LightsContest::factory()->create();
        [$first, $second] = LightsContestEntry::factory()->for($contest, 'contest')->count(2)->create();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('christmas-lights.vote', $contest), ['entry_id' => $first->id])
            ->assertOk()
            ->assertExactJson(['voted_entry_id' => $first->id]);

        $this->actingAs($user)
            ->postJson(route('christmas-lights.vote', $contest), ['entry_id' => $second->id])
            ->assertOk()
            ->assertExactJson(['voted_entry_id' => $second->id]);

        $this->assertDatabaseCount('lights_contest_votes', 1);
        $this->assertDatabaseHas('lights_contest_votes', [
            'lights_contest_id' => $contest->id,
            'lights_contest_entry_id' => $second->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_page_marks_the_users_current_vote(): void
    {
        $contest = LightsContest::factory()->create();
        $entry = LightsContestEntry::factory()->for($contest, 'contest')->create();
        $user = User::factory()->create();
        LightsContestVote::factory()->create(['lights_contest_entry_id' => $entry->id, 'user_id' => $user->id]);

        $this->actingAs($user)
            ->get(route('christmas-lights'))
            ->assertOk()
            ->assertViewHas('userVoteEntryId', $entry->id);
    }

    public function test_votes_are_per_contest(): void
    {
        $user = User::factory()->create();
        $entryA = LightsContestEntry::factory()->create();
        $entryB = LightsContestEntry::factory()->create();

        $this->actingAs($user)->postJson(route('christmas-lights.vote', $entryA->contest), ['entry_id' => $entryA->id])->assertOk();
        $this->actingAs($user)->postJson(route('christmas-lights.vote', $entryB->contest), ['entry_id' => $entryB->id])->assertOk();

        $this->assertDatabaseCount('lights_contest_votes', 2);
    }

    public function test_cannot_vote_before_voting_opens(): void
    {
        $contest = LightsContest::factory()->upcoming()->create();
        $entry = LightsContestEntry::factory()->for($contest, 'contest')->create();

        $this->actingAs(User::factory()->create())
            ->postJson(route('christmas-lights.vote', $contest), ['entry_id' => $entry->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['entry_id' => 'Voting has not opened yet.']);
    }

    public function test_cannot_vote_after_voting_closes(): void
    {
        $contest = LightsContest::factory()->ended()->create();
        $entry = LightsContestEntry::factory()->for($contest, 'contest')->create();

        $this->actingAs(User::factory()->create())
            ->postJson(route('christmas-lights.vote', $contest), ['entry_id' => $entry->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['entry_id' => 'Voting has closed.']);
    }

    public function test_cannot_vote_for_an_entry_from_another_contest(): void
    {
        $contest = LightsContest::factory()->create();
        $otherEntry = LightsContestEntry::factory()->create();

        $this->actingAs(User::factory()->create())
            ->postJson(route('christmas-lights.vote', $contest), ['entry_id' => $otherEntry->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('entry_id');

        $this->assertDatabaseCount('lights_contest_votes', 0);
    }

    public function test_cannot_vote_for_a_hidden_entry(): void
    {
        $contest = LightsContest::factory()->create();
        $entry = LightsContestEntry::factory()->for($contest, 'contest')->inactive()->create();

        $this->actingAs(User::factory()->create())
            ->postJson(route('christmas-lights.vote', $contest), ['entry_id' => $entry->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('entry_id');
    }

    public function test_cannot_vote_in_an_unpublished_contest(): void
    {
        $contest = LightsContest::factory()->unpublished()->create();
        $entry = LightsContestEntry::factory()->for($contest, 'contest')->create();

        $this->actingAs(User::factory()->create())
            ->postJson(route('christmas-lights.vote', $contest), ['entry_id' => $entry->id])
            ->assertNotFound();
    }

    public function test_vote_counts_are_hidden_while_voting_is_open(): void
    {
        $contest = LightsContest::factory()->create(['results_published' => true]);
        $entry = LightsContestEntry::factory()->for($contest, 'contest')->create();
        LightsContestVote::factory()->count(3)->create(['lights_contest_entry_id' => $entry->id]);

        $this->get(route('christmas-lights'))
            ->assertOk()
            ->assertViewHas('showResults', false)
            ->assertDontSee('3 votes')
            ->assertDontSee('And the winners are');
    }

    public function test_closed_contest_without_published_results_says_winners_coming_soon(): void
    {
        $contest = LightsContest::factory()->ended()->create();
        $entry = LightsContestEntry::factory()->for($contest, 'contest')->create();
        LightsContestVote::factory()->count(2)->create(['lights_contest_entry_id' => $entry->id]);

        $this->get(route('christmas-lights'))
            ->assertOk()
            ->assertSee('Winners announced soon')
            ->assertDontSee('2 votes');
    }

    public function test_published_results_show_the_podium_ranked_by_votes(): void
    {
        $contest = LightsContest::factory()->resultsPublished()->create();
        $winner = LightsContestEntry::factory()->for($contest, 'contest')->create(['display_name' => 'Winner House']);
        $runnerUp = LightsContestEntry::factory()->for($contest, 'contest')->create(['display_name' => 'Runner Up House']);
        LightsContestVote::factory()->count(3)->create(['lights_contest_entry_id' => $winner->id]);
        LightsContestVote::factory()->count(1)->create(['lights_contest_entry_id' => $runnerUp->id]);

        $this->get(route('christmas-lights'))
            ->assertOk()
            ->assertSee('And the winners are')
            ->assertSee('3 votes')
            ->assertSeeInOrder(['1st place', 'Winner House', '2nd place', 'Runner Up House']);
    }
}
