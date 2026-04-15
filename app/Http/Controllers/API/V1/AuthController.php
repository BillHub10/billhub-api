<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Requests\API\V1\Auth\RegisterRequest;
use App\Http\Requests\API\V1\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\API\V1\AuthenticationLogResource;
use App\Http\Resources\API\V1\User\UserResource;
use App\Models\Invitation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\FailedTwoFactorLoginResponse;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Events\RecoveryCodeReplaced;
use Laravel\Fortify\Http\Requests\TwoFactorLoginRequest;

class AuthController
{
    /**
     * Logs in.
     *
     * @param LoginRequest $request
     * @return LoginResponse|UserResource
     */
    public function login(LoginRequest $request): LoginResponse|UserResource
    {
        // Disabled validation
        // ...
        return login_pipeline($request)->then(function ($request) {
            $auth = Auth::user();
            if (! $auth && $request->wantsJson()) {
                return app(LoginResponse::class);
            }

            //$auth->tokens()->delete();

            return (new UserResource($auth))->additional([
                'token' => $auth->createToken('pwa')->plainTextToken,
            ]);
        });
    }

    /**
     * 2FA login challenge.
     *
     * @param TwoFactorLoginRequest $request
     * @return UserResource
     */
    public function twoFactorLogin(TwoFactorLoginRequest $request): UserResource
    {
        $user = $request->challengedUser();

        if ($code = $request->validRecoveryCode()) {
            $user->replaceRecoveryCode($code);
            event(new RecoveryCodeReplaced($user, $code));
        } elseif (! $request->hasValidCode()) {
            return app(FailedTwoFactorLoginResponse::class)->toResponse($request);
        }

        $this->guard->login($user, $request->remember());

        $request->session()->regenerate();

        return new UserResource(Auth::user());
    }

    /**
     * Get current user.
     *
     * @return UserResource
     */
    public function me(): UserResource
    {
        return new UserResource(Auth::user()->load(['client.accounts']));
    }

    /**
     * Send password reset link.
     *
     * @param Request $request
     * @return JsonResponse
     * @throws ValidationException
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        // We will send the password reset link to this user. Once we have attempted
        // to send the link, we will examine the response then see the message we
        // need to show to the user. Finally, we'll send out a proper response.
        $status = Password::sendResetLink(
            $request->only('email')
        );

        if ($status != Password::RESET_LINK_SENT) {
            throw ValidationException::withMessages([
                'email' => [__($status)],
            ]);
        }

        return response()->json(['status' => __($status)]);
    }

    /**
     * Reset password.
     *
     * @param ResetPasswordRequest $request
     * @return JsonResponse
     * @throws ValidationException
     */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        // Here we will attempt to reset the user's password. If it is successful we
        // will update the password on an actual user model and persist it to the
        // database. Otherwise we will parse the error and return the response.
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user) use ($request) {
                $user->forceFill([
                    'password' => $request->password,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status != Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => [__($status)],
            ]);
        }

        return response()->json(['status' => __($status)]);
    }

    /**
     * Register user.
     *
     * @param RegisterRequest $request
     * @return UserResource
     */
    public function register(RegisterRequest $request): UserResource
    {
        $invitation = Invitation::firstWhere(['email' => $request['email']]);
        $user = User::create($request->validated());

        $user->syncRoles($invitation->role);
        $user->load(['roles']);

        $invitation->registered_at = Carbon::now();
        $invitation->save();

        event(new Registered($user));

        Auth::login($user);

        return new UserResource($user);
    }
}
