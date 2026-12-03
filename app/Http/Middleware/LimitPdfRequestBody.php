<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class LimitPdfRequestBody
{
    /**
     * Reject oversized planner export bodies before validation or PDF rendering.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $contentLength = $request->server('CONTENT_LENGTH');

        $maxBytes = max(1, (int) config('planner.export.max_payload_bytes', 2_097_152));

        if (is_numeric($contentLength) && (int) $contentLength > $maxBytes) {
            return response()->json([
                'message' => 'The planner export payload is too large.',
            ], 413);
        }

        return $next($request);
    }
}
