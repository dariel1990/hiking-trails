<?php

namespace App\Listeners;

use App\Http\Middleware\AuthenticateAppUser;
use App\Models\User;
use App\Services\UserActivityLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Auth;

/**
 * Website and admin sign-ins. The apps sign in with API tokens, which fire none of
 * these events; the API AuthController logs those itself.
 */
class LogUserAuthActivity
{
    public function __construct(private readonly UserActivityLogger $logger) {}

    public function handleLogin(Login $event): void
    {
        // An app opening a website page is not a new sign-in.
        if (! $event->user instanceof User || request()->hasHeader(AuthenticateAppUser::HEADER)) {
            return;
        }

        $this->logger->record(match (true) {
            $event->user->is_active === false => 'sign_in_blocked',
            Auth::guard($event->guard)->viaRemember() => 'returned',
            default => 'signed_in',
        }, $event->user);
    }

    /**
     * Only attempts on real accounts are kept, so bots guessing addresses cannot
     * fill the log.
     */
    public function handleFailed(Failed $event): void
    {
        if ($event->user instanceof User) {
            $this->logger->record('sign_in_failed', $event->user);
        }
    }

    public function handleLogout(Logout $event): void
    {
        // A suspended account is signed straight back out; that is already logged.
        if ($event->user instanceof User && $event->user->is_active !== false) {
            $this->logger->record('signed_out', $event->user);
        }
    }
}
