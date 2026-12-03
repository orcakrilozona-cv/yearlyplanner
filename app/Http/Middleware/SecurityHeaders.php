<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SecurityHeaders
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy());

        if ($request->isSecure() && app()->isProduction()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    private function contentSecurityPolicy(): string
    {
        $isLocal = app()->isLocal();
        $viteSources = $isLocal ? ' http://127.0.0.1:5173 http://localhost:5173 ws://127.0.0.1:5173 ws://localhost:5173' : '';
        $cloudflareScriptSources = ' https://static.cloudflareinsights.com';
        $cloudflareConnectSources = ' https://cloudflareinsights.com https://*.cloudflareinsights.com';
        $inlineScripts = $isLocal ? " 'unsafe-inline'" : '';

        return implode('; ', [
            "default-src 'self'",
            "base-uri 'self'",
            'connect-src \'self\''.$viteSources.$cloudflareConnectSources,
            "font-src 'self' https://fonts.bunny.net",
            "frame-ancestors 'none'",
            "img-src 'self' data:",
            "object-src 'none'",
            "script-src 'self' 'unsafe-eval'".$inlineScripts.$viteSources.$cloudflareScriptSources,
            "style-src 'self' 'unsafe-inline' https://fonts.bunny.net".$viteSources,
        ]);
    }
}
