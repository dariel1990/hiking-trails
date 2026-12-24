<?php

namespace App\Http\Controllers;

use App\Http\Middleware\AuthenticateAppUser;
use App\Http\Requests\VoteLightsContestRequest;
use App\Models\LightsContest;
use App\Models\LightsContestEntry;
use App\Models\LightsContestVote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The public pages of the Christmas contests: houses with a map on
 * /christmas-lights and parade floats on /truck-parade-vote, with one vote per
 * signed-in user. The routes set the contest type. Vote counts are only shown
 * once voting has closed and an admin has published the results. Unpublished
 * contests can only be opened by website admins, as a preview.
 */
class LightsContestController extends Controller
{
    public function current(Request $request, string $type): View
    {
        $contest = LightsContest::current($type);

        if (! $contest && $this->canPreview($request)) {
            $contest = LightsContest::query()->where('type', $type)->latest('id')->first();
        }

        abort_unless($contest, 404);

        return $this->showContest($request, $contest, $contest->pageUrl());
    }

    public function show(Request $request, LightsContest $contest, string $type): View
    {
        abort_unless($contest->type === $type, 404);
        abort_unless($contest->is_published || $this->canPreview($request), 404);

        return $this->showContest($request, $contest, $contest->publicUrl());
    }

    /**
     * Behind the auth middleware, so a guest is sent to sign in and then back here.
     */
    public function signIn(string $type): RedirectResponse
    {
        return redirect()->route(config('contests.'.$type.'.route'));
    }

    public function vote(VoteLightsContestRequest $request, LightsContest $contest): JsonResponse|RedirectResponse
    {

        $vote = LightsContestVote::updateOrCreate(
            ['lights_contest_id' => $contest->id, 'user_id' => $request->user()->id],
            ['lights_contest_entry_id' => (int) $request->validated('entry_id'), 'ip_address' => $request->ip()],
        );

        if ($request->expectsJson()) {
            return response()->json(['voted_entry_id' => $vote->lights_contest_entry_id]);
        }

        return back()->with('success', 'Thanks for voting!');
    }

    /**
     * Website admins can look at a contest before it is published. Same rule as
     * AdminMiddleware: a session started by the app does not count.
     */
    private function canPreview(Request $request): bool
    {
        return (bool) $request->user()?->isAdmin() && ! AuthenticateAppUser::isAppSession($request);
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
            'isPreview' => ! $contest->is_published,
            'shareUrl' => $shareUrl,
            'entries' => $entries,
            'ranked' => $showResults ? $entries->sortByDesc('votes_count')->values() : collect(),
            'showResults' => $showResults,
            'userVoteEntryId' => $userVoteEntryId,
            'mapPins' => $entries->filter(fn (LightsContestEntry $entry) => $contest->hasAddresses() && $entry->isMappable())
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
