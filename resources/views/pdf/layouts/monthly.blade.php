@php
    $isMy = ($lang ?? 'en') === 'my';
    $availH = $pageBounds['height'];
@endphp
<!doctype html>
<html lang="{{ $lang }}">
<head>
<meta charset="utf-8">
<style>
@include('pdf.partials.base-styles')
.cover-page {
    page-break-after: always;
}
.cover-hero {
    padding: 24pt 24pt;
    background-color: {{ $theme['header'] }};
    color: {{ $theme['headerText'] }};
    border-bottom: 4pt solid {{ $theme['accent'] }};
}
.cover-hero h1 {
    margin: 0;
    font-family: {{ $theme['displayFont'] }};
    font-size: {{ $isMy ? '24pt' : '27pt' }};
    line-height: {{ $isMy ? '1.25' : '1.06' }};
    color: {{ $theme['headerText'] }};
}
.cover-hero p {
    max-width: 460pt;
    margin: 9pt 0 0;
    color: {{ $theme['headerMuted'] }};
    font-size: 9pt;
    line-height: 1.45;
}
.cover-meta-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 16pt;
    border-top: 0.6pt solid {{ $theme['accent'] }};
}
.cover-meta-table td {
    padding-top: 9pt;
    color: {{ $theme['headerMuted'] }};
    font-size: 7.5pt;
    vertical-align: top;
}
.cover-meta-table strong {
    display: block;
    margin-top: 2pt;
    color: {{ $theme['headerText'] }};
    font-size: 9pt;
}
.cover-body {
    margin-top: 12pt;
}
.cover-index-title {
    margin: 12pt 0 5pt;
    color: {{ $theme['muted'] }};
    font-size: {{ $isMy ? '6.6pt' : '6pt' }};
    font-weight: bold;
    letter-spacing: {{ $isMy ? '0' : '1pt' }};
    text-transform: {{ $isMy ? 'none' : 'uppercase' }};
}
.cover-index-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
}
.cover-index-table td {
    width: 25%;
    padding: 5pt 7pt;
    border: 0.6pt solid {{ $theme['grid'] }};
    background-color: {{ $theme['noteBg'] }};
    vertical-align: top;
}
.cover-index-num {
    color: {{ $theme['muted'] }};
    font-size: 5.5pt;
    font-weight: bold;
}
.cover-index-name {
    display: block;
    margin-top: 1pt;
    font-family: {{ $theme['displayFont'] }};
    font-size: 8.5pt;
    font-weight: bold;
    color: {{ $theme['ink'] }};
}
.cover-index-count {
    display: block;
    margin-top: 1.5pt;
    color: {{ $theme['accent'] }};
    font-size: 5.6pt;
    font-weight: bold;
}
.cover-index-focus {
    display: block;
    margin-top: 1.5pt;
    color: {{ $theme['muted'] }};
    font-size: 5.2pt;
}
.month-page {
    page-break-after: always;
}
.month-page.is-last {
    page-break-after: auto;
}
.month-page-head {
    width: 100%;
    border-collapse: collapse;
    margin-top: 4pt;
    margin-bottom: 7pt;
    border-bottom: 2pt solid {{ $theme['accent'] }};
}
.month-page-head td {
    padding-bottom: 5pt;
    vertical-align: bottom;
}
.month-page-head h2 {
    margin: 0;
    font-family: {{ $theme['displayFont'] }};
    font-size: {{ $isMy ? '19pt' : '21pt' }};
    line-height: {{ $isMy ? '1.25' : '1.05' }};
    color: {{ $theme['ink'] }};
}
.month-page-vision {
    width: 48%;
    text-align: right;
    color: {{ $theme['muted'] }};
    font-size: 7pt;
    line-height: 1.38;
}
.month-page-vision strong {
    display: block;
    color: {{ $theme['accent'] }};
    font-size: {{ $isMy ? '6pt' : '5.5pt' }};
    letter-spacing: {{ $isMy ? '0' : '0.6pt' }};
    text-transform: {{ $isMy ? 'none' : 'uppercase' }};
}
.spread-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
}
.spread-cal-col {
    width: 63%;
    vertical-align: top;
    padding-right: 7pt;
}
.spread-agenda-col {
    width: 37%;
    vertical-align: top;
}
.agenda-box {
    border: 0.6pt solid {{ $theme['grid'] }};
    border-top: 2pt solid {{ $theme['accent'] }};
    background-color: {{ $theme['noteBg'] }};
    padding: 6pt 7pt;
}
.agenda-box-head {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 5pt;
    border-bottom: 0.5pt solid {{ $theme['grid'] }};
}
.agenda-box-head td {
    padding-bottom: 3pt;
    font-size: {{ $isMy ? '6.6pt' : '6pt' }};
    font-weight: bold;
    color: {{ $theme['muted'] }};
    letter-spacing: {{ $isMy ? '0' : '0.7pt' }};
    text-transform: {{ $isMy ? 'none' : 'uppercase' }};
}
.agenda-box-count {
    text-align: right;
    color: {{ $theme['accent'] }} !important;
}
.agenda-list-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0 4pt;
}
.agenda-entry {
    padding: 4pt 6pt;
    background-color: {{ $theme['paper'] }};
    border: 0.4pt solid {{ $theme['grid'] }};
    border-left: 2.5pt solid {{ $theme['accent'] }};
}
.agenda-entry-meta {
    font-size: 5.5pt;
    color: {{ $theme['muted'] }};
    margin-bottom: 1pt;
}
.agenda-entry-date {
    font-weight: bold;
    color: {{ $theme['accent'] }};
}
.agenda-entry-title {
    font-size: {{ $isMy ? '6.5pt' : '6.3pt' }};
    font-weight: bold;
    color: {{ $theme['ink'] }};
}
.agenda-entry-details {
    margin-top: 1pt;
    font-size: 5.6pt;
    color: {{ $theme['muted'] }};
    line-height: 1.3;
}
.agenda-empty-note {
    color: {{ $theme['muted'] }};
    font-size: 6pt;
    font-style: italic;
    margin: 0 0 6pt;
}
.ruled-line {
    border-bottom: 0.4pt dashed {{ $theme['grid'] }};
    height: 14pt;
}
.monthly-notes-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
    margin-top: 7pt;
}
.monthly-notes-table td {
    width: 50%;
    height: {{ $isLandscape ? '56pt' : '64pt' }};
    padding: 5.5pt 7pt;
    border: 0.6pt solid {{ $theme['grid'] }};
    border-top: 2pt solid {{ $theme['accent'] }};
    background-color: {{ $theme['noteBg'] }};
    vertical-align: top;
}
.monthly-notes-table h3 {
    margin: 0 0 3pt;
    color: {{ $theme['muted'] }};
    font-size: {{ $isMy ? '6.2pt' : '5.5pt' }};
    letter-spacing: {{ $isMy ? '0' : '0.7pt' }};
    text-transform: {{ $isMy ? 'none' : 'uppercase' }};
}
.monthly-notes-table p {
    margin: 0;
    color: {{ $theme['ink'] }};
    font-size: 6.2pt;
    line-height: {{ $isMy ? '1.45' : '1.35' }};
}
</style>
</head>
<body>
<section class="cover-page">
    @include('pdf.partials.theme-ribbon')
    <div class="cover-hero">
        <p class="kicker">{{ $i18n['monthly_detailed_planner'] }} · {{ $year }}</p>
        <h1>{{ $planner['displayTitle'] }}</h1>
        @if ($planner['displaySubtitle'])
            <p>{{ $planner['displaySubtitle'] }}</p>
        @endif
        <table class="cover-meta-table">
            <tr>
                <td style="width: 50%;">
                    <span>{{ $i18n['prepared_for'] }}</span>
                    <strong>{{ $planner['owner'] ?: $i18n['personal_workspace'] }}</strong>
                </td>
                <td style="width: 50%; text-align: right;">
                    <span>{{ $i18n['format'] }}</span>
                    <strong>{{ strtoupper($paperSize) }} · {{ ucfirst($orientation) }} · {{ $i18n['monthly_spreads_suffix'] }}</strong>
                </td>
            </tr>
        </table>
    </div>

    <div class="cover-body">
        @include('pdf.partials.notes-legend', ['firstHeading' => $i18n['yearly_focus']])

        <p class="cover-index-title">{{ $i18n['year_at_a_glance'] }}</p>
        <table class="cover-index-table">
            @foreach (array_chunk($months, $isLandscape ? 4 : 3) as $indexRow)
                <tr>
                    @foreach ($indexRow as $mItem)
                        <td style="border-top: 2pt solid {{ $mItem['seasonColor'] }};">
                            <span class="cover-index-num"><span class="season-tag" style="background-color: {{ $mItem['seasonColor'] }};">{{ $mItem['seasonLabel'] }}</span> {{ $mItem['number'] }}</span>
                            <span class="cover-index-name">{{ $mItem['name'] }}</span>
                            <span class="cover-index-count">{{ $mItem['entryCount'] }} {{ $mItem['entryCount'] === 1 ? $i18n['entry_singular'] : $i18n['entry_plural'] }}</span>
                            @if (!empty($mItem['monthlyNote']['focus']))
                                <span class="cover-index-focus">{{ \Illuminate\Support\Str::limit($mItem['monthlyNote']['focus'], 34) }}</span>
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </table>
    </div>
