<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Admin\VerifyController;
use App\Support\Locales;
use App\Support\TwoFactor;
use Illuminate\Support\Facades\App;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * /admin keeps its own URL: a signed-out visitor gets the sign-in form right
 * there instead of a redirect, and lands back on /admin after signing in.
 */
class AdminArea
{
    /** Other areas that work like /admin, added by this server's own additions: path => title of its sign-in page. */
    public static array $more = [];

    /** @return list<string> */
    public static function areas(): array
    {
        return ['/admin', ...array_keys(self::$more)];
    }

    public function handle(Request $request, Closure $next): Response
    {
        // This runs before SetLocale (it must come before route binding): the sign-in and
        // verification pages it renders itself need the chosen language too.
        App::setLocale(Locales::detect($request));
        $user = $request->user();
        $area = '/admin';
        foreach (array_keys(self::$more) as $path) {
            if ($request->is(ltrim($path, '/'), ltrim($path, '/').'/*')) {
                $area = $path;
            }
        }
        // This runs ahead of the route's other checks: those areas exist on the source site only.
        abort_if($area !== '/admin' && ! config('updates.source'), 404);

        if (! $user || ! $user->is_active) {
            if ($request->isMethod('GET') && ! $request->expectsJson()) {
                return response()->view('auth.login', ['next' => $area, 'admin' => true])
                    ->header('Cache-Control', 'no-store, private');
            }

            return response()->json(['message' => 'unauthenticated'], 401);
        }

        if (! $user->is_admin) {
            // Someone who is not an administrator simply lands in their own inbox.
            abort_unless($request->isMethod('GET') && ! $request->expectsJson() && ! $request->bearerToken(), 403);

            return redirect()->route('login');
        }

        // The phone code comes before the e-mail code: a remembered browser has not typed it yet.
        if (TwoFactor::enabled($user) && ! $request->bearerToken() && ! $request->session()->has('impersonator')
            && $request->session()->get(EnsureTwoFactor::SESSION_KEY) !== $user->id) {
            if ($request->isMethod('GET') && ! $request->expectsJson()) {
                $request->session()->put('url.intended', $request->fullUrl());

                return redirect()->route('two-factor.challenge');
            }

            return response()->json(['message' => 'two_factor'], 403);
        }

        if (! VerifyController::verified($request)) {
            return $request->isMethod('GET') && ! $request->expectsJson()
                ? VerifyController::prompt($request)
                : response()->json(['message' => 'verification required'], 403);
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
