<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreLightsContestRequest;
use App\Http\Requests\Admin\UpdateLightsContestRequest;
use App\Models\LightsContest;
use App\Models\LightsContestEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin for the Christmas contests (lights and truck parade): the contest's
 * dates and publishing, its entries (houses or floats), and the live tally.
 */
class AdminLightsContestController extends Controller
{
    public function index(): View
    {
        $contests = LightsContest::query()
            ->withCount(['entries', 'votes'])
            ->orderByRaw('voting_starts_at is null desc')
            ->orderByDesc('voting_starts_at')
            ->get();

        return view('admin.christmas-lights.index', ['contests' => $contests]);
    }

    public function create(): View
    {
        return view('admin.christmas-lights.create', ['contest' => null]);
    }

    public function store(StoreLightsContestRequest $request): RedirectResponse
    {
        $attributes = $request->contestAttributes();
        $attributes['slug'] = $attributes['slug'] ?: LightsContest::uniqueSlug($attributes['title']);

        $contest = LightsContest::create($attributes);

        return redirect()->route('admin.christmas-lights.edit', $contest)
            ->with('success', 'Contest created. Now add the entries.');
    }

    public function edit(LightsContest $contest): View
    {
        $contest->load(['entries' => fn ($query) => $query->withCount(['photos', 'votes'])->with('photos')]);

        return view('admin.christmas-lights.edit', [
            'contest' => $contest,
            'totalVotes' => $contest->votes()->count(),
        ]);
    }

    public function update(UpdateLightsContestRequest $request, LightsContest $contest): RedirectResponse
    {
        $attributes = $request->contestAttributes();
        $attributes['slug'] = $attributes['slug'] ?: LightsContest::uniqueSlug($attributes['title'], $contest->id);

        $contest->update($attributes);

        return redirect()->route('admin.christmas-lights.edit', $contest)
            ->with('success', 'Contest saved.');
    }

    public function destroy(LightsContest $contest): RedirectResponse
    {
        $contest->entries()->get()->each->delete();
        $contest->delete();

        return redirect()->route('admin.christmas-lights.index')
            ->with('success', 'Contest deleted.');
    }

    /**
     * Live tally for admins, available while voting is still open.
     */
    public function results(LightsContest $contest): View
    {
        return view('admin.christmas-lights.results', [
            'contest' => $contest,
            'entries' => $this->rankedEntries($contest),
            'totalVotes' => $contest->votes()->count(),
        ]);
    }

    public function exportResults(LightsContest $contest): StreamedResponse
    {
        $entries = $this->rankedEntries($contest);
        $filename = $contest->slug.'-results-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($entries) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Rank', 'Entry #', 'Name', 'Address', 'Votes', 'Shown on site']);
            foreach ($entries as $rank => $entry) {
                fputcsv($out, [
                    $rank + 1,
                    $entry->entry_number,
                    $entry->display_name,
                    $entry->address,
                    $entry->votes_count,
                    $entry->is_active ? 'Yes' : 'No',
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /**
     * @return Collection<int, LightsContestEntry>
     */
    private function rankedEntries(LightsContest $contest): Collection
    {
        return $contest->entries()
            ->withCount('votes')
            ->with('photos')
            ->get()
            ->sortByDesc('votes_count')
            ->values();
    }
}
