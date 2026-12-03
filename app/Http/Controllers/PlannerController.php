<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\PlannerPdfService;
use App\Http\Requests\ExportPlannerRequest;
use App\Models\PlannerTheme;
use App\Services\HolidayPresetService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

final class PlannerController extends Controller
{
    public function __construct(
        private readonly PlannerPdfService $pdfService,
        private readonly HolidayPresetService $holidayPresetService,
    ) {}

    public function index(): View
    {
        /**
         * Cache only primitive arrays. Laravel 13 disallows unserializing arbitrary
         * classes by default, so caching an Eloquent collection can leave an
         * incomplete object when an older cache entry is read after deployment.
         * The v3 key also deliberately bypasses any stale v2 serialized value.
         *
         * @var list<array{slug: string, name: string, description: ?string, preview_badge_color: string, css_variables: array<string, mixed>}> $themes
         */
        $themes = Cache::remember('planner:themes:v3', now()->addHour(), static fn (): array => PlannerTheme::query()
            ->active()
            ->orderBy('id')
            ->get([
                'slug', 'name', 'description', 'preview_badge_color', 'css_variables',
            ])
            ->map(static fn (PlannerTheme $theme): array => [
                'slug' => (string) $theme->slug,
                'name' => (string) $theme->name,
                'description' => $theme->description !== null ? (string) $theme->description : null,
                'preview_badge_color' => (string) $theme->preview_badge_color,
                'css_variables' => is_array($theme->css_variables) ? $theme->css_variables : [],
            ])
            ->values()
            ->all());

        return view('planner.index', [
            'themes' => $themes,
            'holidayPresets' => $this->holidayPresetService->catalog(),
        ]);
    }

    public function export(ExportPlannerRequest $request): Response
    {
        return $this->pdfService->download($request->validated());
    }
}
