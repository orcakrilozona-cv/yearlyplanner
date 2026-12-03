<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\HolidayPreset;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

final class HolidayPresetService
{
    public function __construct(private readonly HolidayCalculator $calculator) {}

    /**
     * @return list<array{code: string, name: string, region: string}>
     */
    public function catalog(): array
    {
        return Cache::remember('holiday-presets:v2:catalog', now()->addHour(), static fn (): array => HolidayPreset::query()
            ->active()
            ->orderBy('name')
            ->get(['code', 'name', 'region'])
            ->map(static fn (HolidayPreset $preset): array => [
                'code' => (string) $preset->code,
                'name' => (string) $preset->name,
                'region' => (string) $preset->region,
            ])
            ->values()
            ->all()
        );
    }

    /**
     * @return array{code: string, name: string, region: string, items: list<array<string, mixed>>}
     */
    public function forApi(string $code, ?int $year = null): array
    {
        return $this->resolved($code, $this->normalizeYear($year));
    }

    /**
     * @return list<array{date: string, title: string, color: string}>
     */
    public function forExport(string $code, int $year): array
    {
        return collect($this->resolved($code, $this->normalizeYear($year))['items'])
            ->map(static fn (array $item): array => [
                'date' => (string) $item['date'],
                'title' => (string) $item['title'],
                'color' => (string) $item['color'],
            ])
            ->values()
            ->all();
    }

    private function normalizeYear(?int $year): int
    {
        $normalized = $year ?? CarbonImmutable::now()->year;
        if ($normalized < 1900 || $normalized > 2200) {
            throw ValidationException::withMessages([
                'year' => 'The holiday preset year must be between 1900 and 2200.',
            ]);
        }

        return $normalized;
    }

    /**
     * @return array{code: string, name: string, region: string, items: list<array<string, mixed>>}
     */
    private function resolved(string $code, int $year): array
    {
        $normalizedCode = strtolower($code);

        return Cache::remember(
            "holiday-presets:v2:{$normalizedCode}:{$year}",
            now()->addHour(),
            function () use ($normalizedCode, $year): array {
                $preset = HolidayPreset::query()
                    ->active()
                    ->where('code', $normalizedCode)
                    ->with(['items' => fn ($query) => $query->orderBy('id')])
                    ->firstOrFail();

                $items = collect($preset->items)
                    ->map(function ($item) use ($year): ?array {
                        $date = $this->calculator->resolve($item, $year);
                        if ($date === null) {
                            return null;
                        }

                        return [
                            'id' => (int) $item->id,
                            'month' => $date->month,
                            'day' => $date->day,
                            'year' => $date->year,
                            'date' => $date->toDateString(),
                            'title' => (string) $item->title,
                            'color' => (string) $item->category_color,
                        ];
                    })
                    ->filter()
                    ->sortBy([
                        ['date', 'asc'],
                        ['title', 'asc'],
                        ['id', 'asc'],
                    ])
                    ->values()
                    ->all();

                return [
                    'code' => (string) $preset->code,
                    'name' => (string) $preset->name,
                    'region' => (string) $preset->region,
                    'items' => $items,
                ];
            },
        );
    }
}
