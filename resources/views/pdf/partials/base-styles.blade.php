@php
    $isMy = ($lang ?? 'en') === 'my';
@endphp
@page {
    margin: {{ $pageBounds['margin'] }}pt;
    background-color: {{ $theme['paper'] }};
}
* {
    box-sizing: border-box;
}
html, body {
    margin: 0;
    padding: 0;
    color: {{ $theme['ink'] }};
    background-color: {{ $theme['paper'] }};
    font-family: {{ $theme['bodyFont'] }};
    font-size: {{ $isMy ? '7.2pt' : '7pt' }};
    line-height: {{ $isMy ? '1.42' : '1.25' }};
}
.theme-ribbon {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
}
.theme-ribbon td {
    height: 3.5pt;
    padding: 0;
    font-size: 1pt;
    line-height: 1pt;
}
.doc-header {
    width: 100%;
    border-collapse: collapse;
    background-color: {{ $theme['header'] }};
    color: {{ $theme['headerText'] }};
    border-bottom: 2.5pt solid {{ $theme['ribbon'][2] ?? $theme['accent'] }};
}
.doc-header td {
    padding: 9pt 13pt;
    vertical-align: bottom;
}
.doc-header-right {
    width: 28%;
    text-align: right;
    color: {{ $theme['headerMuted'] }};
    font-size: 7pt;
}
.doc-header-right strong {
    display: block;
    color: {{ $theme['headerText'] }};
    font-size: 8pt;
    margin-top: 2pt;
}
.kicker {
    margin: 0 0 3pt;
    color: {{ $theme['accent'] }};
    font-size: {{ $isMy ? '6.6pt' : '6pt' }};
    font-weight: bold;
    letter-spacing: {{ $isMy ? '0' : '1.2pt' }};
    text-transform: {{ $isMy ? 'none' : 'uppercase' }};
}
.doc-title {
    margin: 0;
    font-family: {{ $theme['displayFont'] }};
    font-size: {{ $isMy ? '16pt' : '17pt' }};
    line-height: {{ $isMy ? '1.3' : '1.05' }};
    color: {{ $theme['headerText'] }};
}
.doc-subtitle {
    margin: 4pt 0 0;
    color: {{ $theme['headerMuted'] }};
    font-size: 7.2pt;
    line-height: {{ $isMy ? '1.45' : '1.3' }};
}
.month-card {
    border: 0.6pt solid {{ $theme['grid'] }};
    background-color: {{ $theme['paper'] }};
}
.month-card-head {
    width: 100%;
    border-collapse: collapse;
    background-color: {{ $theme['monthHeaderBg'] }};
    border-bottom: 1.4pt solid {{ $theme['accent'] }};
}
.month-card-head td {
    padding: 3.5pt 5pt;
    font-family: {{ $theme['displayFont'] }};
    font-size: {{ $isMy ? '8.2pt' : '8pt' }};
    font-weight: bold;
    color: {{ $theme['ink'] }};
}
.month-card-num {
    text-align: right;
    color: {{ $theme['muted'] }};
    font-family: {{ $theme['bodyFont'] }};
    font-size: 6pt;
    font-weight: bold;
}
.season-tag {
    display: inline-block;
    padding: 0.5pt 3pt;
    border-radius: 2pt;
    color: #ffffff;
    font-size: {{ $isMy ? '5pt' : '4.5pt' }};
    font-weight: bold;
    letter-spacing: {{ $isMy ? '0' : '0.4pt' }};
    vertical-align: middle;
}
.cal-table td.is-christmas-day {
    background-color: #fdf0d5;
    border-top: 1pt solid #d4a038;
}
.cal-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
}
.cal-table th {
    padding: 2.5pt 1pt;
    border-bottom: 0.4pt solid {{ $theme['grid'] }};
    color: {{ $theme['muted'] }};
    font-size: {{ $isMy ? '5.4pt' : '5pt' }};
    font-weight: bold;
    text-align: center;
    text-transform: {{ $isMy ? 'none' : 'uppercase' }};
}
.cal-table th.is-weekend {
    color: {{ $theme['accent'] }};
}
.cal-table td {
    width: 14.2857%;
    padding: 2pt 2.5pt;
    border-top: 0.35pt solid {{ $theme['grid'] }};
    border-right: 0.35pt solid {{ $theme['grid'] }};
    vertical-align: top;
}
.cal-table td:last-child {
    border-right: 0;
}
.cal-table td.is-weekend {
    background-color: {{ $theme['weekendBg'] }};
}
.cal-day-num {
    display: block;
    font-size: 5.5pt;
    font-weight: bold;
    color: {{ $theme['ink'] }};
    line-height: 1.15;
}
.cal-day-num.muted {
    color: {{ $theme['muted'] }};
}
.chip {
    margin-top: 1.5pt;
    padding: 1pt 2pt;
    border-left: 1.6pt solid {{ $theme['accent'] }};
    background-color: {{ $theme['accentSoft'] }};
    color: {{ $theme['ink'] }};
    font-size: {{ $isMy ? '4.8pt' : '4.3pt' }};
    line-height: {{ $isMy ? '1.3' : '1.15' }};
}
.chip-detail {
    display: block;
    margin-top: 1pt;
    color: {{ $theme['muted'] }};
    font-size: {{ $isMy ? '4.8pt' : '4.5pt' }};
    line-height: {{ $isMy ? '1.3' : '1.2' }};
}
.chip-more {
    margin-top: 1pt;
    color: {{ $theme['accent'] }};
    font-size: 4.3pt;
    font-weight: bold;
}
.notes-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
    margin-top: 6pt;
}
.notes-table td {
    width: 33.333%;
    padding: 5.5pt 7pt;
    border: 0.6pt solid {{ $theme['grid'] }};
    border-top: 2pt solid {{ $theme['accent'] }};
    background-color: {{ $theme['noteBg'] }};
    vertical-align: top;
}
.notes-table h3 {
    margin: 0 0 3pt;
    color: {{ $theme['muted'] }};
    font-size: {{ $isMy ? '6.2pt' : '5.5pt' }};
    letter-spacing: {{ $isMy ? '0' : '0.7pt' }};
    text-transform: {{ $isMy ? 'none' : 'uppercase' }};
}
.notes-table p {
    margin: 0;
    color: {{ $theme['ink'] }};
    font-size: 6.2pt;
    line-height: {{ $isMy ? '1.45' : '1.35' }};
}
.notes-empty {
    color: {{ $theme['muted'] }} !important;
    font-style: italic;
}
.legend-bar {
    margin-top: 5pt;
    padding-top: 4pt;
    border-top: 0.5pt solid {{ $theme['grid'] }};
    color: {{ $theme['muted'] }};
    font-size: {{ $isMy ? '6.2pt' : '5.8pt' }};
}
.legend-item {
    display: inline-block;
    margin-right: 10pt;
}
.legend-dot {
    display: inline-block;
    width: 5pt;
    height: 5pt;
    margin-right: 3pt;
    border-radius: 50%;
    vertical-align: middle;
}