</section>

@foreach ($months as $mIdx => $month)
    @php
        $weeks = max(4, $month['weekCount']);
        if ($isLandscape) {
            $calBudget = $availH - 166;
            $cellH = max(22, (int) floor(($calBudget - 18) / $weeks));
            $maxEv = $cellH >= 48 ? 3 : 2;
            $maxAgenda = 9;
        } else {
            $calBudget = (int) floor(($availH - 310) * 0.60);
            $cellH = max(18, (int) floor(($calBudget - 16) / $weeks));
            $maxEv = $cellH >= 38 ? 3 : 2;
            $maxAgenda = 8;
        }
        $agendaItems = array_slice($month['agenda'], 0, $maxAgenda);
        $extraAgenda = count($month['agenda']) - count($agendaItems);
        $mNote = $month['monthlyNote'];
    @endphp
    <section class="month-page {{ $mIdx === 11 ? 'is-last' : '' }}">
        @include('pdf.partials.theme-ribbon')
        <table class="month-page-head">
            <tr>
                <td>
                    <p class="kicker" style="margin-bottom: 2pt;"><span class="season-tag" style="background-color: {{ $month['seasonColor'] }};">{{ $month['seasonLabel'] }}</span> {{ $i18n['month_label'] }} {{ $month['number'] }} · {{ $year }}</p>
                    <h2>{{ $month['name'] }}</h2>
                </td>
                <td class="month-page-vision">
                    <div><strong>{{ $i18n['month_focus'] }}</strong></div>
                    <div>{{ $mNote['focus'] ?: $i18n['month_focus_placeholder'] }}</div>
                </td>
            </tr>
        </table>

        @if ($isLandscape)
            <table class="spread-table">
                <tr>
                    <td class="spread-cal-col">
                        @include('pdf.partials.month-card', [
                            'month' => $month,
                            'cellHeight' => $cellH,
                            'maxEvents' => $maxEv,
                            'showDetails' => $cellH >= 46,
                            'hideCardHead' => true,
                            'weekdayFont' => '6pt',
                            'dayNumFont' => '7pt',
                            'chipFont' => $isMy ? '5.4pt' : '5pt',
                            'titleCharLimit' => 24,
                        ])
                    </td>
                    <td class="spread-agenda-col">
                        <div class="agenda-box">
                            <table class="agenda-box-head">
                                <tr>
                                    <td>{{ $i18n['month_agenda'] }}</td>
                                    <td class="agenda-box-count">{{ count($month['agenda']) }} {{ $i18n['items_count'] }}</td>
                                </tr>
                            </table>
                            @if (empty($agendaItems))
                                <p class="agenda-empty-note">{{ $i18n['no_month_entries'] }}</p>
                                @for ($r = 0; $r < 6; $r++)
                                    <div class="ruled-line"></div>
                                @endfor
                            @else
                                <table class="agenda-list-table">
                                    @foreach ($agendaItems as $entry)
                                        <tr>
                                            <td class="agenda-entry" style="border-left: 2.5pt {{ $entry['kind'] === 'holiday' ? 'dashed' : 'solid' }} {{ $entry['color'] }};">
                                                <div class="agenda-entry-meta">
                                                    <span class="agenda-entry-date">{{ $entry['shortDate'] }}</span>
                                                    @if ($entry['categoryName'])
                                                        · {{ $entry['categoryName'] }}
                                                    @endif
                                                </div>
                                                <div class="agenda-entry-title">{{ \Illuminate\Support\Str::limit($entry['title'], 56) }}</div>
                                                @if (!empty($entry['details']))
                                                    <div class="agenda-entry-details">{{ \Illuminate\Support\Str::limit($entry['details'], 85) }}</div>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </table>
                                @if ($extraAgenda > 0)
                                    <div class="chip-more" style="margin-top: 3pt;">{{ $i18n['more_prefix'] }}{{ $extraAgenda }} {{ $i18n['more_suffix'] }}</div>
                                @endif
                            @endif
                        </div>
                    </td>
                </tr>
            </table>
        @else
            @include('pdf.partials.month-card', [
                'month' => $month,
                'cellHeight' => $cellH,
                'maxEvents' => $maxEv,
                'showDetails' => $cellH >= 42,
                'hideCardHead' => true,
                'weekdayFont' => '6pt',
                'dayNumFont' => '6.8pt',
                'chipFont' => $isMy ? '5.4pt' : '5pt',
                'titleCharLimit' => 24,
            ])

            <div class="agenda-box" style="margin-top: 7pt;">
                <table class="agenda-box-head">
                    <tr>
                        <td>{{ $i18n['month_agenda'] }}</td>
                        <td class="agenda-box-count">{{ count($month['agenda']) }} {{ $i18n['items_count'] }}</td>
                    </tr>
                </table>
                @if (empty($agendaItems))
                    <p class="agenda-empty-note">{{ $i18n['no_month_entries'] }}</p>
                    @for ($r = 0; $r < 4; $r++)
                        <div class="ruled-line"></div>
                    @endfor
                @else
                    <table class="agenda-list-table">
                        @foreach ($agendaItems as $entry)
                            <tr>
                                <td class="agenda-entry" style="border-left: 2.5pt {{ $entry['kind'] === 'holiday' ? 'dashed' : 'solid' }} {{ $entry['color'] }};">
                                    <div class="agenda-entry-meta">
                                        <span class="agenda-entry-date">{{ $entry['shortDate'] }}</span>
                                        @if ($entry['categoryName'])
                                            · {{ $entry['categoryName'] }}
                                        @endif
                                    </div>
                                    <div class="agenda-entry-title">{{ \Illuminate\Support\Str::limit($entry['title'], 72) }}</div>
                                    @if (!empty($entry['details']))
                                        <div class="agenda-entry-details">{{ \Illuminate\Support\Str::limit($entry['details'], 110) }}</div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </table>
                    @if ($extraAgenda > 0)
                        <div class="chip-more" style="margin-top: 3pt;">{{ $i18n['more_prefix'] }}{{ $extraAgenda }} {{ $i18n['more_suffix'] }}</div>
                    @endif
                @endif
            </div>
        @endif

        <table class="monthly-notes-table">
            <tr>
                <td>
                    <h3>{{ $i18n['month_goals'] }}</h3>
                    @if (!empty($mNote['goals']))
                        <p>{!! nl2br(e($mNote['goals'])) !!}</p>
                    @else
                        <div class="ruled-line"></div>
                        <div class="ruled-line"></div>
                    @endif
                </td>
                <td>
                    <h3>{{ $i18n['month_notes'] }}</h3>
                    @if (!empty($mNote['notes']))
                        <p>{!! nl2br(e($mNote['notes'])) !!}</p>
                    @else
                        <div class="ruled-line"></div>
                        <div class="ruled-line"></div>
                    @endif
                </td>
            </tr>
        </table>

        @if (!empty($categories) || !empty($planner['holidays']))
            <div class="legend-bar">
                <strong style="margin-right: 6pt;">{{ $i18n['legend'] }}:</strong>
                @foreach ($categories as $category)
                    <span class="legend-item">
                        <span style="color: {{ $category['color'] }}; font-weight: bold;">●</span> {{ $category['name'] }}
                    </span>
                @endforeach
                @if (!empty($planner['holidays']))
                    <span class="legend-item">
                        <span style="color: #d78b58; font-weight: bold;">●</span> {{ $i18n['public_holidays'] }}
                    </span>
                @endif
            </div>
        @endif
    </section>
@endforeach
</body>
</html>
