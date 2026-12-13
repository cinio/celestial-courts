export type Role = 'admin' | 'facility-owner' | 'facility-staff' | 'customer';

export type StaffPermission = 'manage-courts' | 'manage-schedules' | 'manage-pricing' | 'manage-bookings' | 'check-in';

export interface User {
  id: number;
  name: string;
  /** Null for staff accounts that sign in with a username. */
  email: string | null;
  /** Set on staff accounts an owner created; they sign in with it. */
  username: string | null;
  phone: string | null;
  roles?: Role[];
}

export interface Sport {
  id: number;
  name: string;
  slug: string;
  description: string | null;
  is_active: boolean;
}

export interface Amenity {
  id: number;
  name: string;
  slug: string;
  description?: string | null;
}

export interface PriceRange {
  min: string;
  max: string;
  currency: string;
}

export interface OperatingHour {
  id: number;
  day_of_week: number;
  open_time: string | null;
  close_time: string | null;
  is_closed: boolean;
}

/** A place found by name or address (GET /geocode), with its map position. */
export interface Place {
  /** Short: "Cebu I.T. Park, Kasambagan, Cebu City". */
  label: string;
  /** The full address. */
  address: string;
  lat: number;
  lng: number;
}

export interface FacilityCity {
  city: string;
  province: string | null;
  facilities_count: number;
}

export interface Court {
  id: number;
  facility_id: number;
  sport_id: number;
  name: string;
  court_number: number | null;
  description: string | null;
  /** The court's photo, or null. */
  image_url: string | null;
  is_active: boolean;
  sport?: Sport;
}

export interface CancellationRule {
  hours_before_booking: number;
  refund_percentage: number;
}

export interface CancellationPolicy {
  id: number;
  name: string;
  description: string | null;
  is_default: boolean;
  rules?: CancellationRule[];
}

export interface FacilityImage {
  id: number;
  url: string;
  alt_text: string | null;
  sort_order: number;
  is_primary: boolean;
}

/** A court free for the whole searched time range (search results only). */
export interface AvailableCourt {
  id: number;
  name: string;
  court_number: number | null;
  image_url: string | null;
  sport: { id: number; name: string } | null;
  start_at: string;
  end_at: string;
  total_price: string;
  currency: string;
}

export interface Membership {
  role: 'owner' | 'staff';
  permissions: StaffPermission[];
}

export interface Facility {
  id: number;
  owner_id: number;
  name: string;
  slug: string;
  description: string | null;
  address: string;
  city: string;
  province: string | null;
  postal_code: string | null;
  latitude: number | null;
  longitude: number | null;
  phone: string | null;
  email: string | null;
  is_active: boolean;
  distance_km?: number;
  price_range?: PriceRange | null;
  sports?: Sport[];
  cancellation_policy?: CancellationPolicy | null;
  /** Search results and ?mine=1: the primary image. */
  cover_image?: FacilityImage | null;
  /** Detail only: the whole gallery, in order. */
  images?: FacilityImage[];
  amenities?: Amenity[];
  courts?: Court[];
  operating_hours?: OperatingHour[];
  membership?: Membership;
  available_courts?: AvailableCourt[];
}

export interface PricingRule {
  id: number;
  court_id: number;
  name: string;
  day_of_week: number | null;
  start_time: string | null;
  end_time: string | null;
  price: string;
  currency: string;
  effective_from: string | null;
  effective_until: string | null;
  is_active: boolean;
}

export interface Slot {
  start_at: string;
  end_at: string;
  available: boolean;
  price: string | null;
}

export interface CourtAvailability {
  id: number;
  name: string;
  court_number: number | null;
  sport: { id: number; name: string } | null;
  slots: Slot[];
}

export interface FacilityAvailability {
  date: string;
  facility_id: number;
  courts: CourtAvailability[];
}

export type BookingStatus = 'pending' | 'confirmed' | 'checked_in' | 'completed' | 'cancelled' | 'no_show' | 'expired';

export interface Booking {
  id: number;
  booking_number: string;
  status: BookingStatus;
  facility?: { id: number; name: string };
  court?: { id: number; name: string; sport: string | null };
  start_at: string;
  end_at: string;
  price_breakdown: { start_at: string; end_at: string; price: string }[];
  subtotal: string;
  discount: string;
  total_amount: string;
  currency: string;
  /** Null until the customer starts paying. */
  payment: BookingPayment | null;
  /** Pending only: pay before this (ISO, UTC), or the booking is let go. */
  hold_expires_at: string | null;
  customer?: { id: number | null; name: string | null; email: string | null; phone: string | null };
  booked_by_staff: boolean;
  cancellation_rules: CancellationRule[];
  confirmed_at: string | null;
  checked_in_at?: string | null;
  cancelled_at: string | null;
  cancellation_reason: string | null;
  refund_percentage: number | null;
  notes: string | null;
  /** Set when this booking is one week of a weekly booking. */
  series_id?: number | null;
  created_at: string;
}

