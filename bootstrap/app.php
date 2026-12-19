<?php

use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\AuthenticateAppUser;
use App\Http\Middleware\SharePendingLegalDocuments;
use App\Http\Middleware\VerifyAppKey;
use App\Support\DeveloperAlert;
use App\Support\UploadLimits;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => AdminMiddleware::class,
            'app.key' => VerifyAppKey::class,
        ]);

        $middleware->api(append: [
            VerifyAppKey::class,
        ]);

        $middleware->web(append: [
            AuthenticateAppUser::class,
            SharePendingLegalDocuments::class,
        ]);

        // Laravel runs `auth` ahead of appended middleware, so the app's user has
        // to be placed before it explicitly.
        $middleware->prependToPriorityList(
            before: AuthenticatesRequests::class,
            prepend: AuthenticateAppUser::class,
        );

        // Stripe posts server-to-server; it can't carry a CSRF token (verified by signature).
        $middleware->validateCsrfTokens(except: [
            'stripe/webhook',
        ]);
    })
    ->withSchedule(function (Schedule $schedule) {
        // Add your scheduled tasks here
        $schedule->command('gpx:clean-temp')->hourly()
            ->onFailure(fn () => DeveloperAlert::send('gpx:clean-temp', 'Command exited with a non-zero status.'));
        $schedule->command('facilities:clean-temp-photos')->hourly()
            ->onFailure(fn () => DeveloperAlert::send('facilities:clean-temp-photos', 'Command exited with a non-zero status.'));
        $schedule->command('businesses:clean-temp-photos')->hourly()
            ->onFailure(fn () => DeveloperAlert::send('businesses:clean-temp-photos', 'Command exited with a non-zero status.'));
        $schedule->command('trails:clean-temp-photos')->hourly()
            ->onFailure(fn () => DeveloperAlert::send('trails:clean-temp-photos', 'Command exited with a non-zero status.'));
        $schedule->command('subscriptions:expire-lapsed')->hourly()
            ->onFailure(fn () => DeveloperAlert::send('subscriptions:expire-lapsed', 'Command exited with a non-zero status.'));
        $schedule->command('subscriptions:send-expiry-reminders')->dailyAt('09:00')
            ->onFailure(fn () => DeveloperAlert::send('subscriptions:send-expiry-reminders', 'Command exited with a non-zero status.'));
        $schedule->command('subscriptions:send-trial-reminders')->dailyAt('09:15')
            ->onFailure(fn () => DeveloperAlert::send('subscriptions:send-trial-reminders', 'Command exited with a non-zero status.'));

        // Drains the database queue (notification emails) every minute via the
        // same schedule:run cron — no persistent worker process needed.
        $schedule->command('queue:work --stop-when-empty --tries=3 --max-time=55')
            ->everyMinute()
            ->withoutOverlapping();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Thrown by ValidatePostSize before sessions start, so a redirect-with-errors
        // can't flash. AJAX callers get a JSON message their error handlers already
        // display; full-page posts get a friendly 413 page with a "go back" action.
        $exceptions->render(function (PostTooLargeException $e, Request $request) {
            $message = UploadLimits::tooLargeMessage();

            if ($request->expectsJson() || $request->ajax() || $request->is('api/*')) {
                return response()->json([
                    'message' => $message,
                    'error' => $message,
                ], 413);
            }

            return response()->view('errors.413', ['message' => $message], 413);
        });
    })->create();
