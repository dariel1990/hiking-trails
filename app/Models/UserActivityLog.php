<?php

namespace App\Models;

use Database\Factories\UserActivityLogFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Jenssegers\Agent\Agent;

/**
 * One sign-in or account change. Rows hold IP addresses and devices, so they are
 * pruned after {@see self::RETENTION_MONTHS}.
 */
class UserActivityLog extends Model
{
    /** @use HasFactory<UserActivityLogFactory> */
    use HasFactory, MassPrunable;

    public const RETENTION_MONTHS = 12;

    /**
     * @var array<string, string>
     */
    public const EVENTS = [
        'registered' => 'Account created',
        'signed_in' => 'Signed in',
        'returned' => 'Returned (still signed in)',
        'sign_in_failed' => 'Failed sign-in',
        'sign_in_blocked' => 'Sign-in blocked (suspended)',
        'signed_out' => 'Signed out',
        'email_verified' => 'Email verified',
        'email_changed' => 'Email changed',
        'password_changed' => 'Password changed',
        'profile_updated' => 'Profile updated',
        'role_changed' => 'Role changed',
        'deactivated' => 'Account deactivated',
        'reactivated' => 'Account reactivated',
        'account_deleted' => 'Account deleted',
    ];

    /**
     * Events that prove the person was using the site or app.
     *
     * @var list<string>
     */
    public const PRESENCE_EVENTS = ['registered', 'signed_in', 'returned', 'signed_out'];

    /**
     * @var array<string, string>
     */
    public const CHANNELS = [
        'web' => 'Website',
        'app' => 'App',
        'admin' => 'Admin panel',
        'system' => 'System',
    ];

    protected $fillable = [
        'user_id',
        'actor_id',
        'event',
        'channel',
        'details',
        'ip_address',
        'user_agent',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'details' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The admin who made the change, when it was not the user themselves.
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now()->subMonths(self::RETENTION_MONTHS));
    }

    public function eventLabel(): string
    {
        return self::EVENTS[$this->event] ?? Str::headline($this->event);
    }

    public function channelLabel(): string
    {
        return self::CHANNELS[$this->channel] ?? Str::headline($this->channel);
    }

    public function deviceLabel(): ?string
    {
        if (filled($this->details['device'] ?? null)) {
            return $this->details['device'] === 'ios' ? 'iOS app' : Str::ucfirst($this->details['device']).' app';
        }

        if (blank($this->user_agent)) {
            return null;
        }

        $agent = new Agent;
        $agent->setUserAgent($this->user_agent);

        return collect([$agent->browser(), $agent->platform()])->filter()->implode(' on ') ?: null;
    }

    public function detailsLabel(): ?string
    {
        $details = $this->details ?? [];

        return match ($this->event) {
            'email_changed' => isset($details['from'], $details['to']) ? "{$details['from']} → {$details['to']}" : null,
            'role_changed' => isset($details['role']) ? 'Now '.$details['role'] : null,
            'profile_updated' => isset($details['fields'])
                ? collect($details['fields'])->map(fn (string $field): string => str_replace('_', ' ', $field))->implode(', ')
                : null,
            'account_deleted' => isset($details['account']) ? "Account #{$details['account']}" : null,
            default => null,
        };
    }
}
