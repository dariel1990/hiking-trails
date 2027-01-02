<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Tests\TestCase;

class ScheduledTasksTest extends TestCase
{
    public function test_the_events_scraper_is_not_scheduled(): void
    {
        $this->assertNotContains('events:scrape', $this->scheduledCommands());
    }

    public function test_the_expiry_jobs_are_still_scheduled(): void
    {
        $commands = $this->scheduledCommands();

        $this->assertContains('carousel:expire', $commands);
        $this->assertContains('events:expire', $commands);
        $this->assertContains('model:prune', $commands);
    }

    /**
     * @return list<string>
     */
    private function scheduledCommands(): array
    {
        return collect(app(Schedule::class)->events())
            ->map(fn (Event $event): string => preg_match('/artisan\'?\s+([\w:-]+)/', (string) $event->command, $matches) ? $matches[1] : '')
            ->filter()
            ->values()
            ->all();
    }
}
