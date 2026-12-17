<?php

namespace Database\Seeders;

use App\Models\Town;
use App\Models\TownSection;
use App\Models\TrailMedia;
use Illuminate\Database\Seeder;

/**
 * Demo branding and sections for the "Xplore Houston" and "Xplore Burns Lake"
 * pages. Only touches these two towns and their sections, and is safe to
 * re-run: towns are matched by slug and sections by anchor.
 *
 * Houston's colours, logo and contact details come from houston.ca. Burns
 * Lake's, and both towns' copy, are placeholders until they send real assets.
 */
class TownBrandingSeeder extends Seeder
{
    private const PLACEHOLDERS = 'images/towns/placeholders';

    public function run(): void
    {
        foreach ($this->towns() as $slug => $config) {
            $town = Town::query()->where('slug', $slug)->first();

            if (! $town) {
                $this->command?->warn("Town {$slug} not found; run TownSeeder first.");

                continue;
            }

            /**
             * Whether a page is live is the admin's call once a town has been
             * branded, so a rerun (e.g. on deploy) never switches a page back on.
             */
            $attributes = $config['town'];
            if (filled($town->landing_path)) {
                unset($attributes['branding_enabled']);
            }

            $town->update($attributes);

            /**
             * Photos already given to an earlier section, so each section shows its own.
             * The Houston hero is a copy of one of these trail photos.
             */
            $used = ['trail-photos/uoHPIbFDowSQR3h6RyhJ5AhR3A8QsgurLbG9Ceew.webp'];

            foreach ($config['sections'] as $position => $section) {
                $images = $section['images'] ?? $this->imagesFor($town, $section['photos_from'], $section['placeholder'], $used);
                unset($section['photos_from'], $section['placeholder'], $section['images']);

                TownSection::query()->updateOrCreate(
                    ['town_id' => $town->id, 'anchor' => $section['anchor']],
                    $section + [
                        'image_1' => $images[0] ?? null,
                        'image_2' => $images[1] ?? null,
                        'sort_order' => $position,
                        'is_visible' => true,
                    ]
                );
            }
        }
    }

    /**
     * Up to two real photos from the town's own trails or lakes, referenced in
     * place (never copied or owned), none already used by an earlier section,
     * topped up with a bundled placeholder.
     *
     * @param  list<string>  $used
     * @return list<string>
     */
    private function imagesFor(Town $town, ?string $locationType, string $placeholder, array &$used): array
    {
        $photos = [];

        if ($locationType) {
            $photos = TrailMedia::query()
                ->where('media_type', 'photo')
                ->whereNotNull('storage_path')
                ->whereNotIn('storage_path', $used)
                ->whereIn('trail_id', $town->trails()->where('location_type', $locationType)->select('id'))
                ->orderByDesc('is_featured')
                ->orderBy('id')
                ->limit(2)
                ->pluck('storage_path')
                ->all();

            array_push($used, ...$photos);
            $photos = array_map(fn (string $path) => '/storage/'.ltrim($path, '/'), $photos);
        }

        return array_slice([...$photos, self::PLACEHOLDERS."/{$placeholder}.svg"], 0, 2);
    }

