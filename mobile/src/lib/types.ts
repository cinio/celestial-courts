export type Role = 'admin' | 'facility-owner' | 'facility-staff' | 'customer';

export type StaffPermission = 'manage-courts' | 'manage-schedules' | 'manage-pricing' | 'manage-bookings' | 'check-in';

export interface User {
  id: number;
  name: string;
  email: string;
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
  payment: string;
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
  created_at: string;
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
