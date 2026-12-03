<?php

declare(strict_types=1);

namespace App\Support;

final class PlannerTranslations
{
    /**
     * @return array<string, mixed>
     */
    public static function forLocale(string $locale): array
    {
        $lang = $locale === 'my' ? 'my' : 'en';

        return self::translations()[$lang];
    }

    public static function normalizeLocale(?string $locale): string
    {
        return $locale === 'my' ? 'my' : 'en';
    }

    public static function translateHolidayTitle(string $title, string $locale): string
    {
        if ($locale !== 'my') {
            return $title;
        }

        return self::holidayMap()[$title] ?? $title;
    }

    public static function translateDefaultTitle(string $title, string $locale): string
    {
        if ($locale === 'my' && ($title === '' || $title === 'The year, intentionally arranged.')) {
            return $title === '' ? 'ခေါင်းစဉ်မဲ့ နှစ်' : 'တစ်နှစ်တာကို စနစ်တကျ စီစဉ်ပါ။';
        }

        return $title ?: 'Untitled year';
    }

    public static function translateDefaultSubtitle(string $subtitle, string $description, string $locale): string
    {
        $raw = $subtitle ?: $description;
        if ($locale === 'my' && $raw === 'A clear view of what matters, with room for the work in between.') {
            return 'အရေးကြီးသော အရာများကို ရှင်းလင်းစွာ မြင်နိုင်ပြီး ကြားကာလ အလုပ်များအတွက်လည်း နေရာချန်ထားပါ။';
        }

        return $raw;
    }

