import { Pressable, StyleSheet, Text, View } from 'react-native';

import { formatTime, peso } from '@/lib/format';
import { colors, font, radius, spacing } from '@/lib/theme';
import { nextSelection, type SlotSelection } from '@/lib/slots';
import type { CourtAvailability } from '@/lib/types';

export { selectedSlots, slotsTotal, type SlotSelection } from '@/lib/slots';

export function SlotPicker({
  courts,
  selection,
  onChange,
}: {
  courts: CourtAvailability[];
  selection: SlotSelection | null;
  onChange: (selection: SlotSelection | null) => void;
}) {
  return (
    <View style={styles.list}>
      {courts.map((court) => {
        const freeCount = court.slots.filter((slot) => slot.available).length;

        return (
          <View key={court.id} style={styles.court}>
            <View style={styles.courtHeader}>
              <Text style={font.heading}>{court.name}</Text>
              <Text style={font.small}>
                {court.sport?.name ? `${court.sport.name} · ` : ''}
                {court.slots.length === 0 ? 'Closed' : `${freeCount} free`}
              </Text>
            </View>
            <View style={styles.grid}>
              {court.slots.map((slot, index) => {
                const selected = selection?.courtId === court.id && index >= selection.start && index <= selection.end;

                return (
                  <Pressable
                    key={slot.start_at}
                    accessibilityRole="button"
                    accessibilityLabel={`${court.name} ${formatTime(slot.start_at)}${slot.available ? `, ${peso(slot.price)}` : ', unavailable'}`}
                    accessibilityState={{ selected, disabled: !slot.available }}
                    disabled={!slot.available}
                    onPress={() => onChange(nextSelection(selection, court.id, index, court.slots))}
                    style={[styles.slot, !slot.available && styles.slotTaken, selected && styles.slotSelected]}
                  >
                    <Text style={[styles.slotTime, !slot.available && styles.slotTakenText, selected && styles.slotSelectedText]}>
                      {formatTime(slot.start_at)}
                    </Text>
                    <Text style={[styles.slotPrice, selected && styles.slotSelectedText]}>{slot.available ? peso(slot.price) : 'Taken'}</Text>
                  </Pressable>
                );
              })}
            </View>
          </View>
        );
      })}
    </View>
  );
}

const styles = StyleSheet.create({
  list: { gap: spacing.lg },
  court: { gap: spacing.sm },
  courtHeader: { gap: 2 },
  grid: { flexDirection: 'row', flexWrap: 'wrap', gap: spacing.sm },
  slot: {
    width: '31.5%',
    paddingVertical: spacing.sm,
    alignItems: 'center',
    borderRadius: radius.md,
    borderWidth: 1,
    borderColor: colors.primary,
    backgroundColor: colors.card,
  },
  slotTaken: { borderColor: colors.border, backgroundColor: '#F3F4F6' },
  slotSelected: { backgroundColor: colors.primary },
  slotTime: { fontSize: 15, fontWeight: '600', color: colors.primary },
  slotPrice: { fontSize: 12, color: colors.muted },
  slotTakenText: { color: colors.muted, textDecorationLine: 'line-through' },
  slotSelectedText: { color: '#fff' },
});
