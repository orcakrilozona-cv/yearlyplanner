<?php

declare(strict_types=1);

namespace App;

enum HolidayRuleType: string
{
    case Fixed = 'fixed';
    case NthWeekday = 'nth_weekday';
    case LastWeekday = 'last_weekday';
    case EasterOffset = 'easter_offset';
}
