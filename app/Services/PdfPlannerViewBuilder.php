<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\PlannerTranslations;
use Carbon\CarbonImmutable;

final class PdfPlannerViewBuilder
{
    /**
     * @param  array<string, mixed>  $planner
     * @return array<string, mixed>
     */
    public function build(array $planner): array
    {
        $language = PlannerTranslations::normalizeLocale(is_string($planner['language'] ?? null) ? $planner['language'] : 'en');
        $translations = PlannerTranslations::forLocale($language);
        $pdfText = $translations['pdf'];

        $planner['displayTitle'] = PlannerTranslations::translateDefaultTitle((string) ($planner['title'] ?? ''), $language);
        $planner['displaySubtitle'] = PlannerTranslations::translateDefaultSubtitle(
            (string) ($planner['subtitle'] ?? ''),
            (string) ($planner['description'] ?? ''),
            $language,
        );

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
        $useSerif = str_contains($displayFontRaw, 'georgia') || str_contains($displayFontRaw, 'serif');
        $displayFont = $language === 'my'
            ? 'pyidaungsu, dejavusans, sans-serif'
            : ($useSerif ? 'dejavuserif, pyidaungsu, serif' : 'dejavusans, pyidaungsu, sans-serif');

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
            'bodyFont' => $language === 'my' ? 'pyidaungsu, dejavusans, sans-serif' : 'dejavusans, pyidaungsu, sans-serif',
        ];

        $categories = collect($planner['categories'] ?? [])
            ->filter(fn ($cat): bool => is_array($cat) && isset($cat['id']))
            ->mapWithKeys(function (array $cat) use ($paper, $ink, $isDark, $accent, $language): array {
                $color = $this->normalizeHex((string) ($cat['color'] ?? $accent), $accent);
                $rawName = (string) ($cat['name'] ?? 'Category');

                return [
                    (string) $cat['id'] => [
                        'id' => (string) $cat['id'],
                        'name' => PlannerTranslations::translateDefaultCategoryName($rawName, $language),
                        'color' => $color,
                        'chipBg' => $this->blendHex($color, $paper, $isDark ? 0.26 : 0.16),
                        'chipText' => $ink,
                    ],
                ];
            })
            ->all();

        $year = (int) $planner['year'];
        $weekStart = ($planner['week_start'] ?? 'sunday') === 'monday' ? 'monday' : 'sunday';
        $weekdays = $weekStart === 'monday' ? $translations['weekdays_monday'] : $translations['weekdays_sunday'];
        $weekendCols = $weekStart === 'monday' ? [5, 6] : [0, 6];

        $events = collect($planner['events'] ?? [])->filter(fn ($e): bool => is_array($e));
        $holidays = collect($planner['holidays'] ?? [])->filter(fn ($h): bool => is_array($h));
        $monthlyNotesRaw = is_array($planner['monthly_notes'] ?? null) ? $planner['monthly_notes'] : [];
        $quarterlyNotesRaw = is_array($planner['quarterly_notes'] ?? null) ? $planner['quarterly_notes'] : [];

