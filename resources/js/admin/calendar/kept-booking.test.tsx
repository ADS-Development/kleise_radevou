import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { key, mount, type Mounted, settle } from '@/components/ui/harness';
import { keyedCalendar, WithCalendar } from '@/testing/keyed';
import { ColumnHead, OPEN_STAFF_PAGE } from './ColumnHead';
import { MARKED_WORDS } from './Badge';
import { BookingChip } from './Chip';
import { blocksOf, type CalendarBooking, type CalendarItem, chipsByDayOf, type Closed, type Colouring, type DayColumn, type HoursWindow, INACTIVE_MEMBER, offeredOf, outsideHours, slotStaffOf } from './model';
import type { WeekRow } from './staff-week';
import { StaffWeek } from './StaffWeek';

/*
 * A booking nobody can lose sight of: one left outside its member's hours is marked so on its
 * block and its chip, and one left with a member no longer active keeps their column, their row
 * and their name in Who, all of them saying so and none of them taking anything new.
 */

const CAL = keyedCalendar();

const ATHENS = 'Europe/Athens';

const CLOCK = { timezone: ATHENS, dateFormat: 'd/m/Y', timeFormat: 'H:i' };

const STAFF: Colouring = { by: 'staff', palette: true, categories: [], own: [] };

const DATE = '2026-11-03';

const ELENA = { id: 2, name: 'Elena Papadaki' };

const GONE = { id: 4, name: 'Nikos Georgiou', inactive: true as const };

/** 17:30-18:30 in Athens, buffered to 18:40. */
const ITEM: CalendarItem = {
    sort: 0, service_id: 1, service_name: 'Haircut', staff_id: 2, staff_name: 'Elena Papadaki', price_minor: 3500,
    start: '2026-11-03T15:30:00+00:00', end: '2026-11-03T16:30:00+00:00', block_start_utc: '2026-11-03T15:30:00+00:00', block_end_utc: '2026-11-03T16:40:00+00:00', processing_ends_utc: null,
};

function booking(overrides: Partial<CalendarBooking> = {}): CalendarBooking {
    return { uuid: 'b1', status: 'confirmed', customer_name: 'Ada North', total_minor: 3500, currency: 'EUR', items: [ITEM], ...overrides };
}

/** Member 2's hours on the date, and a closure there where one is given. */
function hoursOf(windows: [string, string][], closure?: HoursWindow): Closed {
    const spans = windows.map(([start, end]) => ({ start, end }));

    return { hours: { '2': { [DATE]: { windows: spans, closures: closure === undefined ? [] : [{ ...closure, reason: null, business: false }], source: 'pattern', pattern: spans } } }, closures: [] };
}

const marks = (closed: Closed, overrides: Partial<CalendarBooking> = {}) => {
    const [block] = blocksOf([booking(overrides)], null, ATHENS, CAL, closed);

    return [block?.inside, block?.outside];
};

let view: Mounted;

beforeEach(() => {
    view = mount();
});

afterEach(() => view.unmount());

