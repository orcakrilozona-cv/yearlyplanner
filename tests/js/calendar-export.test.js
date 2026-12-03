import test from 'node:test';
import assert from 'node:assert/strict';
import { buildCalendarIcs } from '../../resources/js/calendar-export.js';

test('builds an importable all-day calendar with events and holidays', () => {
    const calendar = buildCalendarIcs({
        year: 2026,
        title: 'Focus Year',
        generatedAt: '2026-01-01T00:00:00.000Z',
        events: [{
            id: 'planning-1',
            date: '2026-01-05',
            endDate: '2026-01-07',
            title: 'Planning, kickoff',
            details: 'Bring roadmap; notes',
        }],
        holidays: [{
            date: '2026-01-01',
            title: "New Year's Day",
            color: '#d78b58',
        }],
    });

    assert.match(calendar, /^BEGIN:VCALENDAR\r\n/);
    assert.match(calendar, /VERSION:2\.0\r\n/);
    assert.match(calendar, /X-WR-CALNAME:Focus Year\r\n/);
    assert.match(calendar, /UID:event-planning-1-20260105@yearlyplanner\.local\r\n/);
    assert.match(calendar, /DTSTART;VALUE=DATE:20260105\r\n/);
    assert.match(calendar, /DTEND;VALUE=DATE:20260108\r\n/);
    assert.match(calendar, /SUMMARY:Planning\\, kickoff\r\n/);
    assert.match(calendar, /DESCRIPTION:Bring roadmap\\; notes\r\n/);
    assert.match(calendar, /X-YEARLY-PLANNER-KIND:HOLIDAY\r\n/);
    assert.match(calendar, /DTEND;VALUE=DATE:20260102\r\n/);
    assert.match(calendar, /END:VCALENDAR\r\n$/);
});

test('skips malformed calendar records without creating invalid dates', () => {
    const calendar = buildCalendarIcs({
        year: 2026,
        generatedAt: '2026-01-01T00:00:00.000Z',
        events: [
            { date: '2026-02-30', title: 'Invalid' },
            { date: '2026-02-01', title: 'Valid' },
        ],
        holidays: [{ date: 'not-a-date', title: 'Invalid holiday' }],
    });

    assert.doesNotMatch(calendar, /SUMMARY:Invalid/);
    assert.match(calendar, /SUMMARY:Valid\r\n/);
});
