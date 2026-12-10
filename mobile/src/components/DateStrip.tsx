import { Pressable, ScrollView, StyleSheet, Text } from 'react-native';

import { dayOfMonth, facilityToday, weekdayShort } from '@/lib/format';
import { colors, radius, spacing } from '@/lib/theme';

/** A horizontal row of day buttons. */
export function DateStrip({ dates, selected, onSelect }: { dates: string[]; selected: string | null; onSelect: (date: string) => void }) {
  const today = facilityToday();

  return (
    <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.row}>
      {dates.map((date) => {
        const active = date === selected;

        return (
          <Pressable
            key={date}
            accessibilityRole="button"
            accessibilityState={{ selected: active }}
            accessibilityLabel={date}
            onPress={() => onSelect(date)}
            style={[styles.day, active && styles.dayActive]}
          >
            <Text style={[styles.weekday, active && styles.textActive]}>{date === today ? 'Today' : weekdayShort(date)}</Text>
            <Text style={[styles.date, active && styles.textActive]}>{dayOfMonth(date)}</Text>
          </Pressable>
        );
      })}
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  row: { gap: spacing.sm, paddingVertical: spacing.xs },
  day: {
    width: 58,
    paddingVertical: spacing.sm,
    alignItems: 'center',
    borderRadius: radius.md,
    borderWidth: 1,
    borderColor: colors.border,
    backgroundColor: colors.card,
  },
  dayActive: { backgroundColor: colors.primary, borderColor: colors.primary },
  weekday: { fontSize: 12, color: colors.muted },
  date: { fontSize: 18, fontWeight: '700', color: colors.text },
  textActive: { color: '#fff' },
});
