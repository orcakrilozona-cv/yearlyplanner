import test from 'node:test';
import assert from 'node:assert/strict';
import {
    DEFAULT_CATEGORIES,
    dateOverlapsYear,
    daysInMonth,
    isValidDate,
    monthBounds,
    normalizeBackup,
    normalizeHolidays,
    normalizePlannerState,
    storageEnvelope,
} from '../../resources/js/planner-state.js';

const defaults = {
    year: 2026,
    weekStart: 'sunday',
    title: 'Planner',
    subtitle: 'Subtitle',
    owner: '',
    description: '',
    vision: '',
    notes: '',
    milestones: '',
    theme: 'executive-minimalist',
    layout: 'matrix',
    paperSize: 'A4',
    orientation: 'landscape',
    categories: DEFAULT_CATEGORIES,
    events: {},
    holidays: [],
    holidayPreset: 'mm',
};

test('validates real dates and leap-year month boundaries', () => {
    assert.equal(isValidDate('2026-02-28'), true);
    assert.equal(isValidDate('2026-02-29'), false);
    assert.equal(daysInMonth(2024, 2), 29);
    assert.deepEqual(monthBounds(2026, 1), { start: '2026-02-01', end: '2026-02-28' });
});

test('recognizes cross-year event overlap without leaking unrelated years', () => {
    assert.equal(dateOverlapsYear('2025-12-20', '2026-01-03', 2026), true);
    assert.equal(dateOverlapsYear('2025-01-01', '2025-12-31', 2026), false);
});

test('normalizes grouped events, IDs, categories, and holiday dates', () => {
    const state = normalizePlannerState({
        year: 2026,
        categories: [{ id: 'work', name: 'Work', color: '#5877A5' }],
        events: {
            '2026-01-01': [{ id: 'same', date: '2026-01-01', title: 'One', categoryId: 'work' }],
            '2026-01-02': [{ id: 'same', date: '2026-01-02', title: 'Two', categoryId: 'missing' }],
        },
        holidays: [
            { date: '2026-01-01', title: 'New Year', color: '#D78B58' },
            { date: '2025-01-01', title: 'Wrong year', color: '#D78B58' },
        ],
        holiday_preset: 'us',
    }, defaults);

    const events = Object.values(state.events).flat();
    assert.equal(events.length, 2);
    assert.notEqual(events[0].id, events[1].id);
    assert.equal(events[1].categoryId, 'work');
    assert.deepEqual(state.holidays, [{ date: '2026-01-01', title: 'New Year', color: '#d78b58' }]);
    assert.equal(state.holidayPreset, 'us');
});

test('creates a versioned storage envelope without derived holidays', () => {
    const envelope = storageEnvelope({ ...defaults, holidays: [{ date: '2026-01-01' }] });
    assert.equal(envelope.version, 2);
    assert.equal('holidays' in envelope.state, false);
});

test('rejects malformed backups and accepts versioned backups', () => {
    assert.throws(() => normalizeBackup({ year: 2026 }, defaults), /missing planner collections/);
    const backup = normalizeBackup({
        version: 2,
        state: {
            ...defaults,
            categories: [{ id: 'work', name: 'Work', color: '#5877a5' }],
            events: [{ date: '2026-01-01', title: 'Valid event', categoryId: 'work' }],
        },
    }, defaults);
    assert.equal(Object.values(backup.events).flat().length, 1);
});

test('drops malformed holiday records from API data', () => {
    assert.deepEqual(normalizeHolidays([
        { date: '2026-02-30', title: 'Invalid', color: '#ffffff' },
        { date: '2026-02-01', title: 'Valid', color: '#ffffff' },
    ], 2026), [{ date: '2026-02-01', title: 'Valid', color: '#ffffff' }]);
});

test('normalizes language, monthlyNotes, and quarterlyNotes safely', () => {
    const state = normalizePlannerState({
        language: 'my',
        monthlyNotes: {
            '01': { focus: 'Focus Jan', goals: 'Goal 1', notes: 'Note 1' },
        },
        quarterlyNotes: {
            Q1: { focus: 'Q1 Focus', notes: 'Q1 Note' },
        },
    }, defaults);

    assert.equal(state.language, 'my');
    assert.deepEqual(state.monthlyNotes['01'], { focus: 'Focus Jan', goals: 'Goal 1', notes: 'Note 1' });
    assert.deepEqual(state.monthlyNotes['12'], { focus: '', goals: '', notes: '' });
    assert.deepEqual(state.quarterlyNotes.Q1, { focus: 'Q1 Focus', notes: 'Q1 Note' });
});

test('defaults weekStart to sunday and holidayPreset to mm while preserving explicit choices', () => {
    const fresh = normalizePlannerState({}, defaults);
    assert.equal(fresh.weekStart, 'sunday');
    assert.equal(fresh.holidayPreset, 'mm');

    const explicitNoOverlay = normalizePlannerState({ weekStart: 'monday', holidayPreset: '' }, defaults);
    assert.equal(explicitNoOverlay.weekStart, 'monday');
    assert.equal(explicitNoOverlay.holidayPreset, '');
});
