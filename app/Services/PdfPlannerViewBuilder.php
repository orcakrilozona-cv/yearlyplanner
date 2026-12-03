<?php

declare(strict_types=1);

namespace App\Services;

use Carbon\CarbonImmutable;

final class PdfPlannerViewBuilder
{
    /**
     * @param  array<string, mixed>  $planner
     * @return array<string, mixed>
     */
    public function build(array $planner): array
    {
        $vars = is_array($planner['theme_variables'] ?? null) ? $planner['theme_variables'] : [];
        $paper = $this->normalizeHex((string) ($vars['paper'] ?? '#ffffff'), '#ffffff');
        $ink = $this->normalizeHex((string) ($vars['ink'] ?? '#1e2530'), '#1e2530');
        $muted = $this->normalizeHex((string) ($vars['muted'] ?? '#697383'), '#697383');
        $accent = $this->normalizeHex((string) ($vars['accent'] ?? '#5d6673'), '#5d6673');
        $accentSoft = $this->normalizeHex((string) ($vars['accentSoft'] ?? '#e8ebef'), '#e8ebef');
        $grid = $this->normalizeHex((string) ($vars['grid'] ?? '#d9dee5'), '#d9dee5');
        $header = $this->normalizeHex((string) ($vars['header'] ?? '#232b36'), '#232b36');
        $isDark = $this->relativeLuminance($paper) < 0.35;

        $displayFontRaw = strtolower((string) ($vars['displayFont'] ?? 'arial'));
        $displayFont = str_contains($displayFontRaw, 'georgia') || str_contains($displayFontRaw, 'serif')
            ? 'DejaVu Serif, serif'
            : 'DejaVu Sans, sans-serif';

        $themeSlug = (string) ($planner['theme'] ?? 'executive-minimalist');
        $themePalettes = [
            'christmas' => ['#173324', '#b4232c', '#d4a038'],
            'modern-nordic' => ['#43584b', '#a7644f', '#78917d'],
            'cybernetic-dark-hud' => ['#0c1115', '#55d6d2', '#203a40'],
            'classic-academic' => ['#203b5e', '#8e3f4f', '#c8a96e'],
            'executive-minimalist' => ['#232b36', '#5d6673', '#9aa4b2'],
        ];

        $theme = [
            'slug' => $themeSlug,
            'ribbon' => $themePalettes[$themeSlug] ?? [$header, $accent, $accentSoft],
            'canvas' => $this->normalizeHex((string) ($vars['canvas'] ?? '#f7f8fa'), '#f7f8fa'),
            'paper' => $paper,
            'ink' => $ink,
            'muted' => $muted,
            'accent' => $accent,
            'accentSoft' => $accentSoft,
            'grid' => $grid,
            'header' => $header,
            'isDark' => $isDark,
            'headerText' => $this->contrastText($header),
            'headerMuted' => $this->blendHex($this->contrastText($header), $header, 0.72),
            'accentText' => $this->contrastText($accent),
            'weekendBg' => $this->blendHex($accentSoft, $paper, $isDark ? 0.35 : 0.42),
            'monthHeaderBg' => $this->blendHex($accentSoft, $paper, $isDark ? 0.45 : 0.50),
            'noteBg' => $this->blendHex($accentSoft, $paper, $isDark ? 0.24 : 0.25),
            'displayFont' => $displayFont,
            'bodyFont' => 'DejaVu Sans, sans-serif',
        ];

        $categories = collect($planner['categories'] ?? [])
            ->filter(fn ($cat): bool => is_array($cat) && isset($cat['id']))
            ->mapWithKeys(function (array $cat) use ($paper, $ink, $isDark, $accent): array {
                $color = $this->normalizeHex((string) ($cat['color'] ?? $accent), $accent);

                return [
                    (string) $cat['id'] => [
                        'id' => (string) $cat['id'],
                        'name' => (string) ($cat['name'] ?? 'Category'),
                        'color' => $color,
                        'chipBg' => $this->blendHex($color, $paper, $isDark ? 0.26 : 0.16),
                        'chipText' => $ink,
                    ],
                ];
            })
            ->all();

        $year = (int) $planner['year'];
        $weekStart = ($planner['week_start'] ?? 'monday') === 'sunday' ? 'sunday' : 'monday';
        $weekdays = $weekStart === 'monday'
            ? ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su']
            : ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'];
        $weekendCols = $weekStart === 'monday' ? [5, 6] : [0, 6];

        $events = collect($planner['events'] ?? [])->filter(fn ($e): bool => is_array($e));
        $holidays = collect($planner['holidays'] ?? [])->filter(fn ($h): bool => is_array($h));

        $months = [];
        for ($month = 1; $month <= 12; $month++) {
            $first = CarbonImmutable::create($year, $month, 1);
            $offset = $weekStart === 'monday' ? ($first->dayOfWeekIso - 1) : $first->dayOfWeek;
            $cells = array_fill(0, $offset, null);

            for ($day = 1; $day <= $first->daysInMonth; $day++) {
                $current = $first->setDay($day);
                $date = $current->toDateString();
                $dayEvents = $events
                    ->filter(fn (array $event): bool => ($event['date'] ?? '') <= $date && ($event['endDate'] ?? $event['date'] ?? '') >= $date)
                    ->map(function (array $event) use ($categories, $accent, $accentSoft, $ink): array {
                        $catId = (string) ($event['categoryId'] ?? '');
                        $cat = $categories[$catId] ?? null;

                        return [
                            'title' => (string) ($event['title'] ?? ''),
                            'details' => (string) ($event['details'] ?? ''),
                            'color' => $cat['color'] ?? $accent,
                            'chipBg' => $cat['chipBg'] ?? $accentSoft,
                            'chipText' => $cat['chipText'] ?? $ink,
                        ];
                    })
                    ->values()
                    ->all();

                $dayHolidays = $holidays
                    ->where('date', $date)
                    ->map(function (array $holiday) use ($paper, $ink, $isDark): array {
                        $color = $this->normalizeHex((string) ($holiday['color'] ?? '#d78b58'), '#d78b58');

                        return [
                            'title' => (string) ($holiday['title'] ?? ''),
                            'color' => $color,
                            'chipBg' => $this->blendHex($color, $paper, $isDark ? 0.24 : 0.16),
                            'chipText' => $ink,
                        ];
                    })
                    ->values()
                    ->all();

                $cells[] = [
                    'day' => $day,
                    'date' => $date,
                    'isWeekend' => $current->isWeekend(),
                    'events' => $dayEvents,
                    'holidays' => $dayHolidays,
                ];
            }

            while (count($cells) % 7 !== 0) {
                $cells[] = null;
            }

            $weeks = array_chunk($cells, 7);
            $season = match (true) {
                $month === 12 || $month <= 2 => ['key' => 'winter', 'label' => 'WIN', 'color' => $isDark ? '#55d6d2' : '#5b8db8'],
                $month <= 5 => ['key' => 'spring', 'label' => 'SPR', 'color' => '#5f9a6d'],
                $month <= 8 => ['key' => 'summer', 'label' => 'SUM', 'color' => '#c98a36'],
                default => ['key' => 'autumn', 'label' => 'AUT', 'color' => '#b55e41'],
            };
            $monthEventCount = $events->filter(function (array $event) use ($first): bool {
                $mStart = $first->startOfMonth()->toDateString();
                $mEnd = $first->endOfMonth()->toDateString();

                return ($event['date'] ?? '') <= $mEnd && ($event['endDate'] ?? $event['date'] ?? '') >= $mStart;
            })->count();
            $monthHolidayCount = $holidays->filter(fn (array $h): bool => str_starts_with((string) ($h['date'] ?? ''), $first->format('Y-m-')))->count();

            $months[] = [
                'index' => $month - 1,
                'number' => str_pad((string) $month, 2, '0', STR_PAD_LEFT),
                'name' => $first->format('F'),
                'shortName' => $first->format('M'),
                'season' => $season['key'],
                'seasonLabel' => $season['label'],
                'seasonColor' => $season['color'],
                'entryCount' => $monthEventCount + $monthHolidayCount,
                'weeks' => $weeks,
                'weekCount' => count($weeks),
            ];
        }

        $paperSize = strtolower((string) ($planner['paper_size'] ?? 'a4'));
        $orientation = ($planner['orientation'] ?? 'landscape') === 'portrait' ? 'portrait' : 'landscape';

        return [
            'planner' => $planner,
            'year' => $year,
            'weekStart' => $weekStart,
            'weekdays' => $weekdays,
            'weekendCols' => $weekendCols,
            'theme' => $theme,
            'categories' => $categories,
            'months' => $months,
            'paperSize' => $paperSize,
            'orientation' => $orientation,
            'isLandscape' => $orientation === 'landscape',
            'pageBounds' => $this->pageBounds($paperSize, $orientation),
        ];
    }

