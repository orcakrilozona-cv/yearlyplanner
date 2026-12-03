@php
    $availH = $pageBounds['height'];
@endphp
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
@include('pdf.partials.base-styles')
.cover-page {
    page-break-after: always;
}
.cover-hero {
    padding: 28pt 26pt;
    background: {{ $theme['header'] }};
    color: {{ $theme['headerText'] }};
    border-bottom: 4pt solid {{ $theme['accent'] }};
}
.cover-hero h1 {
    margin: 0;
    font-family: {{ $theme['displayFont'] }};
    font-size: 28pt;
    line-height: 1.06;
    color: {{ $theme['headerText'] }};
}
.cover-hero p {
    max-width: 460pt;
    margin: 10pt 0 0;
    color: {{ $theme['headerMuted'] }};
    font-size: 9.5pt;
    line-height: 1.45;
}
.cover-meta-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 18pt;
    border-top: 0.6pt solid {{ $theme['accent'] }};
}
.cover-meta-table td {
    padding-top: 10pt;
    color: {{ $theme['headerMuted'] }};
    font-size: 7.5pt;
    vertical-align: top;
}
.cover-meta-table strong {
    display: block;
    margin-top: 2pt;
    color: {{ $theme['headerText'] }};
    font-size: 9.5pt;
}
.cover-body {
    margin-top: 14pt;
}
.cover-index-title {
    margin: 12pt 0 5pt;
    color: {{ $theme['muted'] }};
    font-size: 6pt;
    font-weight: bold;
    letter-spacing: 1pt;
    text-transform: uppercase;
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
    background: {{ $theme['noteBg'] }};
    vertical-align: middle;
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
    font-size: 5.5pt;
    font-weight: bold;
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
    padding-bottom: 6pt;
    margin-bottom: 8pt;
    border-bottom: 2pt solid {{ $theme['accent'] }};
}
.month-page-head td {
    padding-bottom: 6pt;
    vertical-align: bottom;
}
.month-page-head h2 {
    margin: 0;
    font-family: {{ $theme['displayFont'] }};
    font-size: 22pt;
    line-height: 1;
    color: {{ $theme['ink'] }};
}
.month-page-vision {
    width: 42%;
    text-align: right;
    color: {{ $theme['muted'] }};
    font-size: 7.2pt;
    line-height: 1.35;
}
</style>
</head>
<body>
<div class="page-bg"></div>

<section class="cover-page">
    @include('pdf.partials.theme-ribbon')
    <div class="cover-hero">
        <p class="kicker">Monthly detailed planner · {{ $year }}</p>
        <h1>{{ $planner['title'] ?: 'Untitled year' }}</h1>
        @if ($planner['subtitle'] || $planner['description'])
            <p>{{ $planner['subtitle'] ?: $planner['description'] }}</p>
        @endif
        <table class="cover-meta-table">
            <tr>
                <td style="width: 50%;">
                    <span>Prepared for</span>
                    <strong>{{ $planner['owner'] ?: 'Personal workspace' }}</strong>
                </td>
                <td style="width: 50%; text-align: right;">
                    <span>Format</span>
                    <strong>{{ strtoupper($paperSize) }} · {{ ucfirst($orientation) }} · 12 monthly spreads</strong>
                </td>
            </tr>
        </table>
    </div>

    <div class="cover-body">
        @include('pdf.partials.notes-legend', ['firstHeading' => 'Yearly focus'])

        <p class="cover-index-title">Year at a glance · 12 monthly spreads</p>
        <table class="cover-index-table">
            @foreach (array_chunk($months, $isLandscape ? 4 : 3) as $indexRow)
                <tr>
                    @foreach ($indexRow as $mItem)
                        <td style="border-top: 2pt solid {{ $mItem['seasonColor'] }};">
                            <span class="cover-index-num"><span class="season-tag" style="background: {{ $mItem['seasonColor'] }};">{{ $mItem['seasonLabel'] }}</span>{{ $mItem['number'] }}</span>
                            <span class="cover-index-name">{{ $mItem['name'] }}</span>
                            <span class="cover-index-count">{{ $mItem['entryCount'] }} {{ $mItem['entryCount'] === 1 ? 'entry' : 'entries' }}</span>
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
        $calBudget = $availH - 138;
        $cellH = max(32, (int) floor(($calBudget - 16) / $weeks));
        $maxEv = $cellH >= 75 ? 4 : ($cellH >= 52 ? 3 : 2);
    @endphp
    <section class="month-page {{ $mIdx === 11 ? 'is-last' : '' }}">
        @include('pdf.partials.theme-ribbon')
        <table class="month-page-head" style="margin-top: 5pt;">
            <tr>
                <td>
                    <p class="kicker" style="margin-bottom: 2pt;"><span class="season-tag" style="background: {{ $month['seasonColor'] }};">{{ $month['seasonLabel'] }}</span>Month {{ $month['number'] }} · {{ $year }}</p>
                    <h2>{{ $month['name'] }}</h2>
                </td>
                <td class="month-page-vision">
                    {{ $planner['vision'] ?: $planner['description'] ?: 'Space for the commitments that shape this month.' }}
                </td>
            </tr>
        </table>

        @include('pdf.partials.month-card', [
            'month' => $month,
            'cellHeight' => $cellH,
            'maxEvents' => $maxEv,
            'showDetails' => $cellH >= 60,
            'hideCardHead' => true,
            'weekdayFont' => '6.5pt',
            'dayNumFont' => '7.5pt',
            'chipFont' => '5.4pt',
        ])

        @include('pdf.partials.notes-legend', ['firstHeading' => 'Monthly focus'])
    </section>
@endforeach
</body>
</html>
