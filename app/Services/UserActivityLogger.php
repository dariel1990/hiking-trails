<?php

namespace App\Services;

use App\Http\Middleware\AuthenticateAppUser;
use App\Models\User;
use App\Models\UserActivityLog;
use Illuminate\Support\Str;
use Throwable;

class UserActivityLogger
{
    /**
     * Record an account event. A logging problem is reported but never thrown, so
     * it cannot stop someone signing in or changing their account.
     *
     * @param  array<string, mixed>|null  $details
     */
    public function record(string $event, ?User $user, ?array $details = null, ?int $actorId = null): void
    {
        try {
            $channel = $this->channel();
            $userAgent = $channel === 'system' ? null : request()->userAgent();

            UserActivityLog::create([
                'user_id' => $user?->id,
                'actor_id' => $actorId,
                'event' => $event,
                'channel' => $channel,
                'details' => $details,
                'ip_address' => $channel === 'system' ? null : request()->ip(),
                'user_agent' => $userAgent === null ? null : Str::limit($userAgent, 512, ''),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * The signed-in person's id when they are changing somebody else's account.
     */
    public function actorFor(User $user): ?int
    {
        $actorId = auth()->id();

        return $actorId !== null && (int) $actorId !== $user->id ? (int) $actorId : null;
    }

    public function channel(): string
    {
        return match (true) {
            app()->runningInConsole() && ! app()->runningUnitTests() => 'system',
            request()->is('api/*') => 'app',
            request()->is('admin', 'admin/*') => 'admin',
            AuthenticateAppUser::isAppSession(request()) => 'app',
            default => 'web',
        };
    }
}