    public static function translateDefaultCategoryName(string $name, string $locale): string
    {
        if ($locale !== 'my') {
            return $name;
        }

        return match ($name) {
            'Work' => 'အလုပ်',
            'Personal' => 'ကိုယ်ရေးကိုယ်တာ',
            'Milestones' => 'မှတ်တိုင်များ',
            default => $name,
        };
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private static function translations(): array
    {
        return [
            'en' => [
                'lang' => 'en',
                'months' => [
                    1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
                    5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
                    9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
                ],
                'months_short' => [
                    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
                    5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Aug',
                    9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dec',
                ],
                'weekdays_monday' => ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'],
                'weekdays_sunday' => ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'],
                'seasons' => [
                    'winter' => 'WIN',
                    'spring' => 'SPR',
                    'summer' => 'SUM',
                    'autumn' => 'AUT',
                ],
                'pdf' => [
                    'yearly_planner' => 'Yearly planner',
                    'quarterly_breakdown' => 'Quarterly breakdown',
                    'monthly_detailed_planner' => 'Monthly detailed planner',
                    'prepared_for' => 'Prepared for',
                    'personal_workspace' => 'Personal workspace',
                    'format' => 'Format',
                    'monthly_spreads_suffix' => '12 monthly spreads',
                    'yearly_focus' => 'Yearly focus',
                    'general_notes' => 'General notes',
                    'key_milestones' => 'Key milestones',
                    'year_at_a_glance' => 'Year at a glance · 12 monthly spreads',
                    'month_label' => 'Month',
                    'month_focus' => 'Month focus',
                    'month_focus_placeholder' => 'Space for the priorities and commitments that shape this month.',
                    'month_agenda' => 'Month agenda',
                    'month_goals' => 'Monthly goals & priorities',
                    'month_notes' => 'Monthly notes & reflection',
                    'no_month_entries' => 'No scheduled events or holidays for this month. Use this space for priorities or notes.',
                    'quarter_label' => 'Q',
                    'quarter_focus' => 'Quarter focus',
                    'quarter_highlights' => 'Quarter highlights & key dates',
                    'no_quarter_entries' => 'No scheduled entries in this quarter.',
                    'legend' => 'Legend',
                    'public_holidays' => 'Public holidays',
                    'holiday_tag' => 'Holiday',
                    'entry_singular' => 'entry',
                    'entry_plural' => 'entries',
                    'items_count' => 'items',
                    'more_prefix' => '+',
                    'more_suffix' => 'more',
                    'open_notes_hint' => 'Notes space',
                ],
            ],
            'my' => [
                'lang' => 'my',
                'months' => [
                    1 => 'ဇန်နဝါရီ', 2 => 'ဖေဖော်ဝါရီ', 3 => 'မတ်', 4 => 'ဧပြီ',
                    5 => 'မေ', 6 => 'ဇွန်', 7 => 'ဇူလိုင်', 8 => 'ဩဂုတ်',
                    9 => 'စက်တင်ဘာ', 10 => 'အောက်တိုဘာ', 11 => 'နိုဝင်ဘာ', 12 => 'ဒီဇင်ဘာ',
                ],
                'months_short' => [
                    1 => 'ဇန်', 2 => 'ဖေ', 3 => 'မတ်', 4 => 'ဧ',
                    5 => 'မေ', 6 => 'ဇွန်', 7 => 'ဇူ', 8 => 'ဩ',
                    9 => 'စက်', 10 => 'အောက်', 11 => 'နို', 12 => 'ဒီ',
                ],
                'weekdays_monday' => ['လာ', 'ဂါ', 'ဟူး', 'တေး', 'ကြာ', 'စနေ', 'နွေ'],
                'weekdays_sunday' => ['နွေ', 'လာ', 'ဂါ', 'ဟူး', 'တေး', 'ကြာ', 'စနေ'],
                'seasons' => [
                    'winter' => 'ဆောင်း',
                    'spring' => 'နွေဦး',
                    'summer' => 'မိုး/နွေ',
                    'autumn' => 'ဆောင်းဦး',
                ],
                'pdf' => [
                    'yearly_planner' => 'နှစ်စဉ်အစီအစဉ်',
                    'quarterly_breakdown' => 'သုံးလပတ် အစီအစဉ်',
                    'monthly_detailed_planner' => 'လစဉ်အသေးစိတ် အစီအစဉ်',
                    'prepared_for' => 'ပြုစုသူ / အဖွဲ့အစည်း',
                    'personal_workspace' => 'ကိုယ်ပိုင်လုပ်ငန်းခွင်',
                    'format' => 'စာရွက်ပုံစံ',
                    'monthly_spreads_suffix' => '၁၂ လ စာမျက်နှာများ',
                    'yearly_focus' => 'တစ်နှစ်တာ အဓိကဦးတည်ချက်',
                    'general_notes' => 'အထွေထွေ မှတ်စုများ',
                    'key_milestones' => 'အဓိက မှတ်တိုင်များ',
                    'year_at_a_glance' => 'တစ်နှစ်တာ အကျဉ်းချုပ် · ၁၂ လ စာမျက်နှာများ',
                    'month_label' => 'လ',
                    'month_focus' => 'ယခုလ၏ အဓိကဦးတည်ချက်',
                    'month_focus_placeholder' => 'ယခုလအတွက် အဓိက ဦးစားပေးလုပ်ငန်းများနှင့် ရည်မှန်းချက်များကို မှတ်သားပါ။',
                    'month_agenda' => 'လစဉ် အစီအစဉ်ဇယား',
                    'month_goals' => 'လစဉ် ရည်မှန်းချက်နှင့် ဦးစားပေးများ',
                    'month_notes' => 'လစဉ် မှတ်စုနှင့် ပြန်လည်သုံးသပ်ချက်',
                    'no_month_entries' => 'ယခုလအတွက် မှတ်တမ်းတင်ထားသော အစီအစဉ် မရှိသေးပါ။ အောက်ပါနေရာတွင် ရေးမှတ်နိုင်ပါသည်။',
                    'quarter_label' => 'သုံးလပတ် ',
                    'quarter_focus' => 'သုံးလပတ် ဦးတည်ချက်',
                    'quarter_highlights' => 'သုံးလပတ် အဓိကရက်စွဲနှင့် အစီအစဉ်များ',
                    'no_quarter_entries' => 'ယခုသုံးလပတ်အတွက် မှတ်တမ်းများ မရှိသေးပါ။',
                    'legend' => 'အမျိုးအစား အညွှန်း',
                    'public_holidays' => 'အများပြည်သူ ရုံးပိတ်ရက်များ',
                    'holiday_tag' => 'ရုံးပိတ်ရက်',
                    'entry_singular' => 'ခု',
                    'entry_plural' => 'ခု',
                    'items_count' => 'ခု',
                    'more_prefix' => 'နောက်ထပ် ',
                    'more_suffix' => ' ခု',
                    'open_notes_hint' => 'မှတ်စုရေးရန် နေရာ',
                ],
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function holidayMap(): array
    {
        return [
            'Independence Day' => 'လွတ်လပ်ရေးနေ့',
            'Union Day' => 'ပြည်ထောင်စုနေ့',
            'Peasants\' Day' => 'တောင်သူလယ်သမားနေ့',
            'Armed Forces Day' => 'တပ်မတော်နေ့',
            'World Workers\' Day' => 'ကမ္ဘာ့အလုပ်သမားနေ့',
            'Martyrs\' Day' => 'အာဇာနည်နေ့',
            'Christmas Day' => 'ခရစ္စမတ်နေ့',
            'Myanmar New Year' => 'မြန်မာနှစ်သစ်ကူးနေ့',
            'Full Moon Day of Tabaung' => 'တပေါင်းလပြည့်နေ့',
            'Full Moon Day of Thadingyut' => 'သီတင်းကျွတ်လပြည့်နေ့',
            'Full Moon Day of Tazaungmone' => 'တန်ဆောင်မုန်းလပြည့်နေ့',
            'New Year\'s Day' => 'နှစ်သစ်ကူးနေ့',
            'Labour Day' => 'အလုပ်သမားနေ့',
            'National Day' => 'အမျိုးသားနေ့',
            'Chinese New Year' => 'တရုတ်နှစ်သစ်ကူးနေ့',
            'Chinese New Year Holiday' => 'တရုတ်နှစ်သစ်ကူး ရုံးပိတ်ရက်',
            'Good Friday' => 'မင်္ဂလာသောကြာနေ့',
            'Vesak Day' => 'ကဆုန်လပြည့် ဗုဒ္ဓနေ့',
            'Hari Raya Haji' => 'ဟာရီရာယာ ဟာဂျီနေ့',
            'Deepavali' => 'ဒီပါဝလီနေ့',
            'Martin Luther King Jr. Day' => 'မာတင်လူသာကင်း ဂျူနီယာနေ့',
            'Presidents\' Day' => 'သမ္မတများနေ့',
            'Memorial Day' => 'အောက်မေ့ဖွယ်နေ့',
            'Juneteenth' => 'ဂျွန်တီးန့်နေ့',
            'Labor Day' => 'အလုပ်သမားနေ့',
            'Columbus Day' => 'ကိုလံဘတ်စ်နေ့',
            'Veterans Day' => 'စစ်မှုထမ်းဟောင်းများနေ့',
            'Thanksgiving Day' => 'ကျေးဇူးတော်ချီးမွမ်းနေ့',
            'International Day of Education' => 'အပြည်ပြည်ဆိုင်ရာ ပညာရေးနေ့',
            'World Cancer Day' => 'ကမ္ဘာ့ကင်ဆာရောဂါတိုက်ဖျက်ရေးနေ့',
            'International Women\'s Day' => 'အပြည်ပြည်ဆိုင်ရာ အမျိုးသမီးများနေ့',
            'World Water Day' => 'ကမ္ဘာ့ရေနေ့',
            'Earth Day' => 'ကမ္ဘာမြေနေ့',
            'World Press Freedom Day' => 'ကမ္ဘာ့သတင်းလွတ်လပ်ခွင့်နေ့',
            'World Environment Day' => 'ကမ္ဘာ့ပတ်ဝန်းကျင်ထိန်းသိမ်းရေးနေ့',
            'World Humanitarian Day' => 'ကမ္ဘာ့လူသားချင်းစာနာထောက်ထားမှုနေ့',
            'International Literacy Day' => 'အပြည်ပြည်ဆိုင်ရာ စာတတ်မြောက်ရေးနေ့',
            'World Mental Health Day' => 'ကမ္ဘာ့စိတ်ကျန်းမာရေးနေ့',
            'Universal Children\'s Day' => 'ကမ္ဘာ့ကလေးများနေ့',
            'Human Rights Day' => 'လူ့အခွင့်အရေးနေ့',
        ];
    }
}
