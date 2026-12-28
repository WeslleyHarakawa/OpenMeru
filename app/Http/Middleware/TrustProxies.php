<?php

namespace App\Http\Middleware;

use Symfony\Component\HttpFoundation\IpUtils;

/**
 * X-Forwarded-For says who the visitor is only when a proxy wrote it: one on this
 * server or its network, or Cloudflare. Sent straight by a visitor it is ignored,
 * so nobody picks the address the sign-up and form limits count.
 */
class TrustProxies extends \Illuminate\Http\Middleware\TrustProxies
{
    /** Private networks, then https://www.cloudflare.com/ips/ */
    private const PROXIES = [
        '127.0.0.0/8', '10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16', '::1', 'fc00::/7',
        '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18', '108.162.192.0/18',
        '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13',
        '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32',
    ];

    public static function isProxy(string $address): bool
    {
        return $address !== '' && IpUtils::checkIp($address, self::PROXIES);
    }

    /** An address of this install: APP_URL's host, the mail domain or one of its subdomains. */
    public static function ownHost(string $host): bool
    {
        $host = mb_strtolower(preg_replace('/:\d+$/', '', trim($host)));
        $domain = mb_strtolower((string) config('inbound.domain'));
        $app = mb_strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));

        return $host !== '' && ($host === $app || $host === $domain || ($domain !== '' && str_ends_with($host, '.'.$domain)));
    }

    protected function getTrustedHeaderNames()
    {
        // A forwarded host or folder ends up inside links (password reset): only our own names are believed.
        $headers = parent::getTrustedHeaderNames() & ~\Illuminate\Http\Request::HEADER_X_FORWARDED_PREFIX;
        $forwarded = trim(explode(',', (string) request()->server('HTTP_X_FORWARDED_HOST'))[0]);
        if ($forwarded !== '' && ! self::ownHost($forwarded)) {
            $headers &= ~\Illuminate\Http\Request::HEADER_X_FORWARDED_HOST;
        }

        return self::isProxy((string) request()->server('REMOTE_ADDR'))
            ? $headers
            : $headers & ~\Illuminate\Http\Request::HEADER_X_FORWARDED_FOR;
    }
}
