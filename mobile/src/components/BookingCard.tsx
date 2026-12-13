import { StyleSheet, Text, View } from 'react-native';

import { formatDate, formatTimeRange, peso } from '@/lib/format';
import { methodName } from '@/lib/payments';
import { font, spacing } from '@/lib/theme';
import type { Booking } from '@/lib/types';

import { StatusBadge } from './StatusBadge';
import { Card } from './ui';

/** showCustomer: for owners, who booked (account or walk-in guest). */
export function BookingCard({ booking, onPress, showCustomer }: { booking: Booking; onPress: () => void; showCustomer?: boolean }) {
  return (
    <Card onPress={onPress}>
      <View style={styles.top}>
        <Text style={[font.heading, styles.flex]} numberOfLines={1}>
          {booking.facility?.name}
        </Text>
        <Text style={styles.total}>{peso(booking.total_amount)}</Text>
      </View>
      {showCustomer ? (
        <Text style={font.body} numberOfLines={1}>
          {booking.customer?.name ?? 'Guest'}
          {booking.customer?.id ? '' : ' (walk-in)'}
          {booking.customer?.phone ? <Text style={font.small}> · {booking.customer.phone}</Text> : null}
        </Text>
      ) : null}
      <Text style={font.body}>
        {formatDate(booking.start_at.slice(0, 10))} · {formatTimeRange(booking.start_at, booking.end_at)}
      </Text>
      <Text style={font.small}>
        {booking.court?.name}
        {booking.court?.sport ? ` · ${booking.court.sport}` : ''} · {booking.booking_number}
      </Text>
      <View style={styles.top}>
        <StatusBadge status={booking.status} />
        <Text style={[font.small, styles.flex]} numberOfLines={1}>
          {paymentNote(booking)}
        </Text>
      </View>
    </Card>
  );
}

/** "Paid · GCash", "Waiting for payment", "Refunded · Maya"… */
function paymentNote(booking: Booking): string {
  const payment = booking.payment;

  if (booking.status === 'pending') return 'Waiting for payment';
  if (!payment || payment.status === 'pending' || payment.status === 'expired') return '';

  return `${payment.status_label} · ${methodName(payment.method)}`;
}

const styles = StyleSheet.create({
  top: { flexDirection: 'row', alignItems: 'center', gap: spacing.sm },
  flex: { flex: 1 },
  total: { fontSize: 15, fontWeight: '600' },
});
