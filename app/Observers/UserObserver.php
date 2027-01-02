<?php

namespace App\Observers;

use App\Models\User;
use App\Models\UserActivityLog;
use App\Services\SubscriptionHistoryRecorder;
use App\Services\UserActivityLogger;
use Illuminate\Support\Facades\Hash;
use Throwable;

class UserObserver
{
    private const PROFILE_FIELDS = ['name', 'first_name', 'last_name', 'phone', 'bio'];

    public function __construct(
        private readonly UserActivityLogger $logger,
        private readonly SubscriptionHistoryRecorder $historyRecorder,
    ) {}

    public function created(User $user): void
    {
        $this->logger->record('registered', $user, actorId: $this->logger->actorFor($user));
    }

    public function updated(User $user): void
    {
        $actorId = $this->logger->actorFor($user);

        if ($user->wasChanged('email')) {
            $this->logger->record('email_changed', $user, [
                'from' => $user->getOriginal('email'),
                'to' => $user->email,
            ], $actorId);
        }

        if ($user->wasChanged('email_verified_at') && $user->email_verified_at !== null) {
            $this->logger->record('email_verified', $user, actorId: $actorId);
        }

        if ($user->wasChanged('password') && ! $this->isAutomaticRehash($user)) {
            $this->logger->record('password_changed', $user, actorId: $actorId);
        }

        if ($user->wasChanged('is_admin')) {
            $this->logger->record('role_changed', $user, ['role' => $user->is_admin ? 'admin' : 'member'], $actorId);
        }

        if ($user->wasChanged('is_active')) {
            $this->logger->record($user->is_active ? 'reactivated' : 'deactivated', $user, actorId: $actorId);
        }

        $profileFields = array_values(array_filter(self::PROFILE_FIELDS, fn (string $field): bool => $user->wasChanged($field)));

        if ($profileFields !== []) {
            $this->logger->record('profile_updated', $user, ['fields' => $profileFields], $actorId);
        }
    }

    /**
     * Runs before the delete, while the subscriptions the database is about to
     * remove with the account can still be read.
     */
    public function deleting(User $user): void
    {
        foreach ($user->subscriptions()->get() as $subscription) {
            $this->historyRecorder->record('account_deleted', $subscription, anonymous: true);
        }

        try {
            UserActivityLog::query()->where('user_id', $user->id)->update([
                'details' => null,
                'ip_address' => null,
                'user_agent' => null,
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    public function deleted(User $user): void
    {
        $actorId = $this->logger->actorFor($user);

        try {
            UserActivityLog::create([
                'actor_id' => $actorId,
                'event' => 'account_deleted',
                'channel' => $this->logger->channel(),
                'details' => ['account' => $user->id],
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * Laravel re-saves an old password hash at sign-in when the hashing cost has
     * gone up. Nobody changed their password, so it is not logged as a change.
     */
    private function isAutomaticRehash(User $user): bool
    {
        $previous = $user->getRawOriginal('password');

        return filled($previous)
            && auth()->id() === null
            && ! $user->wasChanged('remember_token')
            && Hash::needsRehash($previous);
    }
}
