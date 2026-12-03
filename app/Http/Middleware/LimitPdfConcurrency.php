<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Cache\Limiters\LimiterTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

final class LimitPdfConcurrency
{
    /**
     * Keep synchronous PDF rendering bounded across workers when the configured
     * cache store supports distributed locks.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $cache = Cache::store();
        $maxConcurrentExports = max(1, (int) config('planner.export.max_concurrent_renders', 2));
        $lockSeconds = max(30, (int) config('planner.export.lock_seconds', 120));

        if (! method_exists($cache, 'funnel')) {
            return $next($request);
        }

        try {
            return $cache->funnel('planner-pdf-rendering')
                ->limit($maxConcurrentExports)
                ->releaseAfter($lockSeconds)
                ->block(0)
                ->then(
                    fn (): Response => $next($request),
                    static fn (LimiterTimeoutException $exception): Response => response()->json([
                        'message' => 'PDF export capacity is temporarily busy. Please try again shortly.',
                    ], 503, [
                        'Retry-After' => '5',
                    ]),
                );
        } catch (\BadMethodCallException) {
            return $next($request);
        }
    }
}
