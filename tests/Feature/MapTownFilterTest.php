<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Event;
use App\Models\Facility;
use App\Models\Tour;
use App\Models\Town;
use App\Models\Trail;
use App\Models\TrailNetwork;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MapTownFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $towns = [
            'Houston' => Town::factory()->create(['name' => 'Houston', 'slug' => 'houston-bc']),
            'Smithers' => Town::factory()->create(['name' => 'Smithers', 'slug' => 'smithers-bc']),
            'Unplaced' => null,
        ];

        foreach ($towns as $label => $town) {
            $this->createMapItems($label, $town?->id);
        }
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function mapEndpoints(): array
    {
        return [
            'hiking trails and fishing lakes' => ['/api/trails', 'name'],
            'trail networks' => ['/api/trail-networks', 'name'],
            'businesses' => ['/api/businesses', 'name'],
            'facilities, First Nation and recreational sites' => ['/api/facilities', 'name'],
            'tours' => ['/api/tours', 'title'],
            'events' => ['/api/events', 'title'],
        ];
    }

    #[DataProvider('mapEndpoints')]
    public function test_a_town_filter_returns_only_that_towns_items(string $endpoint, string $nameKey): void
    {
        $names = collect($this->getJson($endpoint.'?town=houston-bc')->assertOk()->json())->pluck($nameKey);

        $this->assertNotEmpty($names);
        $this->assertSame([], $names->reject(fn (string $name) => str_starts_with($name, 'Houston'))->values()->all());
    }

    #[DataProvider('mapEndpoints')]
    public function test_without_a_town_every_item_is_returned(string $endpoint, string $nameKey): void
    {
        $names = collect($this->getJson($endpoint)->assertOk()->json())->pluck($nameKey);

        foreach (['Houston', 'Smithers', 'Unplaced'] as $label) {
            $this->assertTrue($names->contains(fn (string $name) => str_starts_with($name, $label)), "{$label} is missing from {$endpoint}");
        }
    }

    #[DataProvider('mapEndpoints')]
    public function test_an_unknown_town_returns_nothing(string $endpoint): void
    {
        $this->getJson($endpoint.'?town=atlantis')->assertOk()->assertJsonCount(0);
    }

    public function test_a_network_spanning_two_towns_lists_only_the_filtered_towns_trails(): void
    {
        $network = TrailNetwork::query()->firstWhere('slug', 'houston-network');
        $this->createTrail('Smithers Shared Trail', Town::query()->firstWhere('slug', 'smithers-bc')->id, ['trail_network_id' => $network->id]);

        $this->getJson('/api/trail-networks?town=houston-bc')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.trail_count', 1)
            ->assertJsonPath('0.trails.0.name', 'Houston Network Trail');
    }

    public function test_the_map_passes_the_town_to_every_listing_it_loads(): void
    {
        $html = $this->get('/map?town=houston-bc')->assertOk()->getContent();

        foreach (['facilities', 'businesses', 'tours', 'events', 'trail-networks'] as $listing) {
            $this->assertStringContainsString("fetch(townScopedUrl('/api/{$listing}'))", $html);
            $this->assertStringNotContainsString("fetch('/api/{$listing}')", $html);
        }
    }

    public function test_a_trail_without_a_written_location_shows_its_town(): void
    {
        $houstonId = Town::query()->firstWhere('slug', 'houston-bc')->id;
        $written = $this->createTrail('Houston Written Lake', $houstonId, ['location' => 'Buck Flats Road']);
        $blank = $this->createTrail('Houston Blank Lake', $houstonId, ['location' => '']);

        $locations = collect($this->getJson('/api/trails')->assertOk()->json())->pluck('location', 'name');

        $this->assertSame('Houston, BC', $locations['Houston Lake']);
        $this->assertSame('Houston, BC', $locations['Houston Blank Lake']);
        $this->assertSame('Buck Flats Road', $locations['Houston Written Lake']);
        $this->assertNull($locations['Unplaced Lake']);
        $this->getJson("/api/trails/{$blank->id}")->assertOk()->assertJsonPath('location', 'Houston, BC');
        $this->getJson("/api/trails/{$written->id}")->assertOk()->assertJsonPath('location', 'Buck Flats Road');
        $this->get('/map')->assertOk()->assertDontSee('Location not specified');
    }

    #[DataProvider('mapEndpoints')]
    public function test_every_item_says_which_town_it_belongs_to(string $endpoint, string $nameKey): void
    {
        $houstonId = Town::query()->firstWhere('slug', 'houston-bc')->id;
        $items = collect($this->getJson($endpoint)->assertOk()->json());
        $townOf = fn (array $item) => array_key_exists('town_ids', $item) ? $item['town_ids'] : $item['town_id'];
        $isNetwork = $endpoint === '/api/trail-networks';

        $houston = $items->filter(fn (array $item) => str_starts_with($item[$nameKey], 'Houston'));
        $unplaced = $items->filter(fn (array $item) => str_starts_with($item[$nameKey], 'Unplaced'));

        $this->assertNotEmpty($houston);
        $this->assertNotEmpty($unplaced);
        $houston->each(fn (array $item) => $this->assertSame($isNetwork ? [$houstonId] : $houstonId, $townOf($item)));
        $unplaced->each(fn (array $item) => $this->assertSame($isNetwork ? [] : null, $townOf($item)));
    }

    public function test_a_network_lists_each_of_its_trails_towns_once(): void
    {
        $houstonId = Town::query()->firstWhere('slug', 'houston-bc')->id;
        $smithersId = Town::query()->firstWhere('slug', 'smithers-bc')->id;
        $network = TrailNetwork::query()->firstWhere('slug', 'houston-network');
        $this->createTrail('Second Houston Trail', $houstonId, ['trail_network_id' => $network->id]);
        $this->createTrail('Shared Trail', $smithersId, ['trail_network_id' => $network->id]);

        $payload = collect($this->getJson('/api/trail-networks')->assertOk()->json())->firstWhere('slug', 'houston-network');

        $this->assertEqualsCanonicalizing([$houstonId, $smithersId], $payload['town_ids']);
        $this->assertSame(3, $payload['trail_count']);
    }

    public function test_only_a_free_towns_facilities_are_marked_free(): void
    {
        Town::query()->firstWhere('slug', 'houston-bc')->update(['landing_path' => 'houston']);
        Town::query()->firstWhere('slug', 'smithers-bc')->update(['landing_path' => 'smithers']);

        $free = collect($this->getJson('/api/facilities')->assertOk()->json())
            ->groupBy(fn (array $facility) => str($facility['name'])->before(' ')->toString())
            ->map(fn ($facilities) => $facilities->pluck('free_from_town_page')->unique()->values()->all());

        $this->assertSame(['Houston' => [true], 'Smithers' => [false], 'Unplaced' => [false]], $free->sortKeys()->all());

        Town::query()->firstWhere('slug', 'houston-bc')->update(['is_active' => false]);
        $this->assertNotContains(true, array_column($this->getJson('/api/facilities')->json(), 'free_from_town_page'));
    }

    private function createMapItems(string $label, ?int $townId): void
    {
        $network = TrailNetwork::create([
            'network_name' => "{$label} Network",
            'slug' => strtolower($label).'-network',
            'type' => 'hiking',
            'latitude' => 54.4,
            'longitude' => -126.6,
            'is_active' => true,
        ]);

        $this->createTrail("{$label} Trail", $townId);
        $this->createTrail("{$label} Lake", $townId, ['location_type' => 'fishing_lake', 'geometry_type' => 'point']);
        $this->createTrail("{$label} Network Trail", $townId, ['trail_network_id' => $network->id]);

        Business::create([
            'town_id' => $townId,
            'name' => "{$label} Cafe",
            'business_type' => 'cafe',
            'latitude' => 54.4,
            'longitude' => -126.6,
            'is_active' => true,
        ]);

        foreach (['first_nation', 'recreational_site'] as $facilityType) {
            Facility::create([
                'town_id' => $townId,
                'name' => "{$label} {$facilityType}",
                'facility_type' => $facilityType,
                'latitude' => 54.4,
                'longitude' => -126.6,
                'is_active' => true,
            ]);
        }

        Tour::create([
            'town_id' => $townId,
            'title' => "{$label} Tour",
            'slug' => strtolower($label).'-tour',
            'tour_type' => 'self_guided',
            'is_active' => true,
        ]);

        Event::factory()->withRoute()->create(['town_id' => $townId, 'title' => "{$label} Parade"]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createTrail(string $name, ?int $townId, array $attributes = []): Trail
    {
        return Trail::create(array_merge([
            'town_id' => $townId,
            'name' => $name,
            'description' => 'A trail used in tests.',
            'location_type' => 'trail',
            'geometry_type' => 'linestring',
            'status' => 'active',
            'difficulty_level' => 3,
            'distance_km' => 5,
            'elevation_gain_m' => 100,
            'estimated_time_hours' => 2,
            'trail_type' => 'loop',
            'start_coordinates' => [54.4, -126.6],
        ], $attributes));
    }
}
