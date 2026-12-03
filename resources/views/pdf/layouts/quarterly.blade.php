@php
    $availH = $pageBounds['height'];
    $page1QuarterH = (int) floor(($availH - 84) / 2);
    $page2QuarterH = (int) floor(($availH - 108) / 2);
    $cellH1 = max(15, (int) floor(($page1QuarterH - 54) / 6) - 4);
    $cellH2 = max(15, (int) floor(($page2QuarterH - 54) / 6) - 4);
    $maxEvents1 = $cellH1 >= 30 ? 3 : 2;
    $maxEvents2 = $cellH2 >= 30 ? 3 : 2;
    $quarters = array_chunk($months, 3);
    $pages = [
        ['quarters' => array_slice($quarters, 0, 2), 'offset' => 0, 'cellH' => $cellH1, 'maxEvents' => $maxEvents1, 'withHeader' => true, 'withNotes' => false],
        ['quarters' => array_slice($quarters, 2, 2), 'offset' => 2, 'cellH' => $cellH2, 'maxEvents' => $maxEvents2, 'withHeader' => false, 'withNotes' => true],
    ];
@endphp
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
@include('pdf.partials.base-styles')
.quarter-page {
    page-break-after: always;
}
.quarter-page.is-last {
    page-break-after: auto;
}
.quarter-box {
    margin-top: 8pt;
    padding: 7pt 8pt;
    border: 0.6pt solid {{ $theme['grid'] }};
    background: {{ $theme['noteBg'] }};
    page-break-inside: avoid;
}
.quarter-box-first {
    margin-top: 0;
}
.quarter-head {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 6pt;
    border-bottom: 1.4pt solid {{ $theme['accent'] }};
}
.quarter-head td {
    padding-bottom: 3pt;
    vertical-align: baseline;
}
.quarter-head h2 {
    margin: 0;
    color: {{ $theme['accent'] }};
    font-family: {{ $theme['displayFont'] }};
    font-size: 11.5pt;
}
.quarter-range {
    text-align: right;
    color: {{ $theme['muted'] }};
    font-size: 6.8pt;
    font-weight: bold;
}
.quarter-months {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
}
.quarter-months > tbody > tr > td {
    width: 33.3333%;
    vertical-align: top;
    padding: 0 3.5pt;
}
.quarter-months > tbody > tr > td:first-child { padding-left: 0; }
.quarter-months > tbody > tr > td:last-child { padding-right: 0; }
</style>
</head>
<body>
<div class="page-bg"></div>

@foreach ($pages as $pageIdx => $page)
    <div class="quarter-page {{ $pageIdx === count($pages) - 1 ? 'is-last' : '' }}">
        @if ($page['withHeader'])
            @include('pdf.partials.theme-ribbon')
            <table class="doc-header">
                <tr>
                    <td>
                        <p class="kicker">Quarterly breakdown · {{ $year }}</p>
                        <h1 class="doc-title">{{ $planner['title'] ?: 'Untitled year' }}</h1>
                        @if ($planner['subtitle'] || $planner['description'])
                            <p class="doc-subtitle">{{ $planner['subtitle'] ?: $planner['description'] }}</p>
                        @endif
                    </td>
                    <td class="doc-header-right">
                        @if ($planner['owner'])
                            <span>Prepared for</span>
                            <strong>{{ $planner['owner'] }}</strong>
                        @endif
                    </td>
                </tr>
            </table>
        @endif

        @foreach ($page['quarters'] as $qLocalIdx => $quarterMonths)
            @php $qNumber = $page['offset'] + $qLocalIdx + 1; @endphp
            <section class="quarter-box {{ (!$page['withHeader'] && $qLocalIdx === 0) ? 'quarter-box-first' : '' }}">
                <table class="quarter-head">
                    <tr>
                        <td><h2>Q{{ $qNumber }}</h2></td>
                        <td class="quarter-range">{{ $quarterMonths[0]['name'] }} — {{ $quarterMonths[2]['name'] }} · {{ $year }}</td>
                    </tr>
                </table>
                <table class="quarter-months">
                    <tbody>
                        <tr>
                            @foreach ($quarterMonths as $month)
                                <td>
                                    @include('pdf.partials.month-card', [
                                        'month' => $month,
                                        'cellHeight' => $page['cellH'],
                                        'maxEvents' => $page['maxEvents'],
                                        'showDetails' => false,
                                        'dayNumFont' => '6pt',
                                        'chipFont' => '4.6pt',
                                    ])
                                </td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            </section>
        @endforeach

        @if ($page['withNotes'])
            @include('pdf.partials.notes-legend')
        @endif
    </div>
@endforeach
</body>
</html>
