export const STORAGE_VERSION = 2;
export const MIN_YEAR = 1900;
export const MAX_YEAR = 2200;
export const MAX_BACKUP_BYTES = 5 * 1024 * 1024;

export const DEFAULT_CATEGORIES = [
    { id: 'work', name: 'Work', color: '#5877a5' },
    { id: 'personal', name: 'Personal', color: '#a7644f' },
    { id: 'milestone', name: 'Milestones', color: '#78917d' },
];

const ID_PATTERN = /^[a-zA-Z0-9_-]+$/;
const PRESET_PATTERN = /^[a-z0-9_-]+$/;
const COLOR_PATTERN = /^#[0-9a-fA-F]{6}$/;
const DATE_PATTERN = /^\d{4}-\d{2}-\d{2}$/;

export function isValidYear(value) {
    return Number.isInteger(Number(value)) && Number(value) >= MIN_YEAR && Number(value) <= MAX_YEAR;
}

export function normalizeYear(value, fallback = new Date().getFullYear()) {
    const year = Number(value);
    return isValidYear(year) ? year : (isValidYear(fallback) ? Number(fallback) : new Date().getFullYear());
}

export function isValidDate(value) {
    if (typeof value !== 'string' || !DATE_PATTERN.test(value)) return false;
    const [year, month, day] = value.split('-').map(Number);
    const date = new Date(Date.UTC(year, month - 1, day));
    return date.getUTCFullYear() === year && date.getUTCMonth() === month - 1 && date.getUTCDate() === day;
}

export function dateKey(year, month, day) {
    return `${Number(year)}-${String(Number(month)).padStart(2, '0')}-${String(Number(day)).padStart(2, '0')}`;
}

export function daysInMonth(year, month) {
    return new Date(Date.UTC(Number(year), Number(month), 0)).getUTCDate();
}

export function monthBounds(year, monthIndex) {
    const month = Number(monthIndex) + 1;
    return {
        start: dateKey(year, month, 1),
        end: dateKey(year, month, daysInMonth(year, month)),
    };
}

export function dateOverlapsYear(start, end = start, year) {
    if (!isValidDate(start) || !isValidDate(end) || end < start) return false;
    return end >= `${Number(year)}-01-01` && start <= `${Number(year)}-12-31`;
}

export function normalizeColor(value, fallback = '#5877a5') {
    return typeof value === 'string' && COLOR_PATTERN.test(value.trim()) ? value.trim().toLowerCase() : fallback;
}

export function createId() {
    if (typeof globalThis.crypto?.randomUUID === 'function') return globalThis.crypto.randomUUID();
    return `${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 10)}`;
}

function cleanText(value, maxLength) {
    return typeof value === 'string' ? value.trim().slice(0, maxLength) : '';
}

function normalizeId(value, usedIds) {
    const id = typeof value === 'string' ? value.trim().slice(0, 40) : '';
    if (!ID_PATTERN.test(id) || usedIds.has(id)) return createUniqueId(usedIds);
    usedIds.add(id);
    return id;
}

function createUniqueId(usedIds) {
    let id = createId();
    while (usedIds.has(id)) id = createId();
    usedIds.add(id);
    return id;
}

export function normalizeCategories(input, fallback = DEFAULT_CATEGORIES) {
    const categories = Array.isArray(input) ? input : [];
    const usedIds = new Set();
    const normalized = categories.slice(0, 20).reduce((result, category) => {
        if (!category || typeof category !== 'object') return result;
        const name = cleanText(category.name, 40);
        if (!name) return result;
        result.push({
            id: normalizeId(category.id, usedIds),
            name,
            color: normalizeColor(category.color),
        });
        return result;
    }, []);

    if (normalized.length > 0) return normalized;
    return fallback.map((category) => ({
        id: category.id,
        name: category.name,
        color: normalizeColor(category.color),
    }));
}

function flattenEvents(input) {
    if (Array.isArray(input)) return input;
    if (!input || typeof input !== 'object') return [];
    return Object.values(input).flatMap((events) => Array.isArray(events) ? events : []);
}

export function normalizeEvents(input, categories = DEFAULT_CATEGORIES, strict = false) {
    const events = flattenEvents(input);
    const categoryIds = new Set(categories.map((category) => category.id));
    const usedIds = new Set();
    const normalized = [];

    events.slice(0, 1000).forEach((event, index) => {
        if (!event || typeof event !== 'object') {
            if (strict) throw new Error(`Backup event ${index + 1} is invalid.`);
            return;
        }
        const date = typeof event.date === 'string' ? event.date : '';
        const endDate = event.endDate || date;
        const title = cleanText(event.title, 160);
        if (!isValidDate(date) || !isValidDate(endDate) || endDate < date || !title) {
            if (strict) throw new Error(`Backup event ${index + 1} has an invalid date or title.`);
            return;
        }
        const requestedCategory = typeof event.categoryId === 'string' ? event.categoryId : '';
        normalized.push({
            id: normalizeId(event.id, usedIds),
            date,
            endDate,
            title,
            details: cleanText(event.details, 800),
            categoryId: categoryIds.has(requestedCategory) ? requestedCategory : categories[0].id,
        });
    });

    return normalized;
}

export function groupEvents(events) {
    return events.reduce((grouped, event) => {
        (grouped[event.date] ||= []).push(event);
        return grouped;
    }, {});
}

export function normalizeHolidays(input, year) {
    if (!Array.isArray(input)) return [];
    return input.slice(0, 500).reduce((result, holiday) => {
        if (!holiday || typeof holiday !== 'object' || !isValidDate(holiday.date) || !holiday.date.startsWith(`${year}-`)) return result;
        const title = cleanText(holiday.title, 160);
        if (!title) return result;
        result.push({ date: holiday.date, title, color: normalizeColor(holiday.color, '#d78b58') });
        return result;
    }, []);
}

