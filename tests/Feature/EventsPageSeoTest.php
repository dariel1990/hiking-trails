<?php

namespace Tests\Feature;

use App\Models\Event;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * What search engines can read on /events without running any JavaScript.
 */
class EventsPageSeoTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function structuredData(string $html): array
    {
        $this->assertSame(1, preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches));

        return json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_event_descriptions_and_page_links_are_in_the_html(): void
    {
        $event = Event::factory()->create(['title' => 'Winter Carnival', 'description' => '<b>Sleigh rides</b> and hot chocolate.']);

        $this->get(route('events.index'))
            ->assertOk()
            ->assertSee('<meta name="description" content="Upcoming events in Smithers', false)
            ->assertSee('Sleigh rides and hot chocolate.')
            ->assertSee('href="'.route('local-events.show', $event->slug).'"', false)
            ->assertSeeInOrder(['Events Calendar', 'data-events-about', 'Sleigh rides and hot chocolate.'])
            ->assertSee('Coming up at Bovill Square.');
    }

    public function test_placeholder_venues_are_left_out_of_the_intro(): void
    {
        Event::factory()->create(['venue' => 'TBA', 'location' => 'TBA']);
        Event::factory()->create(['venue' => 'Roi Theatre - Smithers, BC']);

        $this->get(route('events.index'))->assertOk()->assertSee('Coming up at Roi Theatre.');
    }

    public function test_structured_data_describes_each_event_in_local_time(): void
    {
        $event = Event::factory()->create([
            'title' => 'Late </script> Dance',
            'event_date' => '2030-12-05',
            'end_date' => '2030-12-05',
            'event_time' => '20:00',
            'end_time' => '01:00',
        ]);

        $items = $this->structuredData($this->get(route('events.index'))->getContent())['mainEntity']['itemListElement'];

        $this->assertCount(1, $items);
        $this->assertSame('Late </script> Dance', $items[0]['item']['name']);
        $this->assertSame(route('local-events.show', $event->slug), $items[0]['item']['url']);
        $local = fn (string $time): string => Carbon::parse($time, config('app.local_timezone'))->toIso8601String();
        $this->assertSame($local('2030-12-05 20:00'), $items[0]['item']['startDate']);
        $this->assertSame($local('2030-12-06 01:00'), $items[0]['item']['endDate']);
        $this->assertSame('Bovill Square', $items[0]['item']['location']['name']);
    }

    public function test_events_without_times_or_a_location_are_handled(): void
    {
        Event::factory()->create(['title' => 'All Day Market', 'event_time' => null]);
        Event::factory()->create(['title' => 'Somewhere', 'venue' => null, 'location' => null]);

        $items = $this->structuredData($this->get(route('events.index'))->assertOk()->getContent())['mainEntity']['itemListElement'];

        $this->assertSame(['All Day Market'], array_column(array_column($items, 'item'), 'name'));
        $this->assertSame(now()->addDays(14)->toDateString(), $items[0]['item']['startDate']);
    }

    public function test_views_and_filters_point_to_the_main_page(): void
    {
        $this->get(route('events.index', ['view' => 'calendar', 'month' => 3, 'year' => 2030]))
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.route('events.index').'">', false);
    }

    public function test_later_list_pages_keep_their_own_address(): void
    {
        Event::factory()->count(setting('events_per_page') + 1)->create();

        $this->get(route('events.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.route('events.index', ['page' => 2]).'">', false);
    }
}
