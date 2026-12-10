<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\Town;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The Filters sheet and the "Photos with Santa" popup sit in page heroes that
 * hold a Mapbox canvas. On iOS (WebKit) a fixed overlay inside such a hero is
 * clipped to the hero's box, so both are teleported to <body>.
 */
class HeroOverlayTeleportTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_filter_sheet_is_teleported_and_its_fields_still_submit_with_the_form(): void
    {
        Town::factory()->create();

        foreach (['home', 'trails.index', 'fishing-lakes.index'] as $route) {
            $html = $this->get(route($route))->assertOk()->getContent();

            preg_match('/<form method="GET" action="[^"]*" id="(filter-sheet-\w+-form)">/', $html, $form);
            $this->assertNotEmpty($form, "The filter form has an id on [{$route}].");

            preg_match('/<template x-teleport="body">\s*<div id="filter-sheet-\w+"\s+class="filter-sheet".*?<\/template>/s', $html, $sheet);
            $this->assertNotEmpty($sheet, "The filter sheet is teleported on [{$route}].");

            $selects = substr_count($sheet[0], '<select ');
            $this->assertGreaterThan(0, $selects);
            $this->assertSame($selects, substr_count($sheet[0], 'form="'.$form[1].'" class="filter-sheet-select"'),
                "Every select in the sheet belongs to the form on [{$route}].");
            $this->assertStringContainsString('<button type="submit" form="'.$form[1].'" class="filter-sheet-apply">', $sheet[0]);
        }
    }

    public function test_hidden_filters_stay_inside_the_form(): void
    {
        $html = $this->get(route('trails.index', ['season' => 'winter']))->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '/<form method="GET"[^>]*>(?:(?!<\/form>).)*<input type="hidden" name="season" id="filter-season" value="winter"/s',
            $html,
        );
    }

    public function test_the_santa_popup_is_teleported(): void
    {
        Setting::set('santa_button_enabled', true);
        Setting::set('santa_gallery_url', null);
        Setting::set('santa_gallery_app_only', false);

        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '/<template x-teleport="body">\s*<div x-show="popup" x-cloak.*?aria-labelledby="santa-popup-title".*?<\/template>/s',
            $html,
        );
    }
}
