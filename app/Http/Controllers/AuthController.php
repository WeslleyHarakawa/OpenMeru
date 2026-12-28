<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsureTwoFactor;
use App\Mail\Outbox;
use App\Support\TwoFactor;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class AuthController extends Controller
{
    public const MAX_LOGIN_ATTEMPTS = 8;

    public const LOGIN_LOCK_SECONDS = 900;

    public function showLogin(Request $request): View|RedirectResponse
    {
        return $request->user() ? redirect()->route('login') : view('auth.login');
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        $credentials['email'] = mb_strtolower(trim($credentials['email']));

        // Locked per mailbox, not only per IP: the IP can be spoofed or rotated, the target account cannot.
        $lockKey = 'login:'.sha1($credentials['email']);
        if (RateLimiter::tooManyAttempts($lockKey, self::MAX_LOGIN_ATTEMPTS)) {
            return response()->json(['message' => 'throttled'], 429);
        }

        if (! Auth::attempt($credentials + ['is_active' => true], $request->boolean('remember'))) {
            RateLimiter::hit($lockKey, self::LOGIN_LOCK_SECONDS);

            return response()->json(['message' => 'invalid'], 422);
        }

        RateLimiter::clear($lockKey);
        $request->session()->regenerate();
        $request->session()->forget([EnsureTwoFactor::SESSION_KEY, 'impersonator']);
        $request->user()->forceFill(['last_login_at' => now()])->save();

        if (TwoFactor::enabled($request->user())) {
            if (in_array($request->input('next'), \App\Http\Middleware\AdminArea::areas(), true)) {
                $request->session()->put('url.intended', url($request->input('next')));
            }

            return response()->json(['redirect' => route('two-factor.challenge')]);
        }

        if (in_array($request->input('next'), \App\Http\Middleware\AdminArea::areas(), true)) {
            return response()->json(['redirect' => url($request->input('next'))]);
        }

        return response()->json(['redirect' => redirect()->intended(route('login'))->getTargetUrl()]);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if (in_array($request->input('next'), \App\Http\Middleware\AdminArea::areas(), true)) {
            return redirect($request->input('next'));
        }

        return match ($request->input('next')) {
            '/' => redirect()->away(\App\Http\Middleware\SourceHosts::home()),
            default => redirect()->route('login'),
        };
    }

    public function showForgot(): View
    {
        return view('auth.forgot');
    }

    public function sendReset(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        $user = User::where('email', mb_strtolower(trim($data['email'])))->where('is_active', true)->first();

        // Same answer either way, so the form does not reveal which accounts exist.
        if ($user && $user->recovery_email && Outbox::configured()) {
            try {
                Outbox::applyToLaravel();
                Password::sendResetLink(['email' => $user->email]);
            } catch (Throwable $e) {
                report($e);
            }
        }

        return response()->json(['ok' => true]);
    }

    public function showReset(Request $request, string $token): View
    {
        return view('auth.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            // Whoever knew the old password must not stay signed in, nor keep an API token.
            $user->apiTokens()->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            event(new PasswordReset($user));
        });

        return $status === Password::PASSWORD_RESET
            ? response()->json(['redirect' => route('login')])
            : response()->json(['message' => 'invalid'], 422);
    }
}
