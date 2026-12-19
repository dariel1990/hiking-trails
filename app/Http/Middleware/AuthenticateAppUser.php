<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs app users in on the website pages the apps show in their WebView.
 *
 * The apps send their API token when they open a page; it starts a normal web
 * session that lasts only as long as the token does, so signing out of the app
 * (or deactivating the account) also ends it. Browser sign-ins are untouched.
 */
class AuthenticateAppUser
{
    public const HEADER = 'X-App-User-Token';

    /** Session key that marks a session as started by an app token. */
    public const SESSION_KEY = 'app_token_id';

    public function handle(Request $request, Closure $next): Response
    {
        $plainToken = $request->isMethod('GET') ? (string) $request->header(self::HEADER) : '';

        if ($plainToken !== '') {
            $this->syncSession($request, PersonalAccessToken::findToken($plainToken));
        } elseif ($request->session()->has(self::SESSION_KEY)) {
            $this->syncSession($request, PersonalAccessToken::find($request->session()->get(self::SESSION_KEY)));
        }

        return $next($request);
    }

    /**
     * Whether this session came from an app token rather than a website sign-in.
     */
    public static function isAppSession(Request $request): bool
    {
        return $request->hasSession() && $request->session()->has(self::SESSION_KEY);
    }

    private function syncSession(Request $request, ?PersonalAccessToken $token): void
    {
        $user = $token?->tokenable;

        if (! $user instanceof User || ! $user->is_active) {
            $this->endAppSession($request);

            return;
        }

        // Signing in again would change the CSRF token under pages already open.
        if (Auth::id() !== $user->id) {
            Auth::login($user);
        }

        $request->session()->put(self::SESSION_KEY, $token->id);
    }

    private function endAppSession(Request $request): void
    {
        if (! self::isAppSession($request)) {
            return;
        }

        // Not logout(): that would also end the user's remembered browsers.
        Auth::logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
