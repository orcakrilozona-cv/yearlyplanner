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
        $themes = Cache::get('planner:themes:v2');
        if (! $themes || $themes->isEmpty()) {
            $themes = PlannerTheme::query()->active()->orderBy('id')->get([
                'slug', 'name', 'description', 'preview_badge_color', 'css_variables',
            ]);
            if ($themes->isNotEmpty()) {
                Cache::put('planner:themes:v2', $themes, now()->addHour());
            }
        }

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
