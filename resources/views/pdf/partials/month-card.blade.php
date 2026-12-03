@php
    $cellHeight = $cellHeight ?? 18;
    $maxEvents = $maxEvents ?? 2;
    $showDetails = $showDetails ?? false;
    $chipWrap = $showDetails ? 'white-space: normal;' : 'white-space: nowrap; text-overflow: ellipsis;';
    $chipFont = $chipFont ?? ($showDetails ? '5.4pt' : '4.3pt');
    $dayNumFont = $dayNumFont ?? ($showDetails ? '6.8pt' : '5.5pt');
    $weekdayFont = $weekdayFont ?? ($showDetails ? '6pt' : '5pt');
    $hideCardHead = $hideCardHead ?? false;
@endphp
<div class="month-card" style="border-top: 2pt solid {{ $month['seasonColor'] }};">
    @unless ($hideCardHead)
        <table class="month-card-head">
            <tr>
                <td>{{ $month['name'] }}</td>
                <td class="month-card-num"><span class="season-tag" style="background: {{ $month['seasonColor'] }};">{{ $month['seasonLabel'] }}</span>{{ $month['number'] }}</td>
            </tr>
        </table>
    @endunless
    <table class="cal-table">
        <thead>
            <tr>
                @foreach ($weekdays as $colIdx => $weekday)
                    <th class="{{ in_array($colIdx, $weekendCols, true) ? 'is-weekend' : '' }}" style="font-size: {{ $weekdayFont }};">{{ $weekday }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($month['weeks'] as $week)
                <tr>
                    @foreach ($week as $colIdx => $cell)
                        @php
                            $isWknd = in_array($colIdx, $weekendCols, true);
                            $isXmasDay = $theme['slug'] === 'christmas' && $cell && str_ends_with($cell['date'], '-12-25');
                        @endphp
                        <td class="{{ $isWknd ? 'is-weekend' : '' }} {{ $isXmasDay ? 'is-christmas-day' : '' }}" style="height: {{ $cellHeight }}pt;">
                            @if ($cell)
                                @php
                                    $allItems = [];
                                    foreach ($cell['events'] as $ev) {
                                        $allItems[] = ['kind' => 'event', 'item' => $ev];
                                    }
                                    foreach ($cell['holidays'] as $hol) {
                                        $allItems[] = ['kind' => 'holiday', 'item' => $hol];
                                    }
                                    $shownItems = array_slice($allItems, 0, $maxEvents);
                                    $extraCount = count($allItems) - count($shownItems);
                                @endphp
                                <span class="cal-day-num" style="font-size: {{ $dayNumFont }};">{{ $cell['day'] }}</span>
                                @foreach ($shownItems as $entry)
                                    @php $item = $entry['item']; @endphp
                                    <div
                                        class="chip"
                                        style="border-left: 1.8pt {{ $entry['kind'] === 'holiday' ? 'dashed' : 'solid' }} {{ $item['color'] }}; background: {{ $item['chipBg'] }}; color: {{ $item['chipText'] }}; font-size: {{ $chipFont }}; {{ $chipWrap }}"
                                    >
                                        {{ $item['title'] }}
                                        @if ($showDetails && !empty($item['details']))
                                            <span class="chip-detail">{{ \Illuminate\Support\Str::limit($item['details'], 60) }}</span>
                                        @endif
                                    </div>
                                @endforeach
                                @if ($extraCount > 0)
                                    <div class="chip-more">+{{ $extraCount }} more</div>
                                @endif
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