    /**
     * @return array<string, array{town: array<string, mixed>, sections: list<array<string, mixed>>}>
     */
    private function towns(): array
    {
        return [
            'houston-bc' => [
                'town' => [
                    'landing_path' => 'houston',
                    'branding_enabled' => true,
                    'logo' => 'images/towns/houston/xplore-houston-logo.png',
                    'logo_on_dark' => 'images/towns/houston/xplore-houston-logo-white.png',
                    // Aerial of Findlay Falls, from the site's own Houston trail photos.
                    'hero_image' => 'images/towns/heroes/houston.webp',
                    'hero_credit' => null,
                    'color' => '#485D53',
                    'color_secondary' => '#282829',
                    'color_accent' => '#ACE3EF',
                    'welcome_line' => 'Naturally Amazing. A hidden northern gem in the heart of Northwestern BC, with world-class steelhead rivers, vast forests and majestic mountains right at the edge of town.',
                    'contact_phone' => '250-845-2238',
                    'contact_email' => 'doh@houston.ca',
                    'contact_address' => '3367 12th Street, PO Box 370, Houston, BC V0J 1Z0',
                ],
                'sections' => [
                    [
                        'anchor' => 'hike',
                        'title' => 'Hike',
                        'icon' => 'fas fa-person-hiking',
                        'body' => "From easy riverside loops to ridge climbs above the Bulkley Valley, Houston's trails start minutes from town.\n\nPack a lunch for the **Waterfall Circle Tour**, or take a short walk along the river at sunset.",
                        'listing_type' => TownSection::LISTING_TRAILS,
                        'listing_filter' => ['activities' => ['hiking']],
                        'photos_from' => 'trail',
                        'placeholder' => 'scene-mountains',
                    ],
                    [
                        'anchor' => 'bike',
                        'title' => 'Bike',
                        'icon' => 'fas fa-person-biking',
                        'body' => 'Forest-service roads and singletrack wind through spruce and pine around Houston. Ride gravel in summer and fat-bike groomed loops in winter.',
                        'listing_type' => TownSection::LISTING_TRAILS,
                        'listing_filter' => ['activities' => ['mountain-biking', 'fat-biking']],
                        'photos_from' => 'trail',
                        'placeholder' => 'scene-mountains',
                    ],
                    [
                        'anchor' => 'fish',
                        'title' => 'Fish',
                        'icon' => 'fas fa-fish',
                        'body' => "Houston calls itself the Steelhead Capital of Canada. Fish the Bulkley and Morice rivers in the fall run, or try a quiet trout lake any time of year.\n\nCheck current BC freshwater regulations before you go.",
                        'listing_type' => TownSection::LISTING_LAKES,
                        'listing_filter' => null,
                        'photos_from' => 'fishing_lake',
                        'placeholder' => 'scene-lake',
                    ],
                    [
                        'anchor' => 'shop',
                        // Stand-in until Houston sends its own photo (not taken in Houston): https://commons.wikimedia.org/wiki/File:The_general_store_at_Kilby_Historic_Site_(16538960449).jpg
                        'images' => ['images/towns/houston/general-store.webp'],
                        'image_credit' => 'Photo: Ruth Hartnup, CC BY 2.0, via Wikimedia Commons',
                        'title' => 'Shop',
                        'icon' => 'fas fa-bag-shopping',
                        'body' => 'Stock up on tackle, trail snacks and supplies from local shops, then stop by the giant fly rod downtown for a photo.',
                        'listing_type' => TownSection::LISTING_BUSINESSES,
                        'listing_filter' => ['business_types' => ['outdoor_gear', 'retail', 'grocery']],
                        'photos_from' => null,
                        'placeholder' => 'scene-town',
                    ],
                    [
                        'anchor' => 'eat-stay',
                        // Stand-in until Houston sends its own photo (not taken in Houston): https://commons.wikimedia.org/wiki/File:BLM_White_Mountains_NRA_Moose_Creek_Cabin_Interior_1_(29304770642).jpg
                        'images' => ['images/towns/houston/cabin.webp'],
                        'image_credit' => 'Photo: BLM Alaska, public domain, via Wikimedia Commons',
                        'title' => 'Eat & Stay',
                        'icon' => 'fas fa-bed',
                        'body' => 'Refuel at a local café, then settle into a motel, B&B or riverside campground before tomorrow\'s adventure.',
                        'listing_type' => TownSection::LISTING_BUSINESSES,
                        'listing_filter' => ['business_types' => ['cafe', 'restaurant', 'accommodation', 'brewery']],
                        'photos_from' => null,
                        'placeholder' => 'scene-town',
                    ],
                ],
            ],
            'burns-lake-bc' => [
                'town' => [
                    'landing_path' => 'burns-lake',
                    // Off until the Burns Lake deal is signed; switch on in admin → Towns → Branding.
                    'branding_enabled' => false,
                    'logo' => self::PLACEHOLDERS.'/burns-lake-logo.svg',
                    // https://commons.wikimedia.org/wiki/File:Burns_Lake_BC.jpg (CC BY 2.0 requires this credit).
                    'hero_image' => 'images/towns/heroes/burns-lake.webp',
                    'hero_credit' => 'Photo: Duane Conlon, CC BY 2.0',
                    'color' => '#15803D',
                    'color_secondary' => '#0F2A3D',
                    'color_accent' => '#7DD3FC',
                    'welcome_line' => 'Gateway to the Lakes District: world-class singletrack and hundreds of lakes to explore.',
                    'contact_phone' => '250-555-0186',
                    'contact_address' => 'Burns Lake, BC V0J 1E0',
                ],
                'sections' => [
                    [
                        'anchor' => 'hike',
                        // https://commons.wikimedia.org/wiki/File:Burns_Lake_-_panoramio.jpg
                        'images' => ['images/towns/burns-lake/hike.webp'],
                        'image_credit' => 'Photo: George Dean, CC BY-SA 3.0, via Wikimedia Commons',
                        'title' => 'Hike',
                        'icon' => 'fas fa-person-hiking',
                        'body' => 'Lakeshore strolls, forest loops and lookouts over the Lakes District are all within a short drive of the village.',
                        'listing_type' => TownSection::LISTING_TRAILS,
                        'listing_filter' => ['activities' => ['hiking']],
                        'photos_from' => 'trail',
                        'placeholder' => 'scene-mountains',
                    ],
                    [
                        'anchor' => 'bike',
                        // https://commons.wikimedia.org/wiki/File:Burns_Lake_bike_trail_wooden_feature.jpg
                        'images' => ['images/towns/burns-lake/bike.webp'],
                        'image_credit' => 'Photo: Britcruise, CC BY-SA 3.0, via Wikimedia Commons',
                        'title' => 'Bike',
                        'icon' => 'fas fa-person-biking',
                        'body' => 'Burns Lake is known for its mountain biking. The **Kager Lake** trail network has flowy singletrack, jump lines and skills areas for every level, all minutes from downtown.',
                        'listing_type' => TownSection::LISTING_TRAILS,
                        'listing_filter' => ['activities' => ['mountain-biking', 'fat-biking']],
                        'photos_from' => 'trail',
                        'placeholder' => 'scene-mountains',
                    ],
                    [
                        'anchor' => 'fish',
                        // https://commons.wikimedia.org/wiki/File:Francois_Lake,_British_Columbia.jpg
                        'images' => ['images/towns/burns-lake/fish.webp'],
                        'image_credit' => 'Photo: Murray Foubister, CC BY-SA 2.0, via Wikimedia Commons',
                        'title' => 'Fish',
                        'icon' => 'fas fa-fish',
                        'body' => 'With hundreds of lakes nearby, from Francois Lake to quiet backcountry ponds, rainbow trout and char are never far away. Ice fishing is popular all winter.',
                        'listing_type' => TownSection::LISTING_LAKES,
                        'listing_filter' => null,
                        'photos_from' => 'fishing_lake',
                        'placeholder' => 'scene-lake',
                    ],
                    [
                        'anchor' => 'shop',
                        // https://commons.wikimedia.org/wiki/File:Burns_Lake.jpg
                        'images' => ['images/towns/burns-lake/main-street.webp'],
                        'image_credit' => 'Photo: Britcruise, CC BY-SA 3.0, via Wikimedia Commons',
                        'title' => 'Shop',
                        'icon' => 'fas fa-bag-shopping',
                        'body' => 'Browse local galleries and outfitters on the main street, and pick up bike parts or fishing gear before heading out.',
                        'listing_type' => TownSection::LISTING_BUSINESSES,
                        'listing_filter' => ['business_types' => ['outdoor_gear', 'retail', 'arts_gallery', 'grocery']],
                        'photos_from' => null,
                        'placeholder' => 'scene-town',
                    ],
                    [
                        'anchor' => 'eat-stay',
                        // https://commons.wikimedia.org/wiki/File:Burns_Lake_Campground_-_panoramio.jpg
                        'images' => ['images/towns/burns-lake/campground.webp'],
                        'image_credit' => 'Photo: George Dean, CC BY-SA 3.0, via Wikimedia Commons',
                        'title' => 'Eat & Stay',
                        'icon' => 'fas fa-bed',
                        'body' => 'From lakeside cabins and campgrounds to cozy motels and cafés, Burns Lake makes an easy base for exploring the Lakes District.',
                        'listing_type' => TownSection::LISTING_BUSINESSES,
                        'listing_filter' => ['business_types' => ['cafe', 'restaurant', 'accommodation', 'brewery']],
                        'photos_from' => null,
                        'placeholder' => 'scene-town',
                    ],
                ],
            ],
        ];
    }
}
