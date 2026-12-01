<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TownXploreResource;
use App\Models\Town;

class TownXploreController extends Controller
{
    /**
     * A town's branded page as JSON. Accepts the town slug (houston-bc) or
     * its landing path (houston), and 404s until the page is live.
     */
    public function show(string $town): TownXploreResource
    {
        $model = Town::query()
            ->where('slug', $town)
            ->orWhere('landing_path', $town)
            ->first();

        abort_unless($model?->hasBrandedPage(), 404);

        return new TownXploreResource($model);
    }
}
