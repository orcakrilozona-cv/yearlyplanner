@php
    $cols = $isLandscape ? 4 : 3;
    $rows = (int) ceil(12 / $cols);
    $availH = $pageBounds['height'];
    $reservedH = $isLandscape ? 136 : 148;
    $cardH = (int) floor(($availH - $reservedH - (($rows - 1) * 5)) / $rows);
    $cellHeight = max(10, (int) floor(($cardH - 30) / 6) - 4);
    $maxEvents = $cellHeight >= 22 ? 3 : ($cellHeight >= 14 ? 2 : 1);
    $monthRows = array_chunk($months, $cols);
@endphp
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
@include('pdf.partials.base-styles')
.matrix-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
    margin-top: 8pt;
}
.matrix-cell {
    vertical-align: top;
    padding: 0 3pt 4pt 3pt;
}
.matrix-table .cal-table td {
    padding: 1pt 2pt;
}
.matrix-cell.is-first { padding-left: 0; }
.matrix-cell.is-last { padding-right: 0; }
.matrix-row-last .matrix-cell { padding-bottom: 0; }
</style>
</head>
<body>
<div class="page-bg"></div>

@include('pdf.partials.theme-ribbon')
<table class="doc-header">
    <tr>
        <td>
            <p class="kicker">Yearly planner · {{ $year }}</p>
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

<table class="matrix-table">
    @foreach ($monthRows as $rowIdx => $rowMonths)
        <tr class="{{ $rowIdx === count($monthRows) - 1 ? 'matrix-row-last' : '' }}">
            @foreach ($rowMonths as $colIdx => $month)
                <td
                    class="matrix-cell {{ $colIdx === 0 ? 'is-first' : '' }} {{ $colIdx === count($rowMonths) - 1 ? 'is-last' : '' }}"
                    style="width: {{ round(100 / $cols, 4) }}%;"
                >
                    @include('pdf.partials.month-card', [
                        'month' => $month,
                        'cellHeight' => $cellHeight,
                        'maxEvents' => $maxEvents,
                        'showDetails' => false,
                    ])
                </td>
            @endforeach
        </tr>
    @endforeach
</table>

@include('pdf.partials.notes-legend')
</body>
</html>
