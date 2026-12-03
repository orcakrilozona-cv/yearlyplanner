<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\HolidayRuleType;
use App\Models\HolidayPreset;
use App\Models\PlannerTheme;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $themes = [
            [
                'slug' => 'executive-minimalist',
                'name' => 'Executive Minimalist',
                'description' => 'Clean monochrome structure with calm slate accents.',
                'preview_badge_color' => '#5d6673',
                'css_variables' => [
                    'canvas' => '#f7f8fa', 'paper' => '#ffffff', 'ink' => '#1e2530',
                    'muted' => '#697383', 'accent' => '#5d6673', 'accentSoft' => '#e8ebef',
                    'grid' => '#d9dee5', 'header' => '#232b36', 'displayFont' => 'Arial',
                ],
            ],
            [
                'slug' => 'modern-nordic',
                'name' => 'Modern Nordic',
                'description' => 'Warm cream, sage green, and terracotta for a grounded rhythm.',
                'preview_badge_color' => '#a7644f',
                'css_variables' => [
                    'canvas' => '#f4f0e9', 'paper' => '#fffdf8', 'ink' => '#29312c',
                    'muted' => '#68756b', 'accent' => '#78917d', 'accentSoft' => '#e1e9df',
                    'grid' => '#d9d3c8', 'header' => '#43584b', 'displayFont' => 'Georgia',
                ],
            ],
            [
                'slug' => 'cybernetic-dark-hud',
                'name' => 'Cybernetic Dark HUD',
                'description' => 'Sleek graphite interface with electric cyan signal accents.',
                'preview_badge_color' => '#55d6d2',
                'css_variables' => [
                    'canvas' => '#10161b', 'paper' => '#182128', 'ink' => '#eef5f5',
                    'muted' => '#a6b8bf', 'accent' => '#55d6d2', 'accentSoft' => '#203a40',
                    'grid' => '#3e5960', 'header' => '#0c1115', 'displayFont' => 'Arial',
                ],
            ],
            [
                'slug' => 'classic-academic',
                'name' => 'Classic Academic',
                'description' => 'Navy, burgundy, and crisp serif hierarchy for considered planning.',
                'preview_badge_color' => '#8e3f4f',
                'css_variables' => [
                    'canvas' => '#eef1f4', 'paper' => '#fffefa', 'ink' => '#1d2c44',
                    'muted' => '#6a7482', 'accent' => '#8e3f4f', 'accentSoft' => '#f1e2e5',
                    'grid' => '#c9d1da', 'header' => '#203b5e', 'displayFont' => 'Georgia',
                ],
            ],
            [
                'slug' => 'christmas',
                'name' => 'Christmas',
                'description' => 'Evergreen pine, cranberry crimson, warm parchment, and candlelight gold.',
                'preview_badge_color' => '#b4232c',
                'css_variables' => [
                    'canvas' => '#f3ece2', 'paper' => '#fffaf3', 'ink' => '#1c2d23',
                    'muted' => '#5e6d62', 'accent' => '#b4232c', 'accentSoft' => '#f7e2de',
                    'grid' => '#dfd3c3', 'header' => '#173324', 'displayFont' => 'Georgia',
                ],
            ],
        ];

        foreach ($themes as $theme) {
            PlannerTheme::query()->updateOrCreate(['slug' => $theme['slug']], $theme);
        }

        $presets = [
            'mm' => [
                'name' => 'Myanmar Public Holidays',
                'region' => 'Myanmar',
                'items' => [
                    $this->fixedHoliday(1, 4, 'Independence Day'),
                    $this->fixedHoliday(2, 12, 'Union Day'),
                    $this->fixedHoliday(3, 2, 'Peasants\' Day'),
                    $this->fixedHoliday(3, 27, 'Armed Forces Day'),
                    $this->fixedHoliday(5, 1, 'World Workers\' Day'),
                    $this->fixedHoliday(7, 19, 'Martyrs\' Day'),
                    $this->fixedHoliday(12, 25, 'Christmas Day'),
                    $this->yearSpecificHoliday(2025, 4, 17, 'Myanmar New Year'),
                    $this->yearSpecificHoliday(2025, 3, 16, 'Full Moon Day of Tabaung'),
                    $this->yearSpecificHoliday(2025, 10, 31, 'Full Moon Day of Thadingyut'),
                    $this->yearSpecificHoliday(2025, 11, 14, 'Full Moon Day of Tazaungmone'),
                ],
            ],
            'sg' => [
                'name' => 'Singapore Public Holidays',
                'region' => 'Singapore',
                'items' => [
                    $this->fixedHoliday(1, 1, 'New Year\'s Day'),
                    $this->fixedHoliday(5, 1, 'Labour Day'),
                    $this->fixedHoliday(8, 9, 'National Day'),
                    $this->fixedHoliday(12, 25, 'Christmas Day'),
                    $this->yearSpecificHoliday(2025, 1, 29, 'Chinese New Year'),
                    $this->yearSpecificHoliday(2025, 1, 30, 'Chinese New Year Holiday'),
                    $this->yearSpecificHoliday(2025, 4, 18, 'Good Friday'),
                    $this->yearSpecificHoliday(2025, 5, 12, 'Vesak Day'),
                    $this->yearSpecificHoliday(2025, 6, 7, 'Hari Raya Haji'),
                    $this->yearSpecificHoliday(2025, 10, 20, 'Deepavali'),
                    $this->yearSpecificHoliday(2026, 2, 17, 'Chinese New Year'),
                    $this->yearSpecificHoliday(2026, 2, 18, 'Chinese New Year Holiday'),
                    $this->yearSpecificHoliday(2026, 4, 3, 'Good Friday'),
                    $this->yearSpecificHoliday(2026, 5, 31, 'Vesak Day'),
                    $this->yearSpecificHoliday(2026, 5, 27, 'Hari Raya Haji'),
                ],
            ],
            'us' => [
                'name' => 'United States Federal Holidays',
                'region' => 'United States',
                'items' => [
                    $this->fixedHoliday(1, 1, 'New Year\'s Day'),
                    $this->nthWeekdayHoliday(1, 1, 3, 'Martin Luther King Jr. Day'),
                    $this->nthWeekdayHoliday(2, 1, 3, 'Presidents\' Day'),
                    $this->lastWeekdayHoliday(5, 1, 'Memorial Day'),
                    $this->fixedHoliday(6, 19, 'Juneteenth'),
                    $this->fixedHoliday(7, 4, 'Independence Day'),
                    $this->nthWeekdayHoliday(9, 1, 1, 'Labor Day'),
                    $this->nthWeekdayHoliday(10, 1, 2, 'Columbus Day'),
                    $this->fixedHoliday(11, 11, 'Veterans Day'),
                    $this->nthWeekdayHoliday(11, 4, 4, 'Thanksgiving Day'),
                    $this->fixedHoliday(12, 25, 'Christmas Day'),
                ],
            ],
            'global' => [
                'name' => 'International Observances',
                'region' => 'Global',
                'items' => [
                    $this->fixedHoliday(1, 24, 'International Day of Education'),
                    $this->fixedHoliday(2, 4, 'World Cancer Day'),
                    $this->fixedHoliday(3, 8, 'International Women\'s Day'),
                    $this->fixedHoliday(3, 22, 'World Water Day'),
                    $this->fixedHoliday(4, 22, 'Earth Day'),
                    $this->fixedHoliday(5, 3, 'World Press Freedom Day'),
                    $this->fixedHoliday(6, 5, 'World Environment Day'),
                    $this->fixedHoliday(8, 19, 'World Humanitarian Day'),
                    $this->fixedHoliday(9, 8, 'International Literacy Day'),
                    $this->fixedHoliday(10, 10, 'World Mental Health Day'),
                    $this->fixedHoliday(11, 20, 'Universal Children\'s Day'),
                    $this->fixedHoliday(12, 10, 'Human Rights Day'),
                ],
            ],
        ];

        foreach ($presets as $code => $presetData) {
            $preset = HolidayPreset::query()->updateOrCreate(
                ['code' => $code],
                ['name' => $presetData['name'], 'region' => $presetData['region'], 'is_active' => true],
            );
            $preset->items()->delete();
            $preset->items()->createMany($presetData['items']);
        }
    }

    /**
     * @return array<string, int|string|null>
     */
    private function fixedHoliday(int $month, int $day, string $title): array
    {
        return [
            'rule_type' => HolidayRuleType::Fixed->value,
            'month' => $month,
            'day' => $day,
            'title' => $title,
            'category_color' => '#d78b58',
        ];
    }

    /**
     * @return array<string, int|string|null>
     */
    private function yearSpecificHoliday(int $year, int $month, int $day, string $title): array
    {
        return [
            ...$this->fixedHoliday($month, $day, $title),
            'year' => $year,
        ];
    }

    /**
     * @return array<string, int|string|null>
     */
    private function nthWeekdayHoliday(int $month, int $weekday, int $occurrence, string $title): array
    {
        return [
            'rule_type' => HolidayRuleType::NthWeekday->value,
            'month' => $month,
            'weekday' => $weekday,
            'occurrence' => $occurrence,
            'title' => $title,
            'category_color' => '#d78b58',
        ];
    }

    /**
     * @return array<string, int|string|null>
     */
    private function lastWeekdayHoliday(int $month, int $weekday, string $title): array
    {
        return [
            'rule_type' => HolidayRuleType::LastWeekday->value,
            'month' => $month,
            'weekday' => $weekday,
            'title' => $title,
            'category_color' => '#d78b58',
        ];
    }
}
