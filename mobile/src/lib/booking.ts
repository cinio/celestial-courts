import { hoursUntil } from './format';
import type { Booking, CancellationRule } from './types';

/** Customer-facing lines for a set of refund rules. */
export function describeRefundRules(rules: CancellationRule[] | undefined): string[] {
  if (!rules?.length) return ['No refunds once confirmed.'];

  const sorted = [...rules].sort((a, b) => b.hours_before_booking - a.hours_before_booking);
  const lines = sorted.map((rule) => `${rule.refund_percentage}% refund if you cancel ${rule.hours_before_booking}+ hours before`);
  const last = sorted[sorted.length - 1].hours_before_booking;

  return last > 0 ? [...lines, `No refund within ${last} hours of the start`] : lines;
}

/**
 * The refund a customer would get by cancelling now, mirroring the API:
 * pending holds get everything back; otherwise the rule with the largest
 * hours_before_booking still met applies, or nothing.
 */
export function refundIfCancelledNow(booking: Booking): number {
  if (booking.status === 'pending') return 100;

  const hours = hoursUntil(booking.start_at);
  const rule = [...booking.cancellation_rules]
    .sort((a, b) => b.hours_before_booking - a.hours_before_booking)
    .find((r) => hours >= r.hours_before_booking);

  return rule?.refund_percentage ?? 0;
}

export function customerCanCancel(booking: Booking): boolean {
  return (booking.status === 'pending' || booking.status === 'confirmed') && hoursUntil(booking.start_at) > 0;
}
