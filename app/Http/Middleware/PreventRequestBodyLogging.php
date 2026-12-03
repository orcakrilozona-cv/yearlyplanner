<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\ParameterBag;
use Symfony\Component\HttpFoundation\Response;

final class PreventRequestBodyLogging
{
    /**
     * Keep export input available for validation/rendering, then clear it from
     * the request object before Laravel can retain it for later context.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        try {
            return $next($request);
        } finally {
            $request->request->replace([]);
            $request->setJson(new ParameterBag);
        }
    }
}
