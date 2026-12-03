<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\PlannerPdfService;
use App\Services\DompdfPlannerPdfService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PlannerPdfService::class, DompdfPlannerPdfService::class);
    }

    public function boot(): void
    {
        RateLimiter::for('planner-export', static fn (Request $request): Limit => Limit::perMinute(5)->by('planner-export|'.($request->user()?->getAuthIdentifier() ?? $request->ip()))
            ->response(static fn (Request $request, array $headers) => response()->json([
                'message' => 'Too many PDF exports. Please try again later.',
            ], 429, $headers))
        );

        RateLimiter::for('holiday-presets', static fn (Request $request): Limit => Limit::perMinute(60)->by('holiday-presets|'.$request->ip())
        );
    }
}