    /**
     * Compute printable dimensions (in pt) inside page margins so layouts never spill pages.
     *
     * @return array{margin: int, width: int, height: int}
     */
    private function pageBounds(string $paperSize, string $orientation): array
    {
        $dimensions = match ($paperSize) {
            'a3' => [842, 1191],
            'letter' => [612, 792],
            default => [595, 842],
        };
        [$short, $long] = $dimensions;
        $margin = $paperSize === 'a3' ? 22 : 18;
        $pageW = $orientation === 'landscape' ? $long : $short;
        $pageH = $orientation === 'landscape' ? $short : $long;

        return [
            'margin' => $margin,
            'width' => $pageW - ($margin * 2),
            'height' => $pageH - ($margin * 2),
        ];
    }

    private function normalizeHex(string $hex, string $fallback): string
    {
        $trimmed = trim($hex);

        return preg_match('/^#[0-9a-fA-F]{6}$/', $trimmed) ? strtolower($trimmed) : $fallback;
    }

    private function blendHex(string $fg, string $bg, float $alpha): string
    {
        [$fr, $fgC, $fb] = $this->hexToRgb($fg);
        [$br, $bgC, $bb] = $this->hexToRgb($bg);
        $r = (int) round(($fr * $alpha) + ($br * (1 - $alpha)));
        $g = (int) round(($fgC * $alpha) + ($bgC * (1 - $alpha)));
        $b = (int) round(($fb * $alpha) + ($bb * (1 - $alpha)));

        return sprintf('#%02x%02x%02x', max(0, min(255, $r)), max(0, min(255, $g)), max(0, min(255, $b)));
    }

    private function contrastText(string $bgHex): string
    {
        return $this->relativeLuminance($bgHex) > 0.35 ? '#182128' : '#ffffff';
    }

    private function relativeLuminance(string $hex): float
    {
        [$r, $g, $b] = array_map(
            fn (int $c): float => ($c / 255) <= 0.03928 ? ($c / 255) / 12.92 : (($c / 255 + 0.055) / 1.055) ** 2.4,
            $this->hexToRgb($hex),
        );

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private function hexToRgb(string $hex): array
    {
        $clean = ltrim($this->normalizeHex($hex, '#000000'), '#');

        return [
            hexdec(substr($clean, 0, 2)),
            hexdec(substr($clean, 2, 2)),
            hexdec(substr($clean, 4, 2)),
        ];
    }
}
