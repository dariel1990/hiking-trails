<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;

/**
 * Branded town pages live at the root (/houston), sharing the URL space with
 * every real page. A town must never claim a path the site already uses, or
 * it would either shadow that page or never be reachable.
 */
class TownLandingPath
{
    public const PATTERN = '[a-z0-9]+(?:-[a-z0-9]+)*';

    public static function isReserved(string $path): bool
    {
        return in_array(strtolower($path), self::reserved(), true);
    }

    /**
     * First URL segments already taken by routes or public/ files and folders.
     *
     * @return list<string>
     */
    public static function reserved(): array
    {
        $fromRoutes = collect(Route::getRoutes()->getRoutes())
            ->reject(fn ($route) => $route->getName() === 'towns.xplore')
            ->map(fn ($route) => strtolower(explode('/', trim($route->uri(), '/'))[0]))
            ->reject(fn (string $segment) => $segment === '' || str_starts_with($segment, '{'));

        $fromPublic = collect(scandir(public_path()) ?: [])
            ->reject(fn (string $entry) => str_starts_with($entry, '.'))
            ->map(fn (string $entry) => strtolower(pathinfo($entry, PATHINFO_FILENAME)));

        return $fromRoutes->merge($fromPublic)->unique()->values()->all();
    }
}
