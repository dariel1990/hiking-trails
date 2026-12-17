<?php

namespace App\Http\Controllers;

use App\Http\Requests\VoteLightsContestRequest;
use App\Models\LightsContest;
use App\Models\LightsContestEntry;
use App\Models\LightsContestVote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The public Christmas Lights Contest page (/christmas-lights): the houses,
 * a map to drive by them, and one vote per signed-in user. Vote counts are
 * only shown once voting has closed and an admin has published the results.
 */
class LightsContestController extends Controller
{
    public function current(Request $request): View
    {
        $contest = LightsContest::current();
        abort_unless($contest, 404);

        return $this->showContest($request, $contest, route('christmas-lights'));
    }

    public function show(Request $request, LightsContest $contest): View
    {
        abort_unless($contest->is_published, 404);

        return $this->showContest($request, $contest, route('christmas-lights.show', $contest));
    }

    /**
     * Behind the auth middleware, so a guest is sent to sign in and then back here.
     */
    public function signIn(): RedirectResponse
    {
        return redirect()->route('christmas-lights');
    }

    public function vote(VoteLightsContestRequest $request, LightsContest $contest): JsonResponse|RedirectResponse
    {
        abort_unless($contest->is_published, 404);

        $vote = LightsContestVote::updateOrCreate(
            ['lights_contest_id' => $contest->id, 'user_id' => $request->user()->id],
            ['lights_contest_entry_id' => (int) $request->validated('entry_id'), 'ip_address' => $request->ip()],
        );

        if ($request->expectsJson()) {
            return response()->json(['voted_entry_id' => $vote->lights_contest_entry_id]);
        }

        return back()->with('success', 'Thanks for voting!');
    }

    private function showContest(Request $request, LightsContest $contest, string $shareUrl): View
    {
        $showResults = $contest->canShowResults();

        $entries = $contest->entries()
            ->active()
            ->with('photos')
            ->when($showResults, fn ($query) => $query->withCount('votes'))
            ->get();

        $userVoteEntryId = $request->user()
            ? LightsContestVote::query()
                ->where('lights_contest_id', $contest->id)
                ->where('user_id', $request->user()->id)
                ->value('lights_contest_entry_id')
            : null;

        return view('christmas-lights.show', [
            'contest' => $contest,
            'shareUrl' => $shareUrl,
            'entries' => $entries,
            'ranked' => $showResults ? $entries->sortByDesc('votes_count')->values() : collect(),
            'showResults' => $showResults,
            'userVoteEntryId' => $userVoteEntryId,
            'mapPins' => $entries->filter(fn (LightsContestEntry $entry) => $entry->isMappable())
                ->map(fn (LightsContestEntry $entry) => [
                    'id' => $entry->id,
                    'number' => $entry->entry_number,
                    'label' => $entry->label(),
                    'address' => $entry->address,
                    'thumb' => $entry->photos->first()?->thumbnail_url,
                    'lng' => $entry->longitude,
                    'lat' => $entry->latitude,
                ])->values(),
            'mapboxToken' => config('services.mapbox.access_token'),
        ]);
    }
}