/** Courts taken out of booking for an event, maintenance or a regular group. */
export interface FacilityBlock {
  id: number;
  /** Shared by blocks made together (several courts, or weekly). */
  series_id: string | null;
  /** Blocks left in the series (1 when it stands alone). */
  series_size: number;
  court?: { id: number; name: string };
  start_at: string;
  end_at: string;
  reason: string | null;
  notes: string | null;
  created_by?: string | null;
  created_at: string;
}

export type PaymentStatus = 'pending' | 'paid' | 'partially_refunded' | 'refunded' | 'expired' | 'failed';

/** How a booking was (or is to be) paid: online, or cash at the desk. */
export interface BookingPayment {
  id: number;
  status: PaymentStatus;
  status_label: string;
  /** gcash, paymaya, qrph, card; cash at the desk. */
  method: string | null;
  at_the_desk: boolean;
  amount: string;
  refunded_amount: string;
  /** Paid together with the other weeks of a weekly booking. */
  for_weekly_booking: boolean;
}

export interface Payment {
  id: number;
  status: PaymentStatus;
  status_label: string;
  amount: string;
  refunded_amount: string;
  currency: string;
  method: string | null;
  at_the_desk: boolean;
  booking_id: number | null;
  series_id: number | null;
  /** Only while pending: open it to pay. */
  checkout_url?: string;
  refunds?: { amount: string; status: 'processing' | 'succeeded' | 'failed'; created_at: string }[];
  paid_at: string | null;
  created_at: string;
}

/** A customer's weekly booking: the same court and time every week, all weeks paid upfront online. */
export interface BookingSeries {
  id: number;
  /** expired: never paid for. */
  status: 'active' | 'cancelled' | 'expired';
  facility?: { id: number; name: string };
  court?: { id: number; name: string };
  day_of_week: number;
  start_time: string;
  end_time: string;
  starts_on: string;
  weeks: number;
  booked_weeks: number;
  upcoming_weeks: number;
  next_start_at: string | null;
  per_week_total: string | null;
  /** Weeks are held until all of them are paid for. */
  awaiting_payment: boolean;
  pay_by: string | null;
  total_amount: string;
  payment: Payment | null;
  notes: string | null;
  cancelled_at: string | null;
  created_at: string;
  bookings?: Booking[];
}

export interface SeriesPreview {
  weeks: { start_at: string; end_at: string; available: boolean; price: number; reason: string | null }[];
  available: number;
  total: number;
}

export interface ActivityEntry {
  id: number;
  action: string;
  description: string;
  user: { id: number; name: string } | null;
  subject_type: string | null;
  subject_id: number | null;
  properties: Record<string, unknown>;
  created_at: string;
}

/** One customer account, or one walk-in guest name, who booked at a facility. */
export interface FacilityCustomer {
  user_id: number | null;
  name: string;
  email: string | null;
  phone: string | null;
  walk_in: boolean;
  bookings: number;
  upcoming: number;
  no_shows: number;
  cancelled: number;
  total_spent: number;
  last_booking_at: string | null;
}

export interface FacilityReport {
  from: string;
  to: string;
  currency: string;
  summary: {
    bookings: number;
    revenue: number;
    hours_booked: number;
    average_booking: number;
    utilization: number;
    cancelled: number;
    cancellation_rate: number;
    no_shows: number;
    no_show_rate: number;
    walk_ins: number;
    booked_by_staff: number;
    booked_online: number;
  };
  by_day: { date: string; bookings: number; revenue: number }[];
  by_court: { court_id: number; name: string; bookings: number; hours_booked: number; revenue: number; utilization: number }[];
  by_hour: { hour: number; bookings: number }[];
  by_weekday: { day_of_week: number; bookings: number }[];
  top_customers: { user_id: number | null; name: string; walk_in: boolean; bookings: number; revenue: number; no_shows: number; cancelled: number }[];
}

export interface PageMeta {
  current_page: number;
  per_page: number;
  total: number;
  last_page: number;
}

export interface Envelope<T> {
  message: string;
  data: T;
  meta?: PageMeta;
}

/** A person on a facility's staff, as the owner sees them. */
export interface StaffMember {
  id: number;
  facility_id: number;
  user: { id: number; name: string; email: string | null; username: string | null; phone: string | null };
  /** True when the owner created the account (username login): they can edit it and reset its password. */
  account_managed: boolean;
  position: string | null;
  is_active: boolean;
  permissions: StaffPermission[];
}

export interface StaffPermissionInfo {
  slug: StaffPermission;
  name: string;
  description: string;
}
