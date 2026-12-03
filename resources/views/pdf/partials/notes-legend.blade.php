<table class="notes-table">
    <tr>
        <td>
            <h3>{{ $firstHeading ?? 'Yearly focus' }}</h3>
            <p class="{{ empty($planner['vision']) ? 'notes-empty' : '' }}">{{ $planner['vision'] ?: '—' }}</p>
        </td>
        <td>
            <h3>General notes</h3>
            <p class="{{ empty($planner['notes']) ? 'notes-empty' : '' }}">{{ $planner['notes'] ?: '—' }}</p>
        </td>
        <td>
            <h3>Key milestones</h3>
            <p class="{{ empty($planner['milestones']) ? 'notes-empty' : '' }}">{{ $planner['milestones'] ?: '—' }}</p>
        </td>
    </tr>
</table>
@if (!empty($categories) || !empty($planner['holidays']))
    <div class="legend-bar">
        <strong style="margin-right: 6pt;">Legend:</strong>
        @foreach ($categories as $category)
            <span class="legend-item">
                <span class="legend-dot" style="background: {{ $category['color'] }};"></span>{{ $category['name'] }}
            </span>
        @endforeach
        @if (!empty($planner['holidays']))
            <span class="legend-item">
                <span class="legend-dot" style="background: #d78b58;"></span>Public holidays
            </span>
        @endif
    </div>
@endif
