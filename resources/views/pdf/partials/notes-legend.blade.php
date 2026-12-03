<table class="notes-table">
    <tr>
        <td>
            <h3>{{ $firstHeading ?? $i18n['yearly_focus'] }}</h3>
            <p class="{{ empty($planner['vision']) ? 'notes-empty' : '' }}">{!! nl2br(e($planner['vision'] ?: '—')) !!}</p>
        </td>
        <td>
            <h3>{{ $i18n['general_notes'] }}</h3>
            <p class="{{ empty($planner['notes']) ? 'notes-empty' : '' }}">{!! nl2br(e($planner['notes'] ?: '—')) !!}</p>
        </td>
        <td>
            <h3>{{ $i18n['key_milestones'] }}</h3>
            <p class="{{ empty($planner['milestones']) ? 'notes-empty' : '' }}">{!! nl2br(e($planner['milestones'] ?: '—')) !!}</p>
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
