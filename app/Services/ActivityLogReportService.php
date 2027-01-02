<?php

namespace App\Services;

use App\Models\SubscriptionHistory;
use App\Models\UserActivityLog;
use App\Services\Concerns\ReadsReportFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ActivityLogReportService
{
    use ReadsReportFilters;

    public const LOGS = ['users' => 'User activity', 'subscriptions' => 'Subscription history'];

    /**
     * @return array<string, string>
     */
    public function filters(Request $request): array
    {
        $log = $this->option($request, 'log', self::LOGS) ?: 'users';
        $user = $this->text($request, 'user');

        return [
            'log' => $log,
            'search' => $this->text($request, 'search'),
            'user' => ctype_digit($user) ? $user : '',
            'event' => $this->option($request, 'event', $this->events($log)),
            'source' => $this->option($request, 'source', $this->sources($log)),
            'from' => $this->date($request, 'from'),
            'to' => $this->date($request, 'to'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function events(string $log): array
    {
        return $log === 'subscriptions' ? SubscriptionHistory::EVENTS : UserActivityLog::EVENTS;
    }

    /**
     * @return array<string, string>
     */
    public function sources(string $log): array
    {
        return $log === 'subscriptions' ? SubscriptionReportService::PLATFORMS : UserActivityLog::CHANNELS;
    }

    /**
     * @param  array<string, string>  $filters
     */
    public function query(array $filters): Builder
    {
        $isSubscriptions = $filters['log'] === 'subscriptions';

        $query = ($isSubscriptions ? SubscriptionHistory::query() : UserActivityLog::query())
            ->with(['user', 'actor'])
            ->when($filters['search'], fn (Builder $q, string $search) => $q->whereHas('user', fn (Builder $user) => $user
                ->where(fn (Builder $match) => $match
                    ->whereLike('name', "%{$search}%")
                    ->orWhereLike('email', "%{$search}%"))))
            ->when($filters['user'], fn (Builder $q, string $user) => $q->where('user_id', $user))
            ->when($filters['event'], fn (Builder $q, string $event) => $q->where('event', $event))
            ->when($filters['source'], fn (Builder $q, string $source) => $q->where($isSubscriptions ? 'platform' : 'channel', $source));

        $this->whereLocalDateBetween($query, 'created_at', $filters['from'], $filters['to']);

        return $query->orderByDesc('id');
    }
}
