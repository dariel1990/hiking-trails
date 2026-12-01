<?php

namespace Tests\Feature;

use App\Models\Town;
use Database\Seeders\TownBrandingSeeder;
use Database\Seeders\TownSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TownBrandingSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_brands_houston_and_burns_lake_and_is_safe_to_rerun(): void
    {
        $this->seed(TownSeeder::class);
        $this->seed(TownBrandingSeeder::class);
        $this->seed(TownBrandingSeeder::class);

        foreach (['houston-bc' => 'houston', 'burns-lake-bc' => 'burns-lake'] as $slug => $path) {
            $town = Town::where('slug', $slug)->firstOrFail();

            $this->assertSame($path, $town->landing_path);
            $this->assertTrue($town->hasBrandedPage());
            $this->assertSame(['hike', 'bike', 'fish', 'shop', 'eat-stay'], $town->sections()->pluck('anchor')->all());
            $this->assertFileExists(public_path($town->logo));
            $this->assertFileExists(public_path($town->hero_image));

            $this->get("/{$path}")->assertOk()->assertSee("Xplore</span> {$town->name}", false);
        }

        $burnsLake = Town::where('slug', 'burns-lake-bc')->firstOrFail();
        foreach ($burnsLake->sections as $section) {
            $this->assertStringStartsWith('images/towns/burns-lake/', $section->image_1, "{$section->anchor} has a real photo");
            $this->assertFileExists(public_path($section->image_1));
            $this->assertStringContainsString('CC BY', $section->image_credit);
        }

        $houston = Town::where('slug', 'houston-bc')->firstOrFail();
        foreach ($houston->sections()->whereIn('anchor', ['shop', 'eat-stay'])->get() as $section) {
            $this->assertStringStartsWith('images/towns/houston/', $section->image_1);
            $this->assertFileExists(public_path($section->image_1));
            $this->assertNotEmpty($section->image_credit);
        }

        $this->assertFalse(Town::where('slug', 'smithers-bc')->firstOrFail()->branding_enabled);
    }
}
