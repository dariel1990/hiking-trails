<?php

namespace App\Support;

use App\Models\Town;
use Illuminate\Http\Request;

class AppClient
{
    /**
     * Whether the request comes from one of the native apps' WebViews.
     *
     * The apps recognise trail pages by the numeric /trails/{id} URL (favorites,
     * offline downloads, the native map), so app requests keep getting ID URLs
     * while browsers get slug URLs. This defers to visitor_in_native_app(),
     * which matches the apps' "XploreSmithersApp" user-agent token and falls
     * back to WebView fingerprints in case the token was not applied. Erring
     * towards "app" is safe: ID URLs always keep working.
     */
    public static function isApp(?Request $request = null): bool
    {
        $request ??= request();

        return visitor_in_native_app((string) $request->userAgent());
    }

    /**
     * The town the app is showing as its own ("Houston mode"), from the
     * "XploreTown/houston" token the apps add to their user agent. The app then
     * supplies the header and the way back, so pages leave out the site's own.
     * Null in browsers, in older app versions and for a town without a live page.
     */
    public static function townMode(?Request $request = null): ?Town
    {
        $request ??= request();

        if (! $request->attributes->has('app_town_mode')) {
            $request->attributes->set('app_town_mode', self::resolveTownMode($request));
        }

        return $request->attributes->get('app_town_mode');
    }

    private static function resolveTownMode(Request $request): ?Town
    {
        if (! self::isApp($request) || ! preg_match('#\bXploreTown/([a-z0-9-]+)#', (string) $request->userAgent(), $match)) {
            return null;
        }

        $town = Town::query()->firstWhere('landing_path', $match[1]);

        return $town?->hasBrandedPage() ? $town : null;
    }
}
