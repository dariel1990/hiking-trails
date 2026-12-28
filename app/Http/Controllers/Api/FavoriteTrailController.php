<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Trail;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class FavoriteTrailController extends Controller
{
    /**
     * The account's saved trails, newest first. Closed and seasonal trails stay: their pages
     * still open and say so, and a saved trail shouldn't vanish without a reason.
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $favorites = $user->favoriteTrails()
            ->with('trailMedia')
            ->orderByPivot('id', 'desc')
            ->get()
            ->map(fn (Trail $trail): array => $this->payload($trail))
            ->values();

        return response()->json(['favorites' => $favorites]);
    }

    /**
     * Saving twice is harmless, so the apps can safely repeat a request after losing signal.
     */
    public function store(Request $request, int $trailId): Response
    {
        $trail = Trail::query()->findOrFail($trailId);

        $request->user()->favoriteTrails()->syncWithoutDetaching([$trail->id]);

        return response()->noContent();
    }

    public function destroy(Request $request, int $trailId): Response
    {
        $request->user()->favoriteTrails()->detach($trailId);

        return response()->noContent();
    }

    /**
     * @return array{trail_id: int, name: string, description: string, image_url: ?string, saved_at: int}
     */
    private function payload(Trail $trail): array
    {
        $image = $trail->cardImageUrl();

        return [
            'trail_id' => $trail->id,
            'name' => $trail->name,
            'description' => Str::limit(trim(strip_tags((string) $trail->description)), 120),
            'image_url' => $image === null ? null : url($image),
            'saved_at' => $trail->pivot->created_at->getTimestampMs(),
        ];
    }
}
