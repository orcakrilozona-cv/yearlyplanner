<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\PlannerPdfService as PlannerPdfServiceContract;
use App\Models\ExportMetric;
use App\Models\PlannerTheme;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Response;

final class DompdfPlannerPdfService implements PlannerPdfServiceContract
{
    public function __construct(
        private readonly PdfPlannerViewBuilder $viewBuilder,
        private readonly HolidayPresetService $holidayPresetService,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function download(array $payload): Response
    {
        $layout = (string) $payload['layout'];
        $paperSize = strtolower((string) $payload['paper_size']);
        $orientation = (string) $payload['orientation'];
        $view = 'pdf.layouts.'.$layout;
        $theme = PlannerTheme::query()->active()->where('slug', (string) $payload['theme'])->firstOrFail();
        $payload['theme_variables'] = $theme->css_variables;
        if (! empty($payload['holiday_preset'])) {
            $payload['holidays'] = $this->holidayPresetService->forExport(
                (string) $payload['holiday_preset'],
                (int) $payload['year'],
            );
        }
        $safePayload = $this->preparePayload($payload);
        $viewData = $this->viewBuilder->build($safePayload);

        $pdf = Pdf::loadView($view, $viewData)
            ->setPaper($paperSize, $orientation)
            ->setOptions([
                'defaultFont' => 'DejaVu Sans',
                'isRemoteEnabled' => false,
                'isPhpEnabled' => false,
                'isJavascriptEnabled' => false,
            ]);

        $today = CarbonImmutable::today();
        $attributes = [
            'theme_slug' => (string) $payload['theme'],
            'layout_type' => $layout,
            'paper_size' => strtoupper((string) $payload['paper_size']),
        ];

        $metric = ExportMetric::query()
            ->where($attributes)
            ->whereDate('exported_date', $today)
            ->first();

        if ($metric) {
            $metric->increment('export_count');
        } else {
            try {
                ExportMetric::query()->create([
                    ...$attributes,
                    'exported_date' => $today,
                    'export_count' => 1,
                ]);
            } catch (UniqueConstraintViolationException) {
                ExportMetric::query()
                    ->where($attributes)
                    ->whereDate('exported_date', $today)
                    ->increment('export_count');
            }
        }

        $filename = 'yearly-planner-'.(int) $payload['year'].'.pdf';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    /**
     * Strip any fields that are not rendered by the print templates.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function preparePayload(array $payload): array
    {
        return [
            'year' => (int) $payload['year'],
            'week_start' => (string) $payload['week_start'],
            'title' => (string) ($payload['title'] ?? ''),
            'subtitle' => (string) ($payload['subtitle'] ?? ''),
            'owner' => (string) ($payload['owner'] ?? ''),
            'description' => (string) ($payload['description'] ?? ''),
            'vision' => (string) ($payload['vision'] ?? ''),
            'notes' => (string) ($payload['notes'] ?? ''),
            'milestones' => (string) ($payload['milestones'] ?? ''),
            'theme' => (string) $payload['theme'],
            'holiday_preset' => (string) ($payload['holiday_preset'] ?? ''),
            'theme_variables' => is_array($payload['theme_variables'] ?? null) ? $payload['theme_variables'] : [],
            'layout' => (string) $payload['layout'],
            'paper_size' => (string) $payload['paper_size'],
            'orientation' => (string) $payload['orientation'],
            'categories' => is_array($payload['categories'] ?? null) ? $payload['categories'] : [],
            'events' => is_array($payload['events'] ?? null) ? $payload['events'] : [],
            'holidays' => is_array($payload['holidays'] ?? null) ? $payload['holidays'] : [],
        ];
    }
}
