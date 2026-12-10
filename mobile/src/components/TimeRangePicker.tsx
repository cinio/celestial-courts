import { StyleSheet, Text, View } from 'react-native';

import { formatTime } from '@/lib/format';
import { MAX_SLOTS } from '@/lib/config';
import { colors, spacing } from '@/lib/theme';

import { Chip, ChipRow } from './ui';

/** "HH:MM" on the hour, 5 AM to 11 PM. */
const HOURS = Array.from({ length: 19 }, (_, i) => `${String(i + 5).padStart(2, '0')}:00`);

export interface TimeRange {
  start: string;
  end: string;
}

const hourOf = (time: string) => Number(time.slice(0, 2));

/**
 * "Any time", or a From and To on the hour, up to MAX_SLOTS hours long.
 * earliestStart hides hours that have already passed today.
 */
export function TimeRangePicker({
  value,
  onChange,
  earliestStart,
}: {
  value: TimeRange | null;
  onChange: (value: TimeRange | null) => void;
  earliestStart?: string;
}) {
  const starts = HOURS.slice(0, -1).filter((hour) => !earliestStart || hour >= earliestStart);
  const ends = value ? HOURS.filter((hour) => hourOf(hour) > hourOf(value.start) && hourOf(hour) - hourOf(value.start) <= MAX_SLOTS) : [];

  const pickStart = (start: string) => {
    // Keep the same length where possible; default to one hour.
    const length = value ? hourOf(value.end) - hourOf(value.start) : 1;
    const endHour = Math.min(hourOf(start) + length, 23);

    onChange({ start, end: `${String(Math.max(endHour, hourOf(start) + 1)).padStart(2, '0')}:00` });
  };

  return (
    <View style={styles.wrap}>
      <ChipRow>
        <Chip label="Any time" selected={value === null} onPress={() => onChange(null)} />
        {starts.map((hour) => (
          <Chip key={hour} label={formatTime(hour)} selected={value?.start === hour} onPress={() => pickStart(hour)} />
        ))}
      </ChipRow>
      {value ? (
        <>
          <Text style={styles.label}>Until</Text>
          <ChipRow>
            {ends.map((hour) => (
              <Chip key={hour} label={formatTime(hour)} selected={value.end === hour} onPress={() => onChange({ ...value, end: hour })} />
            ))}
          </ChipRow>
        </>
      ) : null}
    </View>
  );
}

const styles = StyleSheet.create({
  wrap: { gap: spacing.xs },
  label: { fontSize: 13, color: colors.muted },
});
