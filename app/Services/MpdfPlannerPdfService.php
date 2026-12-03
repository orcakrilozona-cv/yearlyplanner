<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\PlannerPdfService as PlannerPdfServiceContract;
use App\Models\ExportMetric;
use App\Models\PlannerTheme;
use App\Support\PlannerTranslations;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Response;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

final class MpdfPlannerPdfService implements PlannerPdfServiceContract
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
        $paperSize = strtoupper((string) $payload['paper_size']);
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
        $html = view($view, $viewData)->render();

        $tempDir = (string) config('planner.export.temp_dir', storage_path('app/private/mpdf'));
        if (! is_dir($tempDir) && ! mkdir($tempDir, 0700, true) && ! is_dir($tempDir)) {
            throw new \RuntimeException('The PDF renderer temporary directory could not be initialized.');
        }

        $resolvedTempDir = realpath($tempDir);
        if ($resolvedTempDir === false || ! is_dir($resolvedTempDir) || ! chmod($resolvedTempDir, 0700)) {
            throw new \RuntimeException('The PDF renderer temporary directory could not be secured.');
        }

        if (! is_writable($resolvedTempDir)) {
            throw new \RuntimeException('The PDF renderer temporary directory is not writable.');
        }

        $defaultConfig = (new ConfigVariables)->getDefaults();
        $defaultFontConfig = (new FontVariables)->getDefaults();
        $marginMm = round($viewData['pageBounds']['margin'] * 0.352778, 2);
        $format = $paperSize === 'LETTER' ? 'Letter' : $paperSize;
        if ($orientation === 'landscape') {
            $format .= '-L';
        }

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => $format,
            'margin_left' => $marginMm,
            'margin_right' => $marginMm,
            'margin_top' => $marginMm,
            'margin_bottom' => $marginMm,
            'margin_header' => 0,
            'margin_footer' => 0,
            'tempDir' => $resolvedTempDir,
            'fontDir' => array_merge($defaultConfig['fontDir'], [resource_path('fonts')]),
            'fontdata' => $defaultFontConfig['fontdata'] + [
                'pyidaungsu' => [
                    'R' => 'Pyidaungsu-2.5.3_Regular.ttf',
                    'B' => 'Pyidaungsu-2.5.3_Bold.ttf',
                    'useOTL' => 0xFF,
                ],
            ],
            'default_font' => $viewData['lang'] === 'my' ? 'pyidaungsu' : 'dejavusans',
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'useSubstitutions' => true,
            'backupSubsFont' => ['dejavusans', 'pyidaungsu'],
        ]);

        $mpdf->SetTitle($viewData['planner']['displayTitle'].' · '.$viewData['year']);
        $mpdf->SetCreator('Yearly Planner');
        $mpdf->WriteHTML($html);
        $pdfBinary = $mpdf->Output('', Destination::STRING_RETURN);

        $today = CarbonImmutable::today();
        $attributes = [
            'theme_slug' => (string) $payload['theme'],
            'layout_type' => $layout,
            'paper_size' => $paperSize,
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

        return response($pdfBinary, 200, [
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
            'language' => PlannerTranslations::normalizeLocale(is_string($payload['language'] ?? null) ? $payload['language'] : 'en'),
            'week_start' => (string) $payload['week_start'],
            'title' => (string) ($payload['title'] ?? ''),
            'subtitle' => (string) ($payload['subtitle'] ?? ''),
            'owner' => (string) ($payload['owner'] ?? ''),
            'description' => (string) ($payload['description'] ?? ''),
            'vision' => (string) ($payload['vision'] ?? ''),
            'notes' => (string) ($payload['notes'] ?? ''),
            'milestones' => (string) ($payload['milestones'] ?? ''),
            'monthly_notes' => is_array($payload['monthly_notes'] ?? null) ? $payload['monthly_notes'] : [],
            'quarterly_notes' => is_array($payload['quarterly_notes'] ?? null) ? $payload['quarterly_notes'] : [],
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
