<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken as Base;
use Illuminate\Http\Request;

/** The framework's CSRF check, skipped for requests signed in with an API token (no cookies, no form). */
class ValidateCsrfToken extends Base
{
    public function handle($request, Closure $next)
    {
        if ($request instanceof Request && $request->attributes->has(AuthenticateApiToken::ATTRIBUTE)) {
            return $next($request);
        }

        return parent::handle($request, $next);
    }
}
