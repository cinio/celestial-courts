/**
 * Base URL of the Celestial Courts API, e.g. http://192.168.1.10:8081/api.
 * Set EXPO_PUBLIC_API_URL in .env (see .env.example). On a physical phone
 * use your computer's LAN IP; on the Android emulator, 10.0.2.2.
 */
export const API_URL = (process.env.EXPO_PUBLIC_API_URL ?? 'http://localhost:8081/api').replace(/\/+$/, '');

/** Facilities are in the Philippines (UTC+8, no daylight saving). */
export const FACILITY_UTC_OFFSET_HOURS = 8;

/** How many days ahead customers can book (matches the API's advance_days). */
export const BOOKING_DAYS_AHEAD = 60;

/** Slots per booking (matches the API's max_slots). */
export const MAX_SLOTS = 6;
