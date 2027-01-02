<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\AppleSignInRequest;
use App\Http\Requests\Api\GoogleSignInRequest;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Requests\Api\RegisterRequest;
use App\Http\Requests\Api\UpdatePasswordRequest;
use App\Http\Requests\Api\UpdateProfileRequest;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\LegalAcceptance;
use App\Models\User;
use App\Notifications\AccountDeletedNotification;
use App\Notifications\PasswordChangedNotification;
use App\Notifications\WelcomeNotification;
use App\Services\AppleIdTokenVerifier;
use App\Services\LegalDocumentService;
use App\Services\UserActivityLogger;
use Google\Client as GoogleClient;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class AuthController extends Controller
{
    public function register(RegisterRequest $request, LegalDocumentService $legalDocuments): JsonResponse
    {
        if ($conflict = $this->legalDocumentsConflict($request, $legalDocuments)) {
            return $conflict;
        }

        $firstName = $request->string('first_name')->value();
        $lastName = $request->string('last_name')->value();

        $user = User::create([
            'name' => trim("{$firstName} {$lastName}"),
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $request->string('email')->value(),
            'password' => $request->string('password')->value(),
        ]);

        $this->recordAcceptedLegalDocuments($user, $request, $legalDocuments);

        try {
            $user->notify(new WelcomeNotification);
        } catch (Throwable $e) {
            report($e);
        }

        // The Android app has no verification UX, so the email is sent but
        // API access is not gated on verification.
        try {
            $user->sendEmailVerificationNotification();
        } catch (Throwable $e) {
            report($e);
        }

        return response()->json([
            'token' => $this->issueToken($user, $request),
            'user' => $this->userPayload($user),
        ], Response::HTTP_CREATED);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->string('email')->value())->first();

        if (! $user || ! Hash::check($request->string('password')->value(), $user->password)) {
            if ($user) {
                app(UserActivityLogger::class)->record('sign_in_failed', $user, ['device' => $this->deviceName($request)]);
            }

            return response()->json(['message' => 'Invalid credentials'], Response::HTTP_UNAUTHORIZED);
        }

        if (! $user->is_active) {
            app(UserActivityLogger::class)->record('sign_in_blocked', $user, ['device' => $this->deviceName($request)]);

            return response()->json(['message' => 'This account has been deactivated'], Response::HTTP_FORBIDDEN);
        }

        return response()->json([
            'token' => $this->issueToken($user, $request),
            'user' => $this->userPayload($user),
        ]);
    }

    public function googleSignIn(GoogleSignInRequest $request, LegalDocumentService $legalDocuments): JsonResponse
    {
        if ($conflict = $this->legalDocumentsConflict($request, $legalDocuments)) {
            return $conflict;
        }

        $client = app(GoogleClient::class);
        $client->setClientId(config('services.google.web_client_id'));
        $payload = $client->verifyIdToken($request->string('id_token')->value());

        if ($payload === false || empty($payload['email']) || ! ($payload['email_verified'] ?? false)) {
            return response()->json(['message' => 'Invalid Google token'], Response::HTTP_UNAUTHORIZED);
        }

        $existing = User::where('email', $payload['email'])->first();

        if ($existing && ! $existing->is_active) {
            return response()->json(['message' => 'This account has been deactivated'], Response::HTTP_FORBIDDEN);
        }

        $user = User::updateOrCreate(
            ['email' => $payload['email']],
            [
                'name' => $payload['name'] ?? $payload['email'],
                'google_id' => $payload['sub'],
            ]
        );

        // A verified Google sign-in proves ownership of the address, even for
        // accounts that registered earlier and never verified.
        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        if ($user->wasRecentlyCreated) {
            try {
                $user->notify(new WelcomeNotification(provider: 'google'));
            } catch (Throwable $e) {
                report($e);
            }
        }

        $this->recordAcceptedLegalDocuments($user, $request, $legalDocuments);

        return response()->json([
            'token' => $this->issueToken($user, $request),
            'user' => $this->userPayload($user),
        ]);
    }

    public function appleSignIn(AppleSignInRequest $request, LegalDocumentService $legalDocuments): JsonResponse
    {
        if ($conflict = $this->legalDocumentsConflict($request, $legalDocuments)) {
            return $conflict;
        }

        $claims = app(AppleIdTokenVerifier::class)->verify($request->string('id_token')->value());

        if ($claims === null || empty($claims['sub'])) {
            return response()->json(['message' => 'Invalid Apple token'], Response::HTTP_UNAUTHORIZED);
        }

        // Apple only sends email (and the client-side name) on the FIRST
        // authorization, so repeat sign-ins must match by the stable `sub`.
        $email = $claims['email'] ?? null;
        $user = User::where('apple_id', $claims['sub'])->first()
            ?? ($email ? User::where('email', $email)->first() : null);

        if ($user && ! $user->is_active) {
            return response()->json(['message' => 'This account has been deactivated'], Response::HTTP_FORBIDDEN);
        }

        if ($user) {
            $user->forceFill(['apple_id' => $claims['sub']])->save();
        } else {
            if (empty($email)) {
                return response()->json([
                    'message' => 'Apple did not provide an email address. In Settings > Apple ID > Sign-In & Security > Sign in with Apple, remove XploreSmithers and try again.',
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            $user = User::create([
                'name' => $request->string('name')->value() ?: $email,
                'email' => $email,
                'apple_id' => $claims['sub'],
            ]);
        }

        // A verified Apple sign-in proves ownership of the address (including
        // private-relay addresses), even for accounts that registered earlier
        // and never verified.
        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        if ($user->wasRecentlyCreated) {
            try {
                $user->notify(new WelcomeNotification(provider: 'apple'));
            } catch (Throwable $e) {
                report($e);
            }
        }

        $this->recordAcceptedLegalDocuments($user, $request, $legalDocuments);

        return response()->json([
            'token' => $this->issueToken($user, $request),
            'user' => $this->userPayload($user),
        ]);
    }

    /**
     * A conflict response when the submitted acceptance is for outdated documents.
     * Older app builds send no acceptance at all, which is not a conflict.
     */
    private function legalDocumentsConflict(FormRequest $request, LegalDocumentService $legalDocuments): ?JsonResponse
    {
        $acceptedVersionIds = $request->validated('accepted_versions');
        $currentVersions = $legalDocuments->currentVersions();

        if ($acceptedVersionIds === null || $legalDocuments->matchesVersions($acceptedVersionIds, $currentVersions)) {
            return null;
        }

        return response()->json([
            'message' => 'The legal documents have changed.',
            'documents' => $legalDocuments->reviewPayload($currentVersions),
        ], Response::HTTP_CONFLICT);
    }

    private function recordAcceptedLegalDocuments(User $user, FormRequest $request, LegalDocumentService $legalDocuments): void
    {
        if ($request->validated('accepted_versions') !== null) {
            $legalDocuments->recordAcceptance($user, $legalDocuments->currentVersions(), $request, LegalAcceptance::SOURCE_API);
        }
    }

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        Password::sendResetLink($request->only('email'));

        return response()->json([
            'message' => 'If an account exists for that email, a password reset link has been sent.',
        ]);
    }

    public function logout(Request $request): Response
    {
        $token = $request->user()->currentAccessToken();
        $token->delete();

        app(UserActivityLogger::class)->record('signed_out', $request->user(), ['device' => $token->name]);

        return response()->noContent();
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json($this->userPayload($request->user()));
    }

    /**
     * The mobile apps send a single `name` field, so split it to keep the
     * website's first and last name in step. A name that already matches keeps
     * its split, such as "Mary Ann" and "Cruz".
     */
    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $name = $request->string('name')->trim()->value();

        if ($name !== trim("{$user->first_name} {$user->last_name}")) {
            $nameParts = preg_split('/\s+/', $name, 2);
            $user->first_name = $nameParts[0];
            $user->last_name = $nameParts[1] ?? '';
        }

        $user->name = $name;
        $user->save();

        return response()->json($this->userPayload($user));
    }

    public function updateAvatar(Request $request): JsonResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user = $request->user();

        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }

        $user->avatar = $request->file('avatar')->store('avatars', 'public');
        $user->save();

        return response()->json($this->userPayload($user));
    }

    public function updatePassword(UpdatePasswordRequest $request): Response|JsonResponse
    {
        $user = $request->user();

        if (blank($user->password)) {
            return response()->json(
                ['message' => 'This account signs in with Google or Apple, so it has no password to change.'],
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        if (! Hash::check($request->string('current_password')->value(), $user->password)) {
            return response()->json(['message' => 'Current password is incorrect'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $user->password = $request->string('password')->value();
        $user->save();

        try {
            $user->notify(new PasswordChangedNotification);
        } catch (Throwable $e) {
            report($e);
        }

        return response()->noContent();
    }

    public function deleteAccount(Request $request): Response
    {
        $user = $request->user();
        $email = $user->email;
        $name = $user->name;

        $user->tokens()->delete();
        $user->delete();

        try {
            Notification::route('mail', $email)->notify(new AccountDeletedNotification($name));
        } catch (Throwable $e) {
            report($e);
        }

        return response()->noContent();
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json(['message' => __($status)], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->sendPasswordChangedAlert($request->string('email')->value());

        return response()->json(['message' => __($status)]);
    }

    private function sendPasswordChangedAlert(string $email): void
    {
        $user = User::where('email', $email)->first();

        if ($user === null) {
            return;
        }

        try {
            $user->notify(new PasswordChangedNotification);
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function issueToken(User $user, Request $request): string
    {
        $deviceName = $this->deviceName($request);

        app(UserActivityLogger::class)->record('signed_in', $user, ['device' => $deviceName]);

        return $user->createToken($deviceName)->plainTextToken;
    }

    private function deviceName(Request $request): string
    {
        return trim((string) $request->input('device_name')) ?: 'android';
    }

    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'avatar_url' => $user->avatar_url,
            'has_password' => filled($user->password),
        ];
    }
}