export function defaultMonthlyNotes() {
    const map = {};
    for (let m = 1; m <= 12; m += 1) {
        map[String(m).padStart(2, '0')] = { focus: '', goals: '', notes: '' };
    }
    return map;
}

export function defaultQuarterlyNotes() {
    return {
        Q1: { focus: '', notes: '' },
        Q2: { focus: '', notes: '' },
        Q3: { focus: '', notes: '' },
        Q4: { focus: '', notes: '' },
    };
}

export function normalizeMonthlyNotes(input) {
    const base = defaultMonthlyNotes();
    if (!input || typeof input !== 'object') return base;
    for (let m = 1; m <= 12; m += 1) {
        const key = String(m).padStart(2, '0');
        const entry = input[key] || input[String(m)] || input[String(m - 1)];
        if (entry && typeof entry === 'object') {
            base[key] = {
                focus: cleanText(entry.focus, 240),
                goals: cleanText(entry.goals, 1200),
                notes: cleanText(entry.notes, 2000),
            };
        }
    }
    return base;
}

export function normalizeQuarterlyNotes(input) {
    const base = defaultQuarterlyNotes();
    if (!input || typeof input !== 'object') return base;
    ['Q1', 'Q2', 'Q3', 'Q4'].forEach((key) => {
        const entry = input[key];
        if (entry && typeof entry === 'object') {
            base[key] = {
                focus: cleanText(entry.focus, 240),
                notes: cleanText(entry.notes, 1200),
            };
        }
    });
    return base;
}

export function normalizePlannerState(input, defaults) {
    const source = input && typeof input === 'object' ? input : {};
    const categories = normalizeCategories(source.categories, defaults.categories);
    const events = normalizeEvents(source.events, categories);
    const fallbackWeekStart = defaults.weekStart === 'monday' ? 'monday' : 'sunday';
    const hasPreset = Object.prototype.hasOwnProperty.call(source, 'holidayPreset')
        || Object.prototype.hasOwnProperty.call(source, 'holiday_preset');
    const rawPreset = hasPreset
        ? (Object.prototype.hasOwnProperty.call(source, 'holidayPreset') ? source.holidayPreset : source.holiday_preset)
        : (typeof defaults.holidayPreset === 'string' ? defaults.holidayPreset : '');

    return {
        ...defaults,
        language: source.language === 'my' ? 'my' : (defaults.language === 'my' ? 'my' : 'en'),
        year: normalizeYear(source.year, defaults.year),
        weekStart: source.weekStart === 'monday' || source.weekStart === 'sunday' ? source.weekStart : fallbackWeekStart,
        title: cleanText(source.title, 120) || defaults.title,
        subtitle: cleanText(source.subtitle, 180) || defaults.subtitle,
        owner: cleanText(source.owner, 120),
        description: cleanText(source.description, 1200),
        vision: cleanText(source.vision, 1200),
        notes: cleanText(source.notes, 4000),
        milestones: cleanText(source.milestones, 4000),
        monthlyNotes: normalizeMonthlyNotes(source.monthlyNotes || source.monthly_notes),
        quarterlyNotes: normalizeQuarterlyNotes(source.quarterlyNotes || source.quarterly_notes),
        theme: typeof source.theme === 'string' && /^[a-z0-9-]+$/.test(source.theme) ? source.theme : defaults.theme,
        layout: ['matrix', 'quarterly', 'monthly'].includes(source.layout) ? source.layout : defaults.layout,
        paperSize: ['A4', 'A3', 'Letter'].includes(source.paperSize) ? source.paperSize : defaults.paperSize,
        orientation: ['portrait', 'landscape'].includes(source.orientation) ? source.orientation : defaults.orientation,
        categories,
        events: groupEvents(events),
        holidays: normalizeHolidays(source.holidays, normalizeYear(source.year, defaults.year)),
        holidayPreset: typeof rawPreset === 'string' && PRESET_PATTERN.test(rawPreset) ? rawPreset : '',
    };
}

export function normalizeBackup(data, defaults) {
    if (!data || typeof data !== 'object') throw new Error('Invalid planner backup.');
    const source = data.version === STORAGE_VERSION && data.state && typeof data.state === 'object' ? data.state : data;
    if (!Array.isArray(source.categories) || (!Array.isArray(source.events) && (!source.events || typeof source.events !== 'object'))) {
        throw new Error('Backup is missing planner collections.');
    }
    const eventCount = Array.isArray(source.events)
        ? source.events.length
        : Object.values(source.events).reduce((count, events) => count + (Array.isArray(events) ? events.length : 0), 0);
    if (eventCount > 1000 || source.categories.length > 20) {
        throw new Error('Backup exceeds safe planner limits.');
    }
    const categories = normalizeCategories(source.categories, defaults.categories);
    const events = normalizeEvents(source.events, categories, true);

    return normalizePlannerState({ ...source, categories, events }, defaults);
}

export function storageEnvelope(state) {
    const persistable = { ...state };
    delete persistable.holidays;
    delete persistable.theme_variables;
    delete persistable.themeVariables;
    return { version: STORAGE_VERSION, state: persistable };
}

export function migrateStoredState(data, defaults) {
    if (!data || typeof data !== 'object') return null;
    const source = data.version === STORAGE_VERSION && data.state && typeof data.state === 'object' ? data.state : data;
    return normalizePlannerState(source, defaults);
}
