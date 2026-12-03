@php
    $isMy = ($lang ?? 'en') === 'my';
    $availH = $pageBounds['height'];
    $page1QuarterH = (int) floor(($availH - 138) / 2);
    $page2QuarterH = (int) floor(($availH - 170) / 2);
    $cellH1 = max(11, (int) floor(($page1QuarterH - 68) / 6) - 3);
    $cellH2 = max(11, (int) floor(($page2QuarterH - 68) / 6) - 3);
    $maxEvents1 = $cellH1 >= 26 ? 3 : ($cellH1 >= 15 ? 2 : 1);
    $maxEvents2 = $cellH2 >= 26 ? 3 : ($cellH2 >= 15 ? 2 : 1);
    $maxHighlights = $isLandscape ? 6 : 8;
    $pages = [
        ['quarters' => array_slice($quarters, 0, 2), 'cellH' => $cellH1, 'maxEvents' => $maxEvents1, 'withHeader' => true, 'withNotes' => false],
        ['quarters' => array_slice($quarters, 2, 2), 'cellH' => $cellH2, 'maxEvents' => $maxEvents2, 'withHeader' => false, 'withNotes' => true],
    ];
@endphp
<!doctype html>
<html lang="{{ $lang }}">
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
    margin-top: 7pt;
    padding: 6pt 7pt;
    border: 0.6pt solid {{ $theme['grid'] }};
    background-color: {{ $theme['noteBg'] }};
}
.quarter-box-first {
    margin-top: 0;
}
.quarter-head {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 4pt;
    border-bottom: 1.4pt solid {{ $theme['accent'] }};
}
.quarter-head td {
    padding-bottom: 2.5pt;
    vertical-align: baseline;
}
.quarter-head h2 {
    margin: 0;
    color: {{ $theme['accent'] }};
    font-family: {{ $theme['displayFont'] }};
    font-size: 11pt;
}
.quarter-focus-inline {
    color: {{ $theme['ink'] }};
    font-size: 6.5pt;
    padding-left: 8pt;
}
.quarter-range {
    text-align: right;
    color: {{ $theme['muted'] }};
    font-size: 6.5pt;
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
    padding: 0 3pt;
}
.quarter-months > tbody > tr > td:first-child { padding-left: 0; }
.quarter-months > tbody > tr > td:last-child { padding-right: 0; }
.q-highlights {
    margin-top: 5pt;
    padding-top: 4pt;
    border-top: 0.5pt solid {{ $theme['grid'] }};
}
.q-highlights-title {
    margin: 0 0 3pt;
    color: {{ $theme['muted'] }};
    font-size: {{ $isMy ? '6pt' : '5.3pt' }};
    font-weight: bold;
    letter-spacing: {{ $isMy ? '0' : '0.6pt' }};
    text-transform: {{ $isMy ? 'none' : 'uppercase' }};
}
.q-highlights-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
}
.q-highlights-table td {
    width: 50%;
    padding: 1.5pt 4pt 1.5pt 0;
    vertical-align: top;
}
.q-hi-item {
    padding: 2pt 4pt;
    border-left: 2pt solid {{ $theme['accent'] }};
    background-color: {{ $theme['paper'] }};
    font-size: {{ $isMy ? '5.8pt' : '5.4pt' }};
    color: {{ $theme['ink'] }};
}
.q-hi-date {
    color: {{ $theme['muted'] }};
    font-weight: bold;
    margin-right: 3pt;
}
.q-hi-empty {
    color: {{ $theme['muted'] }};
    font-size: 5.8pt;
    font-style: italic;
}
</style>
</head>
<body>
@foreach ($pages as $pageIdx => $page)
    <div class="quarter-page {{ $pageIdx === count($pages) - 1 ? 'is-last' : '' }}">
        @if ($page['withHeader'])
            @include('pdf.partials.theme-ribbon')
            <table class="doc-header">
                <tr>
                    <td>
                        <p class="kicker">{{ $i18n['quarterly_breakdown'] }} · {{ $year }}</p>
                        <h1 class="doc-title">{{ $planner['displayTitle'] }}</h1>
                        @if ($planner['displaySubtitle'])
                            <p class="doc-subtitle">{{ $planner['displaySubtitle'] }}</p>
                        @endif
                    </td>
                    <td class="doc-header-right">
                        @if ($planner['owner'])
                            <span>{{ $i18n['prepared_for'] }}</span>
                            <strong>{{ $planner['owner'] }}</strong>
                        @endif
                    </td>
                </tr>
            </table>
        @endif

        @foreach ($page['quarters'] as $qLocalIdx => $quarter)
            <section class="quarter-box {{ (!$page['withHeader'] && $qLocalIdx === 0) ? 'quarter-box-first' : '' }}">
                <table class="quarter-head">
                    <tr>
                        <td style="width: 14%;"><h2>{{ $quarter['label'] }}</h2></td>
                        <td class="quarter-focus-inline">
                            @if ($quarter['focus'])
                                <strong>{{ $i18n['quarter_focus'] }}:</strong> {{ \Illuminate\Support\Str::limit($quarter['focus'], 90) }}
                            @endif
                        </td>
                        <td class="quarter-range" style="width: 36%;">{{ $quarter['rangeLabel'] }} ({{ $quarter['entryCount'] }} {{ $i18n['items_count'] }})</td>
                    </tr>
                </table>
                <table class="quarter-months">
                    <tbody>
                        <tr>
                            @foreach ($quarter['months'] as $month)
                                <td style="width: 33.3333%;">
                                    @include('pdf.partials.month-card', [
                                        'month' => $month,
                                        'cellHeight' => $page['cellH'],
                                        'maxEvents' => $page['maxEvents'],
                                        'showDetails' => false,
                                        'dayNumFont' => '5.8pt',
                                        'chipFont' => $isMy ? '4.8pt' : '4.4pt',
                                    ])
                                </td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>

                <div class="q-highlights">
                    <p class="q-highlights-title">{{ $i18n['quarter_highlights'] }}</p>
                    @if (empty($quarter['highlights']))
                        <span class="q-hi-empty">{{ $i18n['no_quarter_entries'] }}</span>
                    @else
                        @php
                            $shownHighlights = array_slice($quarter['highlights'], 0, $maxHighlights);
                            $extraHighlights = count($quarter['highlights']) - count($shownHighlights);
                        @endphp
                        <table class="q-highlights-table">
                            @foreach (array_chunk($shownHighlights, 2) as $hiRow)
                                <tr>
                                    @foreach ($hiRow as $hi)
                                        <td>
                                            <div class="q-hi-item" style="border-left: 2pt {{ $hi['kind'] === 'holiday' ? 'dashed' : 'solid' }} {{ $hi['color'] }}; background-color: {{ $hi['chipBg'] }};">
                                                <span class="q-hi-date">{{ $hi['shortDate'] }}</span>
                                                <span>{{ \Illuminate\Support\Str::limit($hi['title'], 36) }}</span>
                                            </div>
                                        </td>
                                    @endforeach
                                    @if (count($hiRow) === 1)
                                        <td></td>
                                    @endif
                                </tr>
                            @endforeach
                        </table>
                        @if ($extraHighlights > 0)
                            <div class="chip-more" style="margin-top: 2pt;">{{ $i18n['more_prefix'] }}{{ $extraHighlights }} {{ $i18n['more_suffix'] }}</div>
                        @endif
                    @endif
                </div>
            </section>
        @endforeach

        @if ($page['withNotes'])
            @include('pdf.partials.notes-legend')
        @elseif (!empty($categories) || !empty($planner['holidays']))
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
    </div>
@endforeach
</body>
</html>
