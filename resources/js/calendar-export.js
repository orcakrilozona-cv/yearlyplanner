const DATE_PATTERN = /^\d{4}-\d{2}-\d{2}$/;

function isValidDate(value) {
    if (typeof value !== 'string' || !DATE_PATTERN.test(value)) return false;

    const [year, month, day] = value.split('-').map(Number);
    const date = new Date(Date.UTC(year, month - 1, day));

    return date.getUTCFullYear() === year
        && date.getUTCMonth() === month - 1
        && date.getUTCDate() === day;
}

function dateValue(value) {
    return value.replaceAll('-', '');
}

function nextDate(value) {
    const date = new Date(`${value}T12:00:00Z`);
    date.setUTCDate(date.getUTCDate() + 1);

    return date.toISOString().slice(0, 10);
}

function escapeText(value) {
    return String(value ?? '')
        .replaceAll('\\', '\\\\')
        .replaceAll('\r\n', '\\n')
        .replaceAll('\r', '\\n')
        .replaceAll('\n', '\\n')
        .replaceAll(';', '\\;')
        .replaceAll(',', '\\,');
}

function safeIdentifier(value, fallback) {
    const identifier = String(value ?? '')
        .replace(/[^a-zA-Z0-9._-]/g, '-')
        .replace(/-+/g, '-')
        .replace(/^-|-$/g, '')
        .slice(0, 80);

    return identifier || fallback;
}

function utcTimestamp(value) {
    const date = value instanceof Date ? value : new Date(value);
    const validDate = Number.isNaN(date.getTime()) ? new Date() : date;

    return validDate.toISOString().replace(/[-:]/g, '').replace(/\.\d{3}Z$/, 'Z');
}

function foldLine(line) {
    const folded = [];
    let current = '';
    let byteLength = 0;

    for (const character of line) {
        const characterLength = new TextEncoder().encode(character).length;
        if (current && byteLength + characterLength > 75) {
            folded.push(current);
            current = ` ${character}`;
            byteLength = 1 + characterLength;
        } else {
            current += character;
            byteLength += characterLength;
        }
    }

    if (current) folded.push(current);

    return folded.join('\r\n');
}

function eventComponent(event, index, timestamp) {
    if (!isValidDate(event?.date)) return [];

    const endDate = isValidDate(event.endDate) && event.endDate >= event.date
        ? event.endDate
        : event.date;
    const identifier = safeIdentifier(event.id, `event-${index + 1}`);
    const lines = [
        'BEGIN:VEVENT',
        `UID:event-${identifier}-${dateValue(event.date)}@yearlyplanner.local`,
        `DTSTAMP:${timestamp}`,
        `DTSTART;VALUE=DATE:${dateValue(event.date)}`,
        `DTEND;VALUE=DATE:${dateValue(nextDate(endDate))}`,
        `SUMMARY:${escapeText(event.title || 'Untitled entry')}`,
        'CATEGORIES:PLANNER EVENT',
        'X-YEARLY-PLANNER-KIND:EVENT',
    ];

    if (event.details) lines.push(`DESCRIPTION:${escapeText(event.details)}`);
    lines.push('END:VEVENT');

    return lines;
}

function holidayComponent(holiday, index, timestamp) {
    if (!isValidDate(holiday?.date)) return [];

    const identifier = safeIdentifier(holiday.title, `holiday-${index + 1}`);

    return [
        'BEGIN:VEVENT',
        `UID:holiday-${identifier}-${dateValue(holiday.date)}@yearlyplanner.local`,
        `DTSTAMP:${timestamp}`,
        `DTSTART;VALUE=DATE:${dateValue(holiday.date)}`,
        `DTEND;VALUE=DATE:${dateValue(nextDate(holiday.date))}`,
        `SUMMARY:${escapeText(holiday.title || 'Public holiday')}`,
        'CATEGORIES:PUBLIC HOLIDAY',
        'TRANSP:TRANSPARENT',
        'X-YEARLY-PLANNER-KIND:HOLIDAY',
        'DESCRIPTION:Read-only public holiday overlay from Yearly Planner.',
        'END:VEVENT',
    ];
}

/**
 * Build an RFC 5545-compatible all-day calendar for local download.
 *
 * @param {{year: number|string, title?: string, events?: Array<Record<string, unknown>>, holidays?: Array<Record<string, unknown>>, generatedAt?: Date|string}} options
 */
export function buildCalendarIcs(options) {
    const year = Number(options?.year);
    const title = options?.title || `Yearly Planner ${year}`;
    const timestamp = utcTimestamp(options?.generatedAt);
    const lines = [
        'BEGIN:VCALENDAR',
        'VERSION:2.0',
        'PRODID:-//Yearly Planner//Calendar Export//EN',
        'CALSCALE:GREGORIAN',
        'METHOD:PUBLISH',
        `X-WR-CALNAME:${escapeText(title)}`,
        `X-WR-CALDESC:${escapeText('Planned events and public holiday overlays exported from Yearly Planner.')}`,
    ];

    (Array.isArray(options?.events) ? options.events : []).forEach((event, index) => {
        lines.push(...eventComponent(event, index, timestamp));
    });
    (Array.isArray(options?.holidays) ? options.holidays : []).forEach((holiday, index) => {
        lines.push(...holidayComponent(holiday, index, timestamp));
    });

    lines.push('END:VCALENDAR');

    return `${lines.map(foldLine).join('\r\n')}\r\n`;
}
