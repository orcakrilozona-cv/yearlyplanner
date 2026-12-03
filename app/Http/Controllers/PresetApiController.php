<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\HolidayPresetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PresetApiController extends Controller
{
    public function __construct(private readonly HolidayPresetService $presetService) {}

    public function holidays(Request $request, string $code, ?int $year = null): JsonResponse
    {
        $resolvedYear = $year ?? $request->integer('year', now()->year);
        $preset = $this->presetService->forApi($code, $resolvedYear);

        return response()->json($preset, headers: [
            'Cache-Control' => 'public, max-age=3600, s-maxage=3600',
        ]);
    }
}
