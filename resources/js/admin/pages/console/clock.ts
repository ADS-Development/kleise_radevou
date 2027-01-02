import type { TenantClock } from '@/lib/format';

/** The console's clock for its date fields: the zone the server shares, and the house's spellings. */
export function consoleClock(zone: string): TenantClock {
    return { timezone: zone, dateFormat: 'd/m/Y', timeFormat: 'H:i' };
}

/** The console's week, which no setting moves, starts on a Monday. */
export const WEEK_START = 1;
