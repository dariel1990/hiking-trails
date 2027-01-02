<?php

namespace App\Services;

use App\Models\Subscription;
use App\Models\User;
use App\Models\UserActivityLog;
use App\Services\Concerns\ReadsReportFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserReportService
{
    use ReadsReportFilters;

    public const ROLES = ['admin' => 'Admin', 'member' => 'Member'];

    public const STATUSES = ['active' => 'Active', 'suspended' => 'Suspended'];

    public const PLANS = ['pro' => 'Pro now', 'past' => 'Past subscriber', 'free' => 'Never subscribed'];

    public const VERIFIED = ['yes' => 'Verified', 'no' => 'Not verified'];

    public const METHODS = ['email' => 'Email', 'google' => 'Google', 'apple' => 'Apple'];

    public const ACTIVITY = [
        '7' => 'In the last 7 days',
        '30' => 'In the last 30 days',
        '90' => 'In the last 90 days',
        'inactive' => 'Not in 90 days',
        'unknown' => 'No activity recorded',
    ];

    public const SORTS = ['name' => 'User', 'created_at' => 'Joined', 'last_active_at' => 'Last active'];

    /**
     * @return array<string, string>
     */
    public function filters(Request $request): array
    {
        return [
            'search' => $this->text($request, 'search'),
            'role' => $this->option($request, 'role', self::ROLES),
            'status' => $this->option($request, 'status', self::STATUSES),
            'plan' => $this->option($request, 'plan', self::PLANS),
            'verified' => $this->option($request, 'verified', self::VERIFIED),
            'method' => $this->option($request, 'method', self::METHODS),
            'activity' => $this->option($request, 'activity', self::ACTIVITY),
            'private_emails' => $this->option($request, 'private_emails', ['show' => 'Show']),
            'from' => $this->date($request, 'from'),
            'to' => $this->date($request, 'to'),
            'sort' => $this->option($request, 'sort', self::SORTS) ?: 'created_at',
            'dir' => $this->text($request, 'dir') === 'asc' ? 'asc' : 'desc',
        ];
    }

    /**
     * @param  array<string, string>  $filters
     */
    public function query(array $filters): Builder
    {
        $isPro = fn (Builder $q) => $q->whereIn('product_id', Subscription::PRO_PRODUCT_IDS)->entitled();

        $query = $this->withLastActive()
            ->with(['subscriptions' => fn ($q) => $q->select(['id', 'user_id', 'platform', 'product_id', 'status', 'is_trial', 'expires_at', 'updated_at'])])
            ->when($filters['private_emails'] !== 'show', fn (Builder $q) => $q->whereNot(fn (Builder $user) => $user->applePrivateEmail()))
            ->when($filters['search'], fn (Builder $q, string $search) => $q->where(fn (Builder $match) => $match
                ->whereLike('users.name', "%{$search}%")
                ->orWhereLike('users.email', "%{$search}%")
                ->orWhereLike('users.phone', "%{$search}%")))
            ->when($filters['role'], fn (Builder $q, string $role) => $q->where('is_admin', $role === 'admin'))
            ->when($filters['status'], fn (Builder $q, string $status) => $q->where('is_active', $status === 'active'))
            ->when($filters['plan'] === 'pro', fn (Builder $q) => $q->whereHas('subscriptions', $isPro))
            ->when($filters['plan'] === 'past', fn (Builder $q) => $q->has('subscriptions')->whereDoesntHave('subscriptions', $isPro))
            ->when($filters['plan'] === 'free', fn (Builder $q) => $q->doesntHave('subscriptions'))
            ->when($filters['verified'], fn (Builder $q, string $verified) => $verified === 'yes'
                ? $q->whereNotNull('email_verified_at')
                : $q->whereNull('email_verified_at'))
            ->when($filters['method'], fn (Builder $q, string $method) => $method === 'email'
                ? $q->whereNull('google_id')->whereNull('apple_id')
                : $q->whereNotNull("{$method}_id"))
            ->when($filters['activity'], fn (Builder $q, string $activity) => match ($activity) {
                'inactive' => $q->where('last_active_at', '<', now()->subDays(90)),
                'unknown' => $q->whereNull('last_active_at'),
                default => $q->where('last_active_at', '>=', now()->subDays((int) $activity)),
            });

        $this->whereLocalDateBetween($query, 'users.created_at', $filters['from'], $filters['to']);

        return $query
            ->orderBy($filters['sort'] === 'last_active_at' ? 'last_active_at' : 'users.'.$filters['sort'], $filters['dir'])
            ->orderBy('users.id', $filters['dir']);
    }

    /**
     * @param  array<string, string>  $filters
     * @return array<string, int>
     */
    public function stats(array $filters): array
    {
        $users = fn (): Builder => User::query()->when(
            $filters['private_emails'] !== 'show',
            fn (Builder $q) => $q->whereNot(fn (Builder $user) => $user->applePrivateEmail()),
        );

        return [
            'total' => $users()->count(),
            'active' => $users()->where('is_active', true)->count(),
            'admins' => $users()->where('is_admin', true)->count(),
            'suspended' => $users()->where('is_active', false)->count(),
        ];
    }

    /**
     * Users with a `last_active_at`: the newest of their app use, signed-in trail
     * views and logged sign-ins.
     */
    public function withLastActive(): Builder
    {
        $activity = DB::table('personal_access_tokens')
            ->select('tokenable_id as user_id', 'last_used_at as active_at')
            ->where('tokenable_type', (new User)->getMorphClass())
            ->whereNotNull('last_used_at')
            ->unionAll(DB::table('trail_visits')
                ->select('user_id', 'created_at as active_at')
                ->whereNotNull('user_id'))
            ->unionAll($this->presence());

        $lastActive = DB::query()
            ->fromSub($activity, 'activity')
            ->select('user_id')
            ->selectRaw('max(active_at) as last_active_at')
            ->groupBy('user_id');

        return User::query()
            ->leftJoinSub($lastActive, 'last_activity', 'last_activity.user_id', '=', 'users.id')
            ->select('users.*', 'last_activity.last_active_at')
            ->withCasts(['last_active_at' => 'datetime']);
    }

    private function presence(): QueryBuilder
    {
        return DB::table((new UserActivityLog)->getTable())
            ->select('user_id', 'created_at as active_at')
            ->whereNotNull('user_id')
            ->whereNull('actor_id')
            ->whereIn('event', UserActivityLog::PRESENCE_EVENTS);
    }
}