describe('the mark of a booking outside its member\'s hours', () => {
    it('marks a service the hours do not hold whole: a day off, a shift cut in the middle of it, a break across it', () => {
        expect(outsideHours(hoursOf([]), ITEM, ATHENS)).toBe(true);
        expect(outsideHours(hoursOf([['10:00', '18:00']]), ITEM, ATHENS)).toBe(true);
        expect(outsideHours(hoursOf([['10:00', '17:45'], ['18:00', '20:00']]), ITEM, ATHENS)).toBe(true);
    });

    it('marks nothing the hours hold: to the minute, across two windows that touch, and past closing by a buffer alone', () => {
        expect(outsideHours(hoursOf([['17:30', '18:30']]), ITEM, ATHENS)).toBe(false);
        expect(outsideHours(hoursOf([['18:00', '20:00'], ['10:00', '18:00']]), ITEM, ATHENS)).toBe(false);
    });

    it('reads a service past midnight against the hours of both dates, and one ending at midnight against the first alone', () => {
        const late = { ...ITEM, start: '2026-11-03T21:00:00+00:00', end: '2026-11-03T22:30:00+00:00' };
        const both = { hours: { '2': { ...(hoursOf([['20:00', '24:00']]).hours as Record<string, object>)['2'], '2026-11-04': { windows: [], closures: [], source: 'none', pattern: [] } } } } as unknown as Closed;

        expect(outsideHours(both, late, ATHENS)).toBe(true);
        expect(outsideHours(both, { ...late, end: '2026-11-03T22:00:00+00:00' }, ATHENS)).toBe(false);
    });

    it('says nothing of a row whose hours the window does not carry, nor of a booking that no longer keeps its time, and gives way to the closure\'s mark', () => {
        expect(outsideHours(hoursOf([]), { ...ITEM, staff_id: 9 }, ATHENS)).toBe(false);
        expect(marks(hoursOf([]), { status: 'cancelled' })).toEqual([false, false]);
        expect(marks(hoursOf([]), { status: 'completed' })).toEqual([false, false]);
        expect(marks(hoursOf([]))).toEqual([false, true]);
        expect(marks(hoursOf([], { start: '17:00', end: '18:00' }))).toEqual([true, false]);
    });

    it('is named on the chip for a reader and on hover', () => {
        const [chip] = chipsByDayOf([booking()], (each) => each.items, ATHENS, hoursOf([])).get(DATE) ?? [];

        if (chip === undefined) {
            throw new Error('No chip drawn.');
        }

        view.render(<WithCalendar><BookingChip chip={chip} colouring={STAFF} clock={CLOCK} onOpen={() => undefined} /></WithCalendar>);

        const mark = view.host.querySelector('.admin-calendar-chip__outside');
        expect(mark?.getAttribute('aria-label')).toBe(CAL.text(MARKED_WORDS.outside));
        expect(mark?.getAttribute('title')).toBe(CAL.text(MARKED_WORDS.outside));
        expect(view.host.querySelector('.admin-calendar-chip__inside')).toBeNull();
    });
});

describe('a member no longer active who still holds a booking', () => {
    it('is offered by Who after the active members, once, whether shown or only holding one, and is never handed to the wizard', () => {
        expect(offeredOf([ELENA], { members: [ELENA, GONE], inactive: [GONE] })).toEqual([ELENA, GONE]);
        expect(offeredOf([ELENA], { members: [ELENA], inactive: [GONE] })).toEqual([ELENA, GONE]);
        expect(offeredOf([ELENA], { members: [GONE] })).toEqual([ELENA, GONE]);
        expect(offeredOf([ELENA], { members: [ELENA] })).toEqual([ELENA]);
        expect(slotStaffOf([GONE])).toBeNull();
    });

    it('heads their Day column by Inactive member in place of the hours, the menu their staff page alone', async () => {
        const column: DayColumn = { key: 'member-4', member: GONE, hours: { windows: [{ start: '10:00', end: '19:00' }], closures: [], source: 'pattern', pattern: [] }, next: undefined, blocks: [] };
        view.render(<WithCalendar><ColumnHead column={column} date={DATE} clock={CLOCK} hue="#cc79a7" actions={{ book: vi.fn(), close: vi.fn(), edit: vi.fn(), staffPage: () => '/admin/staff/4' }} /></WithCalendar>);

        expect(view.host.querySelector('.admin-calendar-head__inactive')?.textContent).toBe(CAL.text(INACTIVE_MEMBER));
        expect(view.host.querySelector('.admin-calendar-head__hours')).toBeNull();

        const trigger = view.host.querySelector<HTMLElement>('.admin-calendar-head__menu');
        trigger?.focus();
        key(trigger, 'Enter');
        await settle();

        expect([...document.querySelectorAll('.admin-menu__item')].map((item) => item.textContent)).toEqual([CAL.text(OPEN_STAFF_PAGE)]);
    });

    it('says so on their row of Week, whose day opens at once in place of a menu that could start something new', () => {
        const row: WeekRow = { key: 'member-4', member: GONE, cells: [{ date: DATE, chips: [], lines: [], hatched: false }] };
        const onDay = vi.fn();
        const onBook = vi.fn();
        view.render(<WithCalendar><StaffWeek days={[DATE]} rows={[row]} today={DATE} colouring={STAFF} clock={CLOCK} onOpen={() => undefined} onDay={onDay} onBook={onBook} onClosure={vi.fn()} onDrop={vi.fn()} /></WithCalendar>);

        expect(view.host.querySelector('.admin-calendar-week__inactive')?.textContent).toBe(CAL.text(INACTIVE_MEMBER));

        view.host.querySelector<HTMLElement>('.admin-calendar-week__cell .admin-calendar-date')?.click();

        expect(onDay).toHaveBeenCalledWith(DATE);
        expect(onBook).not.toHaveBeenCalled();
    });
});
