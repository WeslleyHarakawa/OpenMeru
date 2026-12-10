<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * "Authorization: Bearer omk_…" signs the request in as the token's mailbox, for
 * the mailbox API only. Nothing is written to the session, no CSRF token is needed,
 * and the token cannot touch the account itself (password, 2FA, deletion, tokens).
 */
class AuthenticateApiToken
{
    public const ATTRIBUTE = 'api_token';

    /** Paths a token may use. Everything else answers 403 "token_scope". */
    private const SCOPE = ['api/me', 'api/messages', 'api/messages/*', 'api/send', 'api/drafts', 'api/schedule', 'api/translate', 'api/ai', 'api/notifications', 'attachments/*', 'img'];

    public function handle(Request $request, Closure $next): Response
    {
        $plain = $request->bearerToken();
        if ($plain === null || $plain === '') {
            return $next($request);
        }

        $token = ApiToken::findByPlain($plain);
        if (! $token || ! $token->user || ! $token->user->is_active || $token->user->is_demo) {
            return response()->json(['message' => 'invalid_token'], 401);
        }
        if (! $request->is(...self::SCOPE)) {
            return response()->json(['message' => 'token_scope', 'detail' => 'This token can read and send mail; account settings are only for the signed-in owner.'], 403);
        }
        $key = 'api-token:'.$token->id;
        if (RateLimiter::tooManyAttempts($key, 120)) {
            return response()->json(['message' => 'rate_limited', 'retry_after' => RateLimiter::availableIn($key)], 429);
        }
        RateLimiter::hit($key, 60);

        Auth::setUser($token->user);
        $request->attributes->set(self::ATTRIBUTE, $token);
        if (! $token->last_used_at || $token->last_used_at->lt(now()->subMinute())) {
            $token->forceFill(['last_used_at' => now()])->save();
        }

        return $next($request);
    }
}
