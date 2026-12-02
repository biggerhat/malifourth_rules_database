<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // One nonce per request; the Blade layout, Vite and Ziggy all emit it on their inline/script tags.
        $nonce = Str::random(40);
        Vite::useCspNonce($nonce);
        $request->attributes->set('csp-nonce', $nonce);

        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        // The API docs (Scramble/Stoplight) and Telescope load their own scripts/CDN assets and are not
        // public pages, so they are excluded from the policy.
        if ($request->is('docs/*', 'docs', 'telescope', 'telescope/*')) {
            return $response;
        }

        // Report-only by default: violations show in the browser console without breaking pages.
        // Set CSP_ENFORCE=true (config/security.php) once a clean run is confirmed in production.
        $header = config('security.csp_enforce') ? 'Content-Security-Policy' : 'Content-Security-Policy-Report-Only';

        $response->headers->set($header, implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'",
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: https:",
            "font-src 'self' data:",
            "connect-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "frame-ancestors 'self'",
            "form-action 'self'",
        ]));

        return $response;
    }
}
