<?php

declare(strict_types=1);

namespace App\Services;

use App\HolidayRuleType;
use App\Models\HolidayPresetItem;
use Carbon\CarbonImmutable;
use Throwable;

final class HolidayCalculator
{
    public function resolve(HolidayPresetItem $item, int $year): ?CarbonImmutable
    {
        if ($item->year !== null && (int) $item->year !== $year) {
            return null;
        }

        $rule = $item->rule_type instanceof HolidayRuleType
            ? $item->rule_type
            : HolidayRuleType::tryFrom((string) $item->rule_type);

        return match ($rule) {
            HolidayRuleType::Fixed => $this->fixedDate($item->month, $item->day, $year),
            HolidayRuleType::NthWeekday => $this->nthWeekday($item->month, $item->weekday, $item->occurrence, $year),
            HolidayRuleType::LastWeekday => $this->lastWeekday($item->month, $item->weekday, $year),
            HolidayRuleType::EasterOffset => $this->easterOffset($item->offset_days ?? 0, $year),
            null => null,
        };
    }

    private function fixedDate(?int $month, ?int $day, int $year): ?CarbonImmutable
    {
        if ($month === null || $day === null) {
            return null;
        }

        return $this->safeDate($year, $month, $day);
    }

    private function nthWeekday(?int $month, ?int $weekday, ?int $occurrence, int $year): ?CarbonImmutable
    {
        if ($month === null || $weekday === null || $occurrence === null || $weekday < 0 || $weekday > 6 || $occurrence < 1 || $occurrence > 5) {
            return null;
        }

        $first = $this->safeDate($year, $month, 1);
        if ($first === null) {
            return null;
        }

        $offset = ($weekday - $first->dayOfWeek + 7) % 7;
        $candidate = $first->addDays($offset + (($occurrence - 1) * 7));

        return $candidate->month === $month ? $candidate : null;
    }

    private function lastWeekday(?int $month, ?int $weekday, int $year): ?CarbonImmutable
    {
        if ($month === null || $weekday === null || $weekday < 0 || $weekday > 6) {
            return null;
        }

        try {
            $last = CarbonImmutable::createSafe($year, $month, 1)->endOfMonth()->startOfDay();
        } catch (Throwable) {
            return null;
        }

        return $last->subDays(($last->dayOfWeek - $weekday + 7) % 7);
    }

    private function easterOffset(int $offsetDays, int $year): ?CarbonImmutable
    {
        try {
            return CarbonImmutable::create($year, 3, 21)
                ->addDays(easter_days($year, CAL_GREGORIAN))
                ->addDays($offsetDays)
                ->startOfDay();
        } catch (Throwable) {
            return null;
        }
    }

    private function safeDate(int $year, int $month, int $day): ?CarbonImmutable
    {
        try {
            return CarbonImmutable::createSafe($year, $month, $day)->startOfDay();
        } catch (Throwable) {
            return null;
        }
    }
}
