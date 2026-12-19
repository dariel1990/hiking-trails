<?php

namespace App\Providers;

use App\Http\Middleware\AuthenticateAppUser;
use App\Models\Town;
use App\View\Composers\EventPageComposer;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(300)->by($request->user()?->id ?: $request->ip());
        });

        // Signing in on the website itself makes the session a normal one again;
        // AuthenticateAppUser re-marks it after signing in from an app token.
        Event::listen(function (Login $event): void {
            if (request()->hasSession()) {
                request()->session()->forget(AuthenticateAppUser::SESSION_KEY);
            }
        });

        // Public content endpoints (no app key, called by the website map JS).
        // Named limiters keep their own cache keys, so these stack safely with
        // any per-route throttle (e.g. /trail-photos' own 5-per-hour limit).
        RateLimiter::for('public-api', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });

        // OpenRouteService proxies — stricter, they spend the paid ORS quota.
        RateLimiter::for('ors', function (Request $request) {
            return Limit::perMinute(20)->by($request->ip());
        });

        // Data shared by every public event page layout (picked in Settings → Events).
        View::composer('local-events.layouts.*', EventPageComposer::class);

        // Every admin form that can assign a record to a town needs the list of
        // towns; a composer keeps that out of four separate controllers.
        View::composer([
            'admin._town-select',
            'admin.trails.create',
            'admin.trails.edit',
            'admin.facilities.create',
            'admin.facilities.edit',
            'admin.businesses._form',
            'admin.tours._form',
        ], function ($view) {
            $view->with('towns', Town::ordered()->get());
        });
    }
}
