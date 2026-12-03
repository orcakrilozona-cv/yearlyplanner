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
        return view('planner.index', [
            'themes' => Cache::remember('planner:themes:v2', now()->addHour(), static fn () => PlannerTheme::query()->active()->orderBy('id')->get([
                'slug', 'name', 'description', 'preview_badge_color', 'css_variables',
            ])
            ),
            'holidayPresets' => $this->holidayPresetService->catalog(),
        ]);
    }

    public function export(ExportPlannerRequest $request): Response
    {
        return $this->pdfService->download($request->validated());
    }
}
