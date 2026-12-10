import { API_URL, FACILITY_UTC_OFFSET_HOURS } from './config';

const DAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

/** ISO weekday names, index 1 (Monday) to 7 (Sunday), as the API numbers them. */
export const WEEKDAYS = ['', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
export const WEEKDAYS_SHORT = ['', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

/** "1234.5" -> "₱1,234.50" */
export function peso(amount: string | number | null | undefined): string {
  if (amount === null || amount === undefined || amount === '') {
    return '—';
  }

  const [whole, cents] = Number(amount).toFixed(2).split('.');

  return `₱${whole.replace(/\B(?=(\d{3})+(?!\d))/g, ',')}.${cents}`;
}

/**
 * The facilities' wall clock as "YYYY-MM-DD HH:MM", whatever the phone's
 * time zone. Booking times from the API use this same local format.
 */
export function facilityNow(): string {
  return new Date(Date.now() + FACILITY_UTC_OFFSET_HOURS * 3600_000).toISOString().slice(0, 16).replace('T', ' ');
}

export function facilityToday(): string {
  return facilityNow().slice(0, 10);
}

/** "2030-06-10" + 3 days -> "2030-06-13" */
export function addDays(date: string, days: number): string {
  const [y, m, d] = date.split('-').map(Number);

  return new Date(Date.UTC(y, m - 1, d + days)).toISOString().slice(0, 10);
}

/** The next `count` dates from today (facility time). */
export function upcomingDates(count: number, startOffset = 0): string[] {
  const today = facilityToday();

  return Array.from({ length: count }, (_, i) => addDays(today, i + startOffset));
}

function utcDate(date: string): Date {
  const [y, m, d] = date.split('-').map(Number);

  return new Date(Date.UTC(y, m - 1, d));
}

/** "2030-06-10" -> "Mon, Jun 10" (or "Today" / "Tomorrow") */
export function formatDate(date: string, relative = true): string {
  if (relative) {
    if (date === facilityToday()) return 'Today';
    if (date === addDays(facilityToday(), 1)) return 'Tomorrow';
  }

  const d = utcDate(date);

  return `${DAYS[d.getUTCDay()]}, ${MONTHS[d.getUTCMonth()]} ${d.getUTCDate()}`;
}

export function weekdayShort(date: string): string {
  return DAYS[utcDate(date).getUTCDay()];
}

export function dayOfMonth(date: string): number {
  return utcDate(date).getUTCDate();
}

/** "18:00" or "2030-06-10 18:00" -> "6:00 PM" */
export function formatTime(value: string | null | undefined): string {
  if (!value) return '';

  const time = value.length > 5 ? value.slice(11, 16) : value;
  const [h, m] = time.split(':').map(Number);
  const suffix = h >= 12 && h < 24 ? 'PM' : 'AM';
  const hour = h % 12 === 0 ? 12 : h % 12;

  return `${hour}:${String(m).padStart(2, '0')} ${suffix}`;
}

/** "2030-06-10 18:00", "2030-06-10 20:00" -> "6:00 PM – 8:00 PM" */
export function formatTimeRange(start: string, end: string): string {
  return `${formatTime(start)} – ${formatTime(end)}`;
}

/** Hours from facility-now until a local "YYYY-MM-DD HH:MM" (negative once past). */
export function hoursUntil(localDateTime: string): number {
  const toMs = (value: string) => Date.parse(`${value.replace(' ', 'T')}:00Z`);

  return (toMs(localDateTime) - toMs(facilityNow())) / 3600_000;
}

/** "mm:ss" left until an ISO instant, or null once passed. */
export function countdown(isoInstant: string, now = Date.now()): string | null {
  const seconds = Math.floor((Date.parse(isoInstant) - now) / 1000);

  if (seconds <= 0) return null;

  return `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;
}

/**
 * Image URLs carry the server's APP_URL host (often localhost), which a
 * phone can't reach. Serve them from the API's host instead.
 */
export function imageUrl(url: string): string {
  const apiOrigin = API_URL.match(/^https?:\/\/[^/]+/)?.[0];

  return apiOrigin ? url.replace(/^https?:\/\/[^/]+/, apiOrigin) : url;
}