        $months = [];
        for ($month = 1; $month <= 12; $month++) {
            $first = CarbonImmutable::create($year, $month, 1);
            $mStart = $first->startOfMonth()->toDateString();
            $mEnd = $first->endOfMonth()->toDateString();
            $monthKey = str_pad((string) $month, 2, '0', STR_PAD_LEFT);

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
                    ->map(function (array $holiday) use ($paper, $ink, $isDark, $language): array {
                        $color = $this->normalizeHex((string) ($holiday['color'] ?? '#d78b58'), '#d78b58');
                        $rawTitle = (string) ($holiday['title'] ?? '');

                        return [
                            'title' => PlannerTranslations::translateHolidayTitle($rawTitle, $language),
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
            $seasonKey = match (true) {
                $month === 12 || $month <= 2 => 'winter',
                $month <= 5 => 'spring',
                $month <= 8 => 'summer',
                default => 'autumn',
            };
            $seasonColor = match ($seasonKey) {
                'winter' => $isDark ? '#55d6d2' : '#5b8db8',
                'spring' => '#5f9a6d',
                'summer' => '#c98a36',
                default => '#b55e41',
            };

            $monthEvents = $events
                ->filter(fn (array $event): bool => ($event['date'] ?? '') <= $mEnd && ($event['endDate'] ?? $event['date'] ?? '') >= $mStart)
                ->map(function (array $event) use ($categories, $accent, $accentSoft, $ink, $translations): array {
                    $catId = (string) ($event['categoryId'] ?? '');
                    $cat = $categories[$catId] ?? null;
                    $start = (string) ($event['date'] ?? '');
                    $end = (string) ($event['endDate'] ?? $start);

                    return [
                        'kind' => 'event',
                        'date' => $start,
                        'endDate' => $end,
                        'shortDate' => $this->formatShortDateRange($start, $end, $translations['months_short']),
                        'title' => (string) ($event['title'] ?? ''),
                        'details' => (string) ($event['details'] ?? ''),
                        'categoryName' => $cat['name'] ?? '',
                        'color' => $cat['color'] ?? $accent,
                        'chipBg' => $cat['chipBg'] ?? $accentSoft,
                        'chipText' => $cat['chipText'] ?? $ink,
                    ];
                });

            $monthHolidays = $holidays
                ->filter(fn (array $h): bool => str_starts_with((string) ($h['date'] ?? ''), $first->format('Y-m-')))
                ->map(function (array $holiday) use ($paper, $ink, $isDark, $language, $pdfText, $translations): array {
                    $color = $this->normalizeHex((string) ($holiday['color'] ?? '#d78b58'), '#d78b58');
                    $date = (string) ($holiday['date'] ?? '');

                    return [
                        'kind' => 'holiday',
                        'date' => $date,
                        'endDate' => $date,
                        'shortDate' => $this->formatShortDateRange($date, $date, $translations['months_short']),
                        'title' => PlannerTranslations::translateHolidayTitle((string) ($holiday['title'] ?? ''), $language),
                        'details' => '',
                        'categoryName' => $pdfText['holiday_tag'],
                        'color' => $color,
                        'chipBg' => $this->blendHex($color, $paper, $isDark ? 0.24 : 0.16),
                        'chipText' => $ink,
                    ];
                });

            $agenda = $monthEvents
                ->concat($monthHolidays)
                ->sortBy([
                    ['date', 'asc'],
                    ['kind', 'asc'],
                    ['title', 'asc'],
                ])
                ->values()
                ->all();

            $rawNote = $monthlyNotesRaw[$monthKey] ?? $monthlyNotesRaw[(string) $month] ?? [];
            $monthlyNote = [
                'focus' => is_array($rawNote) ? trim((string) ($rawNote['focus'] ?? '')) : '',
                'goals' => is_array($rawNote) ? trim((string) ($rawNote['goals'] ?? '')) : '',
                'notes' => is_array($rawNote) ? trim((string) ($rawNote['notes'] ?? '')) : '',
            ];

            $months[] = [
                'index' => $month - 1,
                'number' => $monthKey,
                'name' => $translations['months'][$month],
                'shortName' => $translations['months_short'][$month],
                'season' => $seasonKey,
                'seasonLabel' => $translations['seasons'][$seasonKey],
                'seasonColor' => $seasonColor,
                'entryCount' => count($agenda),
                'agenda' => $agenda,
                'monthlyNote' => $monthlyNote,
                'weeks' => $weeks,
                'weekCount' => count($weeks),
            ];
        }

        $quarters = [];
        for ($q = 0; $q < 4; $q++) {
            $qLabel = 'Q'.($q + 1);
            $qMonths = array_slice($months, $q * 3, 3);
            $qStart = sprintf('%04d-%02d-01', $year, ($q * 3) + 1);
            $qEnd = CarbonImmutable::create($year, ($q * 3) + 3, 1)->endOfMonth()->toDateString();

            $qEvents = $events
                ->filter(fn (array $event): bool => ($event['date'] ?? '') <= $qEnd && ($event['endDate'] ?? $event['date'] ?? '') >= $qStart)
                ->map(function (array $event) use ($categories, $accent, $accentSoft, $ink, $translations): array {
                    $catId = (string) ($event['categoryId'] ?? '');
                    $cat = $categories[$catId] ?? null;
                    $start = (string) ($event['date'] ?? '');
                    $end = (string) ($event['endDate'] ?? $start);

                    return [
                        'kind' => 'event',
                        'date' => $start,
                        'shortDate' => $this->formatShortDateRange($start, $end, $translations['months_short']),
                        'title' => (string) ($event['title'] ?? ''),
                        'categoryName' => $cat['name'] ?? '',
                        'color' => $cat['color'] ?? $accent,
                        'chipBg' => $cat['chipBg'] ?? $accentSoft,
                        'chipText' => $cat['chipText'] ?? $ink,
                    ];
                });

            $qHolidays = $holidays
                ->filter(function (array $h) use ($qStart, $qEnd): bool {
                    $d = (string) ($h['date'] ?? '');

                    return $d >= $qStart && $d <= $qEnd;
                })
                ->map(function (array $holiday) use ($paper, $ink, $isDark, $language, $pdfText, $translations): array {
                    $color = $this->normalizeHex((string) ($holiday['color'] ?? '#d78b58'), '#d78b58');
                    $date = (string) ($holiday['date'] ?? '');

                    return [
                        'kind' => 'holiday',
                        'date' => $date,
                        'shortDate' => $this->formatShortDateRange($date, $date, $translations['months_short']),
                        'title' => PlannerTranslations::translateHolidayTitle((string) ($holiday['title'] ?? ''), $language),
                        'categoryName' => $pdfText['holiday_tag'],
                        'color' => $color,
                        'chipBg' => $this->blendHex($color, $paper, $isDark ? 0.24 : 0.16),
                        'chipText' => $ink,
                    ];
                });

            $qHighlights = $qEvents
                ->concat($qHolidays)
                ->sortBy([
                    ['date', 'asc'],
                    ['kind', 'asc'],
                    ['title', 'asc'],
                ])
                ->values()
                ->all();

            $rawQNote = $quarterlyNotesRaw[$qLabel] ?? [];
            $quarters[] = [
                'number' => $q + 1,
                'label' => $qLabel,
                'months' => $qMonths,
                'rangeLabel' => $qMonths[0]['name'].' — '.$qMonths[2]['name'].' · '.$year,
                'entryCount' => count($qHighlights),
                'highlights' => $qHighlights,
                'focus' => is_array($rawQNote) ? trim((string) ($rawQNote['focus'] ?? '')) : '',
                'notes' => is_array($rawQNote) ? trim((string) ($rawQNote['notes'] ?? '')) : '',
            ];
        }

        $paperSize = strtolower((string) ($planner['paper_size'] ?? 'a4'));
        $orientation = ($planner['orientation'] ?? 'landscape') === 'portrait' ? 'portrait' : 'landscape';

        return [
            'planner' => $planner,
            'lang' => $language,
            'i18n' => $pdfText,
            'year' => $year,
            'weekStart' => $weekStart,
            'weekdays' => $weekdays,
            'weekendCols' => $weekendCols,
            'theme' => $theme,
            'categories' => $categories,
            'months' => $months,
            'quarters' => $quarters,
            'paperSize' => $paperSize,
            'orientation' => $orientation,
            'isLandscape' => $orientation === 'landscape',
            'pageBounds' => $this->pageBounds($paperSize, $orientation),
        ];
    }

    /**
     * @param  array<int, string>  $monthsShort
     */
    private function formatShortDateRange(string $start, string $end, array $monthsShort): string
    {
        if (! preg_match('/^\d{4}-(\d{2})-(\d{2})$/', $start, $sMatch)) {
            return $start;
        }
        $sMonth = $monthsShort[(int) $sMatch[1]] ?? $sMatch[1];
        $sDay = (int) $sMatch[2];

        if ($end === '' || $end === $start || ! preg_match('/^\d{4}-(\d{2})-(\d{2})$/', $end, $eMatch)) {
            return "{$sMonth} {$sDay}";
        }
        $eMonth = $monthsShort[(int) $eMatch[1]] ?? $eMatch[1];
        $eDay = (int) $eMatch[2];

        if ($sMatch[1] === $eMatch[1]) {
            return "{$sMonth} {$sDay}–{$eDay}";
        }

        return "{$sMonth} {$sDay} → {$eMonth} {$eDay}";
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
