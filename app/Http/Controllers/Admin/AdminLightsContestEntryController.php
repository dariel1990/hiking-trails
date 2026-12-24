<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreLightsContestEntryRequest;
use App\Http\Requests\Admin\UpdateLightsContestEntryRequest;
use App\Models\LightsContest;
use App\Models\LightsContestEntry;
use App\Services\ImageThumbnailService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Admin for the entries (houses or floats) of a Christmas contest. Photos upload one at a
 * time to a temporary folder and move into the entry's folder on save.
 */
class AdminLightsContestEntryController extends Controller
{
    public function create(LightsContest $contest): View
    {
        return view('admin.christmas-lights.entries.create', [
            'contest' => $contest,
            'entry' => null,
            'nextNumber' => (int) $contest->entries()->max('entry_number') + 1,
        ]);
    }

    public function store(StoreLightsContestEntryRequest $request, LightsContest $contest): RedirectResponse
    {
        $entry = $contest->entries()->create([
            ...$request->entryAttributes(),
            'sort_order' => (int) $contest->entries()->max('sort_order') + 1,
        ]);

        $this->syncPhotos($request, $entry);

        return $this->redirectAfterSave($request, $contest, $entry)
            ->with('success', $entry->label().' added.');
    }

    public function edit(LightsContest $contest, LightsContestEntry $entry): View
    {
        $entry->load('photos');

        return view('admin.christmas-lights.entries.edit', [
            'contest' => $contest,
            'entry' => $entry,
            'nextNumber' => $entry->entry_number,
        ]);
    }

    public function update(UpdateLightsContestEntryRequest $request, LightsContest $contest, LightsContestEntry $entry): RedirectResponse
    {
        $entry->update($request->entryAttributes());
        $this->syncPhotos($request, $entry);

        return $this->redirectAfterSave($request, $contest, $entry)
            ->with('success', $entry->label().' saved.');
    }

    public function destroy(LightsContest $contest, LightsContestEntry $entry): RedirectResponse
    {
        $label = $entry->label();
        $entry->delete();

        return redirect()->route('admin.christmas-lights.edit', $contest)
            ->with('success', $label.' deleted.');
    }

    /**
     * Save the order of the entries on the public page.
     */
    public function reorder(Request $request, LightsContest $contest): JsonResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer'],
        ]);

        $entries = $contest->entries()->get()->keyBy('id');
        foreach (array_values($validated['ids']) as $order => $id) {
            $entries->get($id)?->update(['sort_order' => $order]);
        }

        return response()->json(['saved' => true]);
    }

    public function uploadPhoto(Request $request): JsonResponse
    {
        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:51200'],
        ], [
            'photo.image' => 'That file is not an image.',
            'photo.max' => 'Photos can be at most 50 MB.',
        ]);

        try {
            $processed = app(ImageThumbnailService::class)
                ->process($request->file('photo'), StoreLightsContestEntryRequest::TMP_PHOTO_DIR, 1920, 1920, 600, 450);
        } catch (\Throwable $e) {
            Log::error('Christmas lights photo upload failed to process.', ['message' => $e->getMessage()]);

            return response()->json([
                'message' => 'The server could not process that image. It may be too large or an unsupported format.',
            ], 422);
        }

        return response()->json([
            'path' => $processed['path'],
            'thumbnail_path' => $processed['thumbnail_path'],
            'thumbnail_url' => asset('storage/'.$processed['thumbnail_path']),
        ]);
    }

    public function deleteUploadedPhoto(Request $request): JsonResponse
    {
        $tmpPath = ['string', 'starts_with:'.StoreLightsContestEntryRequest::TMP_PHOTO_DIR.'/', 'not_regex:/\.\./'];
        $validated = $request->validate([
            'path' => ['required', ...$tmpPath],
            'thumbnail_path' => ['nullable', ...$tmpPath],
        ]);

        Storage::disk('public')->delete(array_filter([$validated['path'], $validated['thumbnail_path'] ?? null]));

        return response()->json(['deleted' => true]);
    }

    private function redirectAfterSave(Request $request, LightsContest $contest, LightsContestEntry $entry): RedirectResponse
    {
        return match ($request->input('after_save')) {
            'new' => redirect()->route('admin.christmas-lights.entries.create', $contest),
            'edit' => redirect()->route('admin.christmas-lights.entries.edit', [$contest, $entry]),
            default => redirect()->route('admin.christmas-lights.edit', $contest),
        };
    }

    /**
     * Make the entry's photos match the submitted list: its order is the
     * display order, photos left out are deleted and new uploads are moved
     * into the entry's folder. Skipped if the photo editor did not load.
     */
    private function syncPhotos(StoreLightsContestEntryRequest $request, LightsContestEntry $entry): void
    {
        if (! $request->boolean('photos_sync')) {
            return;
        }

        $existing = $entry->photos()->get()->keyBy('id');
        $keptIds = [];
        $directory = 'christmas-lights/'.$entry->lights_contest_id.'/'.$entry->id;
        $disk = Storage::disk('public');

        foreach (array_values($request->validated('photos') ?? []) as $order => $item) {
            if (! empty($item['id'])) {
                $photo = $existing->get((int) $item['id']);
                if ($photo) {
                    $photo->update(['sort_order' => $order]);
                    $keptIds[] = $photo->id;
                }

                continue;
            }

            if (empty($item['path']) || ! $disk->exists($item['path'])) {
                continue;
            }

            $path = $directory.'/'.basename($item['path']);
            $disk->move($item['path'], $path);

            $thumbnailPath = null;
            if (! empty($item['thumbnail_path']) && $disk->exists($item['thumbnail_path'])) {
                $thumbnailPath = $directory.'/thumbs/'.basename($item['thumbnail_path']);
                $disk->move($item['thumbnail_path'], $thumbnailPath);
            }

            $keptIds[] = $entry->photos()->create([
                'path' => $path,
                'thumbnail_path' => $thumbnailPath,
                'sort_order' => $order,
            ])->id;
        }

        $existing->except($keptIds)->each->delete();
    }
}
