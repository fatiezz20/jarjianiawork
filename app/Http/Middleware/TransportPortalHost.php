<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TransportPortalHost
{
    public function handle(Request $request, Closure $next): Response
    {
        $portalHost = parse_url((string) config('services.transport.portal_url'), PHP_URL_HOST);
        $isPortalHost = is_string($portalHost) && strcasecmp($request->getHost(), $portalHost) === 0;
        $isPortalPath = $request->is('devis-transport/*');

        abort_if($isPortalHost !== $isPortalPath, 404);

        if (! $isPortalPath) {
            return $next($request);
        }

        $nonce = bin2hex(random_bytes(16));
        $request->attributes->set('transportNonce', $nonce);

        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Content-Security-Policy', "default-src 'none'; script-src 'nonce-{$nonce}'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");

        return $response;
    }
}
