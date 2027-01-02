<?php

namespace App\Models;

use Database\Factories\SubscriptionHistoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * One change in a subscription's life. Holds no personal details, so it is kept
 * after the account is deleted (user_id becomes null).
 */
class SubscriptionHistory extends Model
{
    /** @use HasFactory<SubscriptionHistoryFactory> */
    use HasFactory;

    /**
     * @var array<string, string>
     */
    public const EVENTS = [
        'trial_started' => 'Trial started',
        'purchased' => 'Purchased',
        'trial_converted' => 'Trial became paid',
        'renewed' => 'Renewed',
        'plan_changed' => 'Plan changed',
        'renewal_turned_off' => 'Auto-renew turned off',
        'renewal_turned_on' => 'Auto-renew turned on',
        'payment_failed' => 'Payment failed',
        'canceled' => 'Cancelled',
        'expired' => 'Expired',
        'reactivated' => 'Reactivated',
        'admin_extended' => 'Extended by admin',
        'account_deleted' => 'Account deleted',
    ];

    protected $fillable = [
        'subscription_id',
        'user_id',
        'actor_id',
        'event',
        'platform',
        'product_id',
        'status',
        'is_trial',
        'is_test',
        'price',
        'currency',
        'started_at',
        'expires_at',
        'details',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_trial' => 'boolean',
            'is_test' => 'boolean',
            'price' => 'decimal:2',
            'started_at' => 'datetime',
            'expires_at' => 'datetime',
            'details' => 'array',
        ];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function eventLabel(): string
    {
        return self::EVENTS[$this->event] ?? Str::headline($this->event);
    }

    public function planLabel(): string
    {
        return (new Subscription(['product_id' => $this->product_id]))->productLabel();
    }

    public function platformLabel(): string
    {
        return (new Subscription(['platform' => $this->platform]))->platformLabel();
    }

    public function priceLabel(): ?string
    {
        return $this->price === null ? null : trim(number_format((float) $this->price, 2).' '.$this->currency);
    }

    public function detailsLabel(): ?string
    {
        $details = $this->details ?? [];

        return match ($this->event) {
            'admin_extended' => $this->expires_at ? 'New end date '.$this->expires_at->timezone(config('app.local_timezone'))->format('M j, Y') : null,
            'plan_changed' => isset($details['from']) ? 'From '.(new Subscription(['product_id' => $details['from']]))->productLabel() : null,
            default => null,
        };
    }
}
