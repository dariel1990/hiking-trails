<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use App\Observers\UserObserver;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[ObservedBy(UserObserver::class)]
class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'first_name',
        'last_name',
        'avatar',
        'email',
        'bio',
        'phone',
        'google_id',
        'apple_id',
        'password',
        'is_admin',
        'is_active',
        'stripe_customer_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_admin' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmailNotification);
    }

    /**
     * Check if user is admin
     */
    public function isAdmin(): bool
    {
        return $this->is_admin;
    }

    /**
     * Full public URL for the user's uploaded profile photo, or null if they
     * haven't set one (callers should fall back to the initials avatar).
     */
    public function getAvatarUrlAttribute(): ?string
    {
        return $this->avatar ? asset('storage/'.$this->avatar) : null;
    }

    /**
     * Get user's initials for avatar
     */
    public function getInitialsAttribute(): string
    {
        $names = explode(' ', $this->name);
        $initials = '';
        foreach ($names as $name) {
            $initials .= strtoupper(substr($name, 0, 1));
        }

        return $initials;
    }

    public function legalAcceptances(): HasMany
    {
        return $this->hasMany(LegalAcceptance::class);
    }

    /**
     * Trails saved in the apps. Newest is the highest pivot id.
     */
    public function favoriteTrails(): BelongsToMany
    {
        return $this->belongsToMany(Trail::class, 'favorite_trails')
            ->withPivot('id')
            ->withTimestamps();
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * True when the user currently holds an active XploreSmithers Pro entitlement,
     * from any platform (Google Play or Stripe/web). One subscription unlocks both.
     */
    public function hasActiveProEntitlement(): bool
    {
        return $this->subscriptions()
            ->whereIn('product_id', Subscription::PRO_PRODUCT_IDS)
            ->entitled()
            ->exists();
    }

    /**
     * Free trials are for new subscribers: one per account, whichever store the
     * earlier Pro subscription came from and whether or not it was ever paid.
     */
    public function isEligibleForProTrial(): bool
    {
        return ! $this->subscriptions()
            ->whereIn('product_id', Subscription::PRO_PRODUCT_IDS)
            ->exists();
    }

    /**
     * Alias kept for the Android entitlement contract (the app reads "offline").
     */
    public function hasActiveOfflineEntitlement(): bool
    {
        return $this->hasActiveProEntitlement();
    }

    /**
     * The most relevant Pro subscription for entitlement reporting:
     * the entitled one if present, otherwise the most recently updated row.
     */
    public function currentProSubscription(): ?Subscription
    {
        $pro = $this->subscriptions()
            ->whereIn('product_id', Subscription::PRO_PRODUCT_IDS);

        return (clone $pro)->entitled()->latest('updated_at')->first()
            ?? $pro->latest('updated_at')->first();
    }

    public function currentOfflineSubscription(): ?Subscription
    {
        return $this->currentProSubscription();
    }

    /**
     * Build the `offline` entitlement payload the Android app gates on.
     *
     * @return array{active: bool, productId: ?string, status: string, expiresAt: ?string, inGracePeriod: bool, trialEligible: bool}
     */
    public function offlineEntitlementPayload(): array
    {
        $subscription = $this->currentOfflineSubscription();

        if ($subscription === null) {
            return [
                'active' => false,
                'productId' => null,
                'status' => 'expired',
                'expiresAt' => null,
                'inGracePeriod' => false,
                'trialEligible' => $this->isEligibleForProTrial(),
            ];
        }

        return [
            'active' => $subscription->isEntitled(),
            'productId' => $subscription->product_id,
            'status' => $subscription->status,
            'expiresAt' => $subscription->expires_at?->toIso8601ZuluString(),
            'inGracePeriod' => $subscription->status === 'in_grace_period',
            'trialEligible' => $this->isEligibleForProTrial(),
        ];
    }

    /**
     * Scope to accounts using Apple's "Hide My Email" address. Admin reports leave
     * these out by default at the owner's request; they can include real customers.
     */
    public function scopeApplePrivateEmail(Builder $query): Builder
    {
        return $query->whereLike('users.email', '%@privaterelay.appleid.com');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(UserActivityLog::class);
    }

    public function trailVisits(): HasMany
    {
        return $this->hasMany(TrailVisit::class);
    }

    /**
     * How the account signs in, for admin reports.
     */
    public function signUpMethodLabel(): string
    {
        return match (true) {
            filled($this->apple_id) && filled($this->google_id) => 'Apple and Google',
            filled($this->apple_id) => 'Apple',
            filled($this->google_id) => 'Google',
            default => 'Email',
        };
    }

    public function emailLogs(): MorphMany
    {
        return $this->morphMany(EmailLog::class, 'notifiable');
    }

    /**
     * The subscription admin lists show: the one giving Pro now, otherwise the
     * latest. Uses the loaded relation so lists run no query per user.
     */
    public function reportSubscription(): ?Subscription
    {
        $newestFirst = $this->subscriptions->sortByDesc('updated_at');

        return $newestFirst->first(fn (Subscription $subscription): bool => $subscription->isEntitled())
            ?? $newestFirst->first();
    }

    public function planLabel(): string
    {
        $subscription = $this->reportSubscription();

        return match (true) {
            $subscription === null => 'Free',
            ! $subscription->isEntitled() => 'Past subscriber',
            $subscription->is_trial => $subscription->productLabel().' (trial)',
            default => $subscription->productLabel(),
        };
    }
}
