<?php

use App\Models\UserActivityLog;
use App\Support\DeveloperAlert;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// The SmithersEvents scraper is disabled: events are managed in /admin/local-events.
// `php artisan events:scrape` can still be run by hand. To re-enable the daily run:
// Schedule::command('events:scrape --force')
//     ->dailyAt(setting('events_scrape_time', '02:00'))
//     ->appendOutputTo(storage_path('logs/scraper.log'))
//     ->onFailure(fn () => DeveloperAlert::send('events:scrape', 'Command exited with a non-zero status. See storage/logs/scraper.log for output.'));

// Carousel slides past their end date (or whose calendar event has finished) are
// switched off just after local midnight.
Schedule::command('carousel:expire')
    ->dailyAt('00:05')
    ->timezone(config('app.local_timezone'));

// Events are switched off after their last day (multi-day events after their end date).
Schedule::command('events:expire')
    ->dailyAt('00:05')
    ->timezone(config('app.local_timezone'));

// User activity logs hold IP addresses, so they are deleted after 12 months.
Schedule::command('model:prune', ['--model' => [UserActivityLog::class]])
    ->dailyAt('00:15')
    ->timezone(config('app.local_timezone'))
    ->onFailure(fn () => DeveloperAlert::send('model:prune', 'Command exited with a non-zero status.'));
