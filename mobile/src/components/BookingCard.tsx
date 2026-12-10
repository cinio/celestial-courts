import { StyleSheet, Text, View } from 'react-native';

import { formatDate, formatTimeRange, peso } from '@/lib/format';
import { font, spacing } from '@/lib/theme';
import type { Booking } from '@/lib/types';

import { StatusBadge } from './StatusBadge';
import { Card } from './ui';

export function BookingCard({ booking, onPress }: { booking: Booking; onPress: () => void }) {
  return (
    <Card onPress={onPress}>
      <View style={styles.top}>
        <Text style={[font.heading, styles.flex]} numberOfLines={1}>
          {booking.facility?.name}
        </Text>
        <Text style={styles.total}>{peso(booking.total_amount)}</Text>
      </View>
      <Text style={font.body}>
        {formatDate(booking.start_at.slice(0, 10))} · {formatTimeRange(booking.start_at, booking.end_at)}
      </Text>
      <Text style={font.small}>
        {booking.court?.name}
        {booking.court?.sport ? ` · ${booking.court.sport}` : ''} · {booking.booking_number}
      </Text>
      <StatusBadge status={booking.status} />
    </Card>
  );
}

const styles = StyleSheet.create({
  top: { flexDirection: 'row', alignItems: 'center', gap: spacing.sm },
  flex: { flex: 1 },
  total: { fontSize: 15, fontWeight: '600' },
});
