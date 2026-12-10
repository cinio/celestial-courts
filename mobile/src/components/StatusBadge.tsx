import { StyleSheet, Text, View } from 'react-native';

import { colors, radius, spacing } from '@/lib/theme';
import type { BookingStatus } from '@/lib/types';

const LOOK: Record<BookingStatus, { label: string; bg: string; fg: string }> = {
  pending: { label: 'Awaiting confirmation', bg: colors.warningSoft, fg: colors.warning },
  confirmed: { label: 'Confirmed', bg: colors.primarySoft, fg: colors.primary },
  checked_in: { label: 'Checked in', bg: colors.successSoft, fg: colors.success },
  completed: { label: 'Completed', bg: colors.successSoft, fg: colors.success },
  cancelled: { label: 'Cancelled', bg: colors.dangerSoft, fg: colors.danger },
  no_show: { label: 'No-show', bg: colors.dangerSoft, fg: colors.danger },
  expired: { label: 'Expired', bg: '#F3F4F6', fg: colors.muted },
};

export function StatusBadge({ status }: { status: BookingStatus }) {
  const look = LOOK[status];

  return (
    <View style={[styles.badge, { backgroundColor: look.bg }]}>
      <Text style={[styles.text, { color: look.fg }]}>{look.label}</Text>
    </View>
  );
}

const styles = StyleSheet.create({
  badge: { alignSelf: 'flex-start', borderRadius: radius.pill, paddingHorizontal: spacing.sm, paddingVertical: 3 },
  text: { fontSize: 12, fontWeight: '600' },
});
