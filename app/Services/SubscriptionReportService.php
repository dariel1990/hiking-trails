<?php

namespace App\Services;

use App\Models\Subscription;
use App\Models\User;
use App\Services\Concerns\ReadsReportFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class SubscriptionReportService
{
    use ReadsReportFilters;

    public const STATUSES = [
        'current' => 'Active now',
        'expiring_soon' => 'Expiring soon',
        'renewal_pending' => 'Renewal pending',
        'in_grace_period' => 'In grace period',
        'on_hold' => 'On hold',
        'canceled' => 'Cancelled',
        'expired' => 'Expired',
    ];

    public const PLATFORMS = ['ios' => 'App Store', 'android' => 'Google Play', 'web' => 'Web'];

    public const PLANS = ['monthly' => 'Pro Monthly', 'annual' => 'Pro Annual'];

    public const TYPES = ['trial' => 'Free trial', 'paid' => 'Paid'];

    public const RENEWALS = ['on' => 'On', 'off' => 'Off'];

    public const PURCHASES = ['real' => 'Real purchases', 'test' => 'Test purchases'];

    public const DATE_FIELDS = ['created_at' => 'Started', 'expires_at' => 'Expires'];

    public const SORTS = ['name' => 'User', 'created_at' => 'Started', 'expires_at' => 'Expires'];

    /**
     * @return array<string, string>
     */
    public function filters(Request $request): array
    {
        return [
            'search' => $this->text($request, 'search'),
            'status' => $this->option($request, 'status', self::STATUSES),
            'platform' => $this->option($request, 'platform', self::PLATFORMS),
            'plan' => $this->option($request, 'plan', self::PLANS),
            'type' => $this->option($request, 'type', self::TYPES),
            'renewal' => $this->option($request, 'renewal', self::RENEWALS),
            'purchase' => $this->option($request, 'purchase', self::PURCHASES),
            'private_emails' => $this->option($request, 'private_emails', ['show' => 'Show']),
            'date_field' => $this->option($request, 'date_field', self::DATE_FIELDS) ?: 'created_at',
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
        $query = $this->visible($filters)
            ->with('user')
            ->when($filters['search'], fn (Builder $q, string $search) => $this->search($q, $search))
            ->when($filters['status'], fn (Builder $q, string $status) => $this->whereStatus($q, $status))
            ->when($filters['platform'], fn (Builder $q, string $platform) => $q->where('platform', $platform))
            ->when($filters['plan'], fn (Builder $q, string $plan) => $q->where('product_id', 'like', "%{$plan}"))
            ->when($filters['type'], fn (Builder $q, string $type) => $q->where('is_trial', $type === 'trial'))
            ->when($filters['renewal'], fn (Builder $q, string $renewal) => $q->where('auto_renewing', $renewal === 'on'))
            ->when($filters['purchase'] === 'test', fn (Builder $q) => $q->testPurchases())
            ->when($filters['purchase'] === 'real', fn (Builder $q) => $q->whereNotIn('id', Subscription::query()->testPurchases()->select('id')));

        $this->whereLocalDateBetween($query, $filters['date_field'], $filters['from'], $filters['to']);

        $sort = $filters['sort'] === 'name'
            ? User::query()->select('name')->whereColumn('users.id', 'subscriptions.user_id')
            : $filters['sort'];

        return $query->orderBy($sort, $filters['dir'])->orderBy('id', $filters['dir']);
    }

    /**
     * @param  array<string, string>  $filters
     * @return array<string, int>
     */
    public function stats(array $filters): array
    {
        $entitled = fn (): Builder => $this->visible($filters)->entitled();

        return [
            'active' => $entitled()->count(),
            'ios' => $entitled()->where('platform', 'ios')->count(),
            'android' => $entitled()->where('platform', 'android')->count(),
            'web' => $entitled()->where('platform', 'web')->count(),
            'trial' => $entitled()->where('is_trial', true)->count(),
            'expiring_soon' => $this->whereStatus($this->visible($filters), 'expiring_soon')->count(),
        ];
    }

    public function privateEmailCount(): int
    {
        return Subscription::query()->whereHas('user', fn (Builder $user) => $user->applePrivateEmail())->count();
    }

    /**
     * @param  array<string, string>  $filters
     */
    private function visible(array $filters): Builder
    {
        return Subscription::query()->when(
            $filters['private_emails'] !== 'show',
            fn (Builder $q) => $q->whereDoesntHave('user', fn (Builder $user) => $user->applePrivateEmail()),
        );
    }

    private function search(Builder $query, string $search): Builder
    {
        return $query->where(function (Builder $q) use ($search): void {
            $q->whereHas('user', fn (Builder $user) => $user
                ->whereLike('name', "%{$search}%")
                ->orWhereLike('email', "%{$search}%"))
                ->orWhere('purchase_token', $search)
                ->orWhere('original_transaction_id', $search)
                ->orWhere('raw_payload->latestOrderId', $search)
                ->orWhere('raw_payload->transaction->transactionId', $search);
        });
    }

    private function whereStatus(Builder $query, string $status): Builder
    {
        return match ($status) {
            'current' => $query->entitled(),
            'expiring_soon' => $query->entitled()
                ->whereNotNull('expires_at')
                ->where('expires_at', '<=', now()->addDays((int) setting('grace_period_days'))),
            'renewal_pending' => $query->whereIn('status', Subscription::ENTITLED_STATUSES)
                ->where('expires_at', '<=', now())
                ->where('auto_renewing', true),
            'expired' => $query->where(fn (Builder $q) => $q
                ->where('status', 'expired')
                ->orWhere(fn (Builder $ended) => $ended
                    ->whereIn('status', Subscription::ENTITLED_STATUSES)
                    ->where('expires_at', '<=', now())
                    ->where('auto_renewing', false))),
            'in_grace_period' => $query->entitled()->where('status', 'in_grace_period'),
            'canceled' => $query->whereIn('status', ['canceled', 'cancelled']),
            default => $query->where('status', $status),
        };
    }
}
