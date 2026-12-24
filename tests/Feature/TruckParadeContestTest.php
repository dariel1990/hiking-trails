<?php

namespace Tests\Feature;

use App\Http\Middleware\AuthenticateAppUser;
use App\Models\LightsContest;
use App\Models\LightsContestEntry;
use App\Models\LightsContestVote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The truck parade "best float" vote (/truck-parade-vote). It shares the
 * Christmas Lights Contest's tables and pages, and stays hidden from everyone
 * but website admins until it is published.
 */
class TruckParadeContestTest extends TestCase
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

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function addFloat(LightsContest $contest, array $attributes = []): LightsContestEntry
    {
        return LightsContestEntry::factory()->for($contest, 'contest')->paradeFloat()->withPhotos(1)->create($attributes);
    }

    public function test_hidden_contest_is_not_found_for_the_public(): void
    {
        $contest = LightsContest::factory()->truckParade()->unpublished()->create();
        $user = User::factory()->create(['is_admin' => false]);

        foreach ([route('truck-parade-vote'), route('truck-parade-vote.show', $contest)] as $url) {
            $this->get($url)->assertNotFound();
        }
        foreach ([route('truck-parade-vote'), route('truck-parade-vote.show', $contest)] as $url) {
            $this->actingAs($user)->get($url)->assertNotFound();
        }
    }

    public function test_hidden_contest_is_not_found_for_an_admin_signed_in_through_the_app(): void
    {
        LightsContest::factory()->truckParade()->unpublished()->create();
        $admin = $this->admin();
        $token = $admin->createToken('app')->plainTextToken;

        $this->get(route('truck-parade-vote'), [AuthenticateAppUser::HEADER => $token])->assertNotFound();
        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_previews_a_hidden_contest_without_dates(): void
    {
        $contest = LightsContest::factory()->truckParade()->withoutDates()->create(['title' => 'Best Float']);
        $this->addFloat($contest, ['entry_number' => 3]);

        foreach ([route('truck-parade-vote'), route('truck-parade-vote.show', $contest)] as $url) {
            $this->actingAs($this->admin())->get($url)
                ->assertOk()
                ->assertSee('Best Float')
                ->assertSee('Float #3')
                ->assertSee('only admins can see this page')
                ->assertSee('<meta name="robots" content="noindex,nofollow">', false)
                ->assertSee('Voting opens soon.')
                ->assertDontSee('Voting opens in')
                ->assertDontSee('@click="share(', false);
        }
    }

    public function test_hidden_contest_is_not_linked_from_the_site_even_for_admins(): void
    {
        LightsContest::factory()->truckParade()->unpublished()->create();

        $this->get(route('home'))->assertOk()->assertDontSee('truck-parade-vote')->assertDontSee('home-parade-title', false);
        $this->actingAs($this->admin())->get(route('home'))->assertOk()->assertDontSee('truck-parade-vote');
    }

    public function test_nobody_can_vote_in_a_hidden_contest(): void
    {
        $contest = LightsContest::factory()->truckParade()->unpublished()->create();
        $float = $this->addFloat($contest);

        $this->actingAs($this->admin())
            ->postJson(route('truck-parade-vote.vote', $contest), ['entry_id' => $float->id])
            ->assertNotFound();
        $this->assertDatabaseCount('lights_contest_votes', 0);
    }

    public function test_published_contest_shows_floats_without_house_details(): void
    {
        $contest = LightsContest::factory()->truckParade()->create(['photo_credit' => 'The Moose BVLD']);
        $this->addFloat($contest, ['entry_number' => 1, 'display_name' => 'Minion Truck']);
        $this->addFloat($contest, ['entry_number' => 2]);

        $this->get(route('truck-parade-vote'))
            ->assertOk()
            ->assertSee('#1 · Minion Truck')
            ->assertSee('Float #2')
            ->assertSee('2 floats in the running')
            ->assertSee('Photos: The Moose BVLD')
            ->assertSee('<meta property="og:url" content="'.route('truck-parade-vote').'">', false)
            ->assertSee('@click="share()"', false)
            ->assertDontSee('only admins can see this page')
            ->assertDontSee('noindex', false)
            ->assertDontSee('See the houses')
            ->assertDontSee('The houses')
            ->assertDontSee('Directions')
            ->assertDontSee('id="lights-tour"', false);
    }

    public function test_published_contest_is_in_the_menu_and_on_the_home_page(): void
    {
        $contest = LightsContest::factory()->truckParade()->create();
        $this->addFloat($contest);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Truck Parade Vote')
            ->assertSee('id="home-parade-title"', false)
            ->assertSee('See the floats &amp; vote', false)
            ->assertSee('1 float in the running')
            ->assertDontSee('id="home-lights-title"', false)
            ->assertDontSee(route('christmas-lights'));
    }

    public function test_both_contests_run_side_by_side(): void
    {
        $lights = LightsContest::factory()->create(['title' => 'Bright Houses']);
        $parade = LightsContest::factory()->truckParade()->create([
            'title' => 'Best Float',
            'voting_starts_at' => now()->subHour(),
        ]);

        $this->get(route('christmas-lights'))->assertOk()->assertSee('<title>Bright Houses', false);
        $this->get(route('truck-parade-vote'))->assertOk()->assertSee('<title>Best Float', false);
        $this->get(route('home'))
            ->assertSee('id="home-lights-title"', false)
            ->assertSee('id="home-parade-title"', false)
            ->assertSee('id="lights-share-title"', false)
            ->assertSee('id="parade-share-title"', false);

        $this->get(route('christmas-lights.show', $parade))->assertNotFound();
        $this->get(route('truck-parade-vote.show', $lights))->assertNotFound();
    }

    public function test_user_has_one_changeable_vote_in_each_contest(): void
    {
        $lights = LightsContest::factory()->create();
        $house = LightsContestEntry::factory()->for($lights, 'contest')->create();
        $parade = LightsContest::factory()->truckParade()->create();
        $first = $this->addFloat($parade);
        $second = $this->addFloat($parade);
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('christmas-lights.vote', $lights), ['entry_id' => $house->id])->assertOk();
        $this->actingAs($user)->postJson(route('truck-parade-vote.vote', $parade), ['entry_id' => $first->id])->assertOk();
        $this->actingAs($user)->postJson(route('truck-parade-vote.vote', $parade), ['entry_id' => $second->id])
            ->assertOk()
            ->assertJson(['voted_entry_id' => $second->id]);

        $this->assertSame(2, LightsContestVote::count());
        $this->assertDatabaseHas('lights_contest_votes', ['lights_contest_id' => $parade->id, 'lights_contest_entry_id' => $second->id]);
    }

    public function test_votes_must_go_to_the_contests_own_page(): void
    {
        $parade = LightsContest::factory()->truckParade()->create();
        $float = $this->addFloat($parade);

        $this->actingAs(User::factory()->create())
            ->postJson(route('christmas-lights.vote', $parade), ['entry_id' => $float->id])
            ->assertNotFound();
    }

    public function test_voting_is_refused_outside_the_dates_and_for_other_entries(): void
    {
        $user = User::factory()->create();

        foreach (['upcoming' => 'Voting has not opened yet.', 'ended' => 'Voting has closed.'] as $state => $message) {
            $contest = LightsContest::factory()->truckParade()->{$state}()->create();
            $this->actingAs($user)
                ->postJson(route('truck-parade-vote.vote', $contest), ['entry_id' => $this->addFloat($contest)->id])
                ->assertJsonValidationErrors(['entry_id' => $message]);
        }

        $this->actingAs($user)
            ->postJson(route('truck-parade-vote.vote', LightsContest::factory()->truckParade()->create()), ['entry_id' => 999999])
            ->assertJsonValidationErrors(['entry_id' => 'That float is not part of this contest.']);
    }

    public function test_guest_signs_in_and_returns_to_the_parade(): void
    {
        $this->get(route('truck-parade-vote.sign-in'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('truck-parade-vote.sign-in'))
            ->assertRedirect(route('truck-parade-vote'));
    }

    public function test_announced_results_show_the_winning_floats(): void
    {
        $contest = LightsContest::factory()->truckParade()->resultsPublished()->create();
        $float = $this->addFloat($contest, ['display_name' => 'Winning Truck']);
        LightsContestVote::factory()->for($float, 'entry')->create();

        $this->get(route('truck-parade-vote'))
            ->assertOk()
            ->assertSee('And the winners are…')
            ->assertSee('Thank you to everyone who decorated a truck')
            ->assertDontSee('every house');
    }

    public function test_admin_saves_a_draft_without_dates_and_adds_a_float_without_an_address(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.christmas-lights.store'), [
                'type' => 'truck_parade',
                'title' => 'Best Float 2026',
                'photo_credit' => 'The Moose BVLD',
                'voting_starts_at' => '',
                'voting_ends_at' => '',
                'is_published' => '0',
            ])
            ->assertSessionHasNoErrors();

        $contest = LightsContest::sole();
        $this->assertSame(LightsContest::TYPE_TRUCK_PARADE, $contest->type);
        $this->assertSame('The Moose BVLD', $contest->photo_credit);
        $this->assertNull($contest->voting_starts_at);

        $this->actingAs($admin)
            ->post(route('admin.christmas-lights.entries.store', $contest), ['entry_number' => 1, 'is_active' => '1'])
            ->assertSessionHasNoErrors();

        $float = LightsContestEntry::sole();
        $this->assertSame('Float #1', $float->label());
        $this->assertFalse($float->show_address);

        $this->actingAs($admin)->get(route('admin.christmas-lights.index'))->assertOk()->assertSee('Dates not set')->assertSee('Truck Parade');
        $this->actingAs($admin)->get(route('admin.christmas-lights.edit', $contest))
            ->assertOk()
            ->assertSee(route('truck-parade-vote.show', $contest))
            ->assertDontSee('Not on map');
        foreach ([
            route('admin.christmas-lights.entries.create', $contest),
            route('admin.christmas-lights.entries.edit', [$contest, $float]),
        ] as $url) {
            $this->actingAs($admin)->get($url)
                ->assertOk()
                ->assertSee('function lightsPhotos', false)
                ->assertDontSee('name="address"', false)
                ->assertDontSee('mapbox-gl.js', false);
        }
    }

    public function test_a_house_still_needs_an_address(): void
    {
        $contest = LightsContest::factory()->create();

        $this->actingAs($this->admin())
            ->post(route('admin.christmas-lights.entries.store', $contest), ['entry_number' => 1, 'is_active' => '1'])
            ->assertSessionHasErrors(['address' => 'Enter the house address.']);
    }

    public function test_draft_may_have_only_one_of_its_dates(): void
    {
        $contest = LightsContest::factory()->truckParade()->withoutDates()->create();

        $this->actingAs($this->admin())
            ->put(route('admin.christmas-lights.update', $contest), $this->form($contest, ['is_published' => '0', 'voting_ends_at' => '2030-01-10T18:00']))
            ->assertSessionHasNoErrors();

        $this->actingAs($this->admin())->get(route('truck-parade-vote'))->assertOk();
        $this->actingAs($this->admin())->get(route('admin.christmas-lights.index'))->assertOk()->assertSee('Not set');
    }

    public function test_publishing_needs_dates_that_have_not_passed(): void
    {
        $contest = LightsContest::factory()->truckParade()->withoutDates()->create();
        $update = fn (array $data) => $this->actingAs($this->admin())
            ->put(route('admin.christmas-lights.update', $contest), $this->form($contest, $data));

        $update(['is_published' => '1'])->assertSessionHasErrors(['voting_starts_at', 'voting_ends_at']);

        $update([
            'is_published' => '1',
            'voting_starts_at' => now()->subWeek()->format('Y-m-d\TH:i'),
            'voting_ends_at' => now()->subDays(2)->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors(['voting_ends_at']);
        $this->assertFalse($contest->refresh()->is_published);

        $update([
            'is_published' => '1',
            'voting_starts_at' => now()->subDays(2)->format('Y-m-d\TH:i'),
            'voting_ends_at' => now()->addWeek()->format('Y-m-d\TH:i'),
        ])->assertSessionHasNoErrors();

        auth()->logout();
        $this->get(route('truck-parade-vote'))->assertOk()->assertSee('Voting is open');
    }

    public function test_the_type_cannot_be_changed_after_creation(): void
    {
        $contest = LightsContest::factory()->create();

        $this->actingAs($this->admin())
            ->put(route('admin.christmas-lights.update', $contest), $this->form($contest, ['type' => 'truck_parade', 'is_published' => '0']))
            ->assertSessionHasNoErrors();

        $this->assertSame(LightsContest::TYPE_CHRISTMAS_LIGHTS, $contest->refresh()->type);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function form(LightsContest $contest, array $overrides): array
    {
        return ['title' => $contest->title, 'slug' => $contest->slug, 'results_published' => '0', ...$overrides];
    }
}
