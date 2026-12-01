<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TownSectionRequest;
use App\Models\ActivityType;
use App\Models\Business;
use App\Models\Town;
use App\Models\TownSection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Sections of a town's branded "Xplore [Town]" page: add, edit, hide,
 * remove and reorder.
 */
class AdminTownSectionController extends Controller
{
    public function index(Town $town): View
    {
        return view('admin.towns.sections.index', [
            'town' => $town,
            'sections' => $town->sections()->get(),
            'listingTypes' => TownSection::listingTypes(),
        ]);
    }

    public function create(Town $town): View
    {
        $section = new TownSection([
            'listing_type' => TownSection::LISTING_NONE,
            'is_visible' => true,
        ]);

        return view('admin.towns.sections.create', $this->formData($town, $section));
    }

    public function store(TownSectionRequest $request, Town $town): RedirectResponse
    {
        $section = $town->sections()->create($this->attributes($request) + [
            'sort_order' => (int) $town->sections()->max('sort_order') + 1,
        ]);

        $this->syncImages($request, $section);

        return redirect()->route('admin.towns.sections.index', $town)
            ->with('success', "Section \"{$section->title}\" added.");
    }

    public function edit(Town $town, TownSection $section): View
    {
        return view('admin.towns.sections.edit', $this->formData($town, $section));
    }

    public function update(TownSectionRequest $request, Town $town, TownSection $section): RedirectResponse
    {
        $section->update($this->attributes($request));
        $this->syncImages($request, $section);

        return redirect()->route('admin.towns.sections.index', $town)
            ->with('success', "Section \"{$section->title}\" updated.");
    }

    public function destroy(Town $town, TownSection $section): RedirectResponse
    {
        $this->deleteImage($section->image_1);
        $this->deleteImage($section->image_2);
        $section->delete();

        return redirect()->route('admin.towns.sections.index', $town)
            ->with('success', "Section \"{$section->title}\" removed.");
    }

    public function toggleVisible(Town $town, TownSection $section): RedirectResponse
    {
        $section->update(['is_visible' => ! $section->is_visible]);

        return back()->with('success', "\"{$section->title}\" is now ".($section->is_visible ? 'shown' : 'hidden').'.');
    }

    /**
     * Saves a new order from the drag-and-drop list. Ids belonging to other
     * towns are ignored.
     */
    public function reorder(Request $request, Town $town): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['integer'],
        ]);

        $ownIds = $town->sections()->pluck('id')->all();
        $ordered = array_values(array_intersect($validated['order'], $ownIds));

        DB::transaction(function () use ($ordered) {
            foreach ($ordered as $position => $id) {
                TownSection::whereKey($id)->update(['sort_order' => $position]);
            }
        });

        // Bulk updates skip model events, so flush the cached page by hand.
        $town->touch();

        return $request->wantsJson()
            ? response()->json(['ok' => true])
            : back()->with('success', 'Section order saved.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Town $town, TownSection $section): array
    {
        return [
            'town' => $town,
            'section' => $section,
            'listingTypes' => TownSection::listingTypes(),
            'activityTypes' => ActivityType::query()->where('is_active', true)->orderBy('name')->pluck('name', 'slug'),
            'businessTypes' => Business::getBusinessTypes(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(TownSectionRequest $request): array
    {
        $listingType = $request->validated('listing_type');

        $filter = match ($listingType) {
            TownSection::LISTING_TRAILS, TownSection::LISTING_LAKES => array_filter(['activities' => array_values($request->validated('activities') ?? [])]),
            TownSection::LISTING_BUSINESSES => array_filter(['business_types' => array_values($request->validated('business_types') ?? [])]),
            default => [],
        };

        return $request->safe()->only([
            'title', 'anchor', 'icon', 'body', 'image_credit', 'listing_type',
            'app_link_label', 'app_link_url', 'external_label', 'external_url',
        ]) + [
            'listing_filter' => $filter ?: null,
            'is_visible' => $request->boolean('is_visible'),
        ];
    }

    private function syncImages(TownSectionRequest $request, TownSection $section): void
    {
        foreach (['image_1', 'image_2'] as $field) {
            if ($request->hasFile($field) || $request->boolean("remove_{$field}")) {
                $this->deleteImage($section->{$field});
                $section->{$field} = $request->hasFile($field)
                    ? $request->file($field)->store("towns/{$section->town_id}/sections", 'public')
                    : null;
            }
        }

        $section->save();
    }

    private function deleteImage(?string $path): void
    {
        if (Town::isOwnedUpload($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
