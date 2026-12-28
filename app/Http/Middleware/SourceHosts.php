<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * openmeru.com only: the site lives on the domain itself, the real mailboxes (and their admin) on
 * mail.<domain>. Only pages a person opens are moved; APIs, hooks
 * and forms stay where they are asked for.
 */
class SourceHosts
{
    /** Paths that stay on the bare domain, added by this server's own additions. */
    public static array $apexPaths = [];

    /** Webmail paths that mean something else on the bare domain and so stay there. */
    public static array $apexKeeps = [];

    /** Pages of the real webmail: opened on the bare domain, they move to mail.<domain>. */
    private const WEBMAIL = ['mail', 'forgot', 'reset/*', 'signup', 'settings', 'admin', 'admin/*'];

    public function handle(Request $request, Closure $next): Response
    {
        $domain = (string) config('inbound.domain');
        if (! config('updates.source') || ! in_array($request->method(), ['GET', 'HEAD'], true) || $request->expectsJson()) {
            return $next($request);
        }

        $to = match ($request->getHost()) {
            $domain => match (true) {
                self::$apexKeeps !== [] && $request->is(...self::$apexKeeps) => null,
                $request->is(...self::WEBMAIL) => 'mail.'.$domain,
                default => null,
            },
            'mail.'.$domain => match (true) {
                self::$apexPaths !== [] && $request->is(...self::$apexPaths) => $domain,
                default => null,
            },
            default => null,
        };
        if ($to !== null) {
            // The webmail is the root of mail.: go straight there.
            $uri = $to === 'mail.'.$domain && $request->is('mail') ? self::rootWithQuery($request) : $request->getRequestUri();

            return redirect()->away('https://'.$to.$uri);
        }

        // On mail. the webmail is the root itself: /mail only leads there.
        if (self::onOwnHost()) {
            if ($request->is('mail')) {
                return redirect()->away('https://'.$request->getHost().self::rootWithQuery($request));
            }
        }

        return $next($request);
    }

    private static function rootWithQuery(Request $request): string
    {
        $query = $request->getQueryString();

        return $query ? '/?'.$query : '/';
    }

    /** Subdomains a server's own additions (private/) also serve the webmail on. */
    public static array $moreHosts = [];

    /** Whether this request is on one of the webmail's own subdomains of openmeru.com. */
    public static function onOwnHost(): bool
    {
        $domain = (string) config('inbound.domain');
        $hosts = array_map(fn (string $sub) => $sub.'.'.$domain, ['mail', ...self::$moreHosts]);

        return config('updates.source') && in_array(request()->getHost(), $hosts, true);
    }

    /** The project site, also from a subdomain where "/" is the webmail. */
    public static function home(): string
    {
        return self::onOwnHost() ? 'https://'.config('inbound.domain').'/' : url('/');
    }
}
