import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { StyleSheet, Switch, Text, TextInput, View } from 'react-native';

import { Button, Card, ErrorView, LoadingView, Notice, Screen } from '@/components/ui';
import { api, errorMessage } from '@/lib/api';
import { WEEKDAYS } from '@/lib/format';
import { colors, font, radius, spacing } from '@/lib/theme';
import type { OperatingHour } from '@/lib/types';

interface Day {
  day_of_week: number;
  open: boolean;
  open_time: string;
  close_time: string;
}

const TIME = /^([01]\d|2[0-3]):[0-5]\d$/;

function toDays(saved: OperatingHour[]): Day[] {
  return [1, 2, 3, 4, 5, 6, 7].map((day) => {
    const row = saved.find((h) => h.day_of_week === day);

    return row
      ? { day_of_week: day, open: !row.is_closed && !!row.open_time, open_time: row.open_time ?? '08:00', close_time: row.close_time ?? '22:00' }
      : { day_of_week: day, open: true, open_time: '08:00', close_time: '22:00' };
  });
}

/** "6" -> "06:00", "630" -> "06:30", "18:5" stays as typed until it's valid. */
function normaliseTime(value: string): string {
  const digits = value.replace(/\D/g, '');
  if (value.includes(':')) return value;
  if (digits.length <= 2 && digits) return `${digits.padStart(2, '0')}:00`;
  if (digits.length === 3 || digits.length === 4) return `${digits.slice(0, -2).padStart(2, '0')}:${digits.slice(-2)}`;
  return value;
}

export default function HoursScreen() {
  const facilityId = Number(useLocalSearchParams<{ facilityId: string }>().facilityId);

  const hours = useQuery({
    queryKey: ['hours', facilityId],
    queryFn: async () => (await api.get<OperatingHour[]>(`/facilities/${facilityId}/operating-hours`)).data,
  });

  if (hours.isPending) return <LoadingView />;
  if (hours.isError) return <ErrorView message={errorMessage(hours.error)} onRetry={() => hours.refetch()} />;

  return <HoursForm facilityId={facilityId} initial={toDays(hours.data)} />;
}

function HoursForm({ facilityId, initial }: { facilityId: number; initial: Day[] }) {
  const queryClient = useQueryClient();
  const [days, setDays] = useState<Day[]>(initial);

  const save = useMutation({
    mutationFn: () =>
      api.post(
        `/facilities/${facilityId}/operating-hours`,
        days.map((d) => ({ day_of_week: d.day_of_week, open_time: d.open ? d.open_time : null, close_time: d.open ? d.close_time : null })),
      ),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['hours', facilityId] });
      queryClient.invalidateQueries({ queryKey: ['facility', facilityId] });
      queryClient.invalidateQueries({ queryKey: ['availability'] });
      router.back();
    },
  });

  const update = (index: number, patch: Partial<Day>) => setDays((all) => all.map((d, i) => (i === index ? { ...d, ...patch } : d)));
  const invalid = days.some((d) => d.open && (!TIME.test(d.open_time) || !TIME.test(d.close_time) || d.close_time <= d.open_time));

  return (
    <Screen
      footer={
        <>
          {invalid ? <Text style={styles.error}>Use 24-hour HH:MM times, with closing after opening.</Text> : null}
          <Button title="Save hours" onPress={() => save.mutate()} loading={save.isPending} disabled={invalid} />
        </>
      }
    >
      <Notice message={save.isError ? errorMessage(save.error) : null} />
      <Text style={font.small}>Times are 24-hour, facility time. Courts can be narrowed further with schedule rules.</Text>
      <Button
        title="Copy Monday to every day"
        variant="ghost"
        compact
        onPress={() => setDays((all) => all.map((d) => ({ ...all[0], day_of_week: d.day_of_week })))}
      />
      {days.map((day, index) => (
        <Card key={day.day_of_week}>
          <View style={styles.row}>
            <Text style={[font.heading, styles.flex]}>{WEEKDAYS[day.day_of_week]}</Text>
            <Text style={font.small}>{day.open ? 'Open' : 'Closed'}</Text>
            <Switch
              value={day.open}
              onValueChange={(open) => update(index, { open })}
              trackColor={{ true: colors.primary }}
              accessibilityLabel={`${WEEKDAYS[day.day_of_week]} open`}
            />
          </View>
          {day.open ? (
            <View style={styles.row}>
              <TextInput
                value={day.open_time}
                onChangeText={(open_time) => update(index, { open_time })}
                onBlur={() => update(index, { open_time: normaliseTime(day.open_time) })}
                style={[styles.time, !TIME.test(day.open_time) && styles.timeError]}
                keyboardType="numbers-and-punctuation"
                maxLength={5}
                accessibilityLabel={`${WEEKDAYS[day.day_of_week]} opening time`}
              />
              <Text style={font.body}>to</Text>
              <TextInput
                value={day.close_time}
                onChangeText={(close_time) => update(index, { close_time })}
                onBlur={() => update(index, { close_time: normaliseTime(day.close_time) })}
                style={[styles.time, (!TIME.test(day.close_time) || day.close_time <= day.open_time) && styles.timeError]}
                keyboardType="numbers-and-punctuation"
                maxLength={5}
                accessibilityLabel={`${WEEKDAYS[day.day_of_week]} closing time`}
              />
            </View>
          ) : null}
        </Card>
      ))}
    </Screen>
  );
}

const styles = StyleSheet.create({
  flex: { flex: 1 },
  row: { flexDirection: 'row', alignItems: 'center', gap: spacing.md },
  time: {
    flex: 1,
    minHeight: 44,
    borderWidth: 1,
    borderColor: colors.border,
    borderRadius: radius.md,
    textAlign: 'center',
    fontSize: 17,
    color: colors.text,
    backgroundColor: colors.card,
  },
  timeError: { borderColor: colors.danger },
  error: { color: colors.danger, fontSize: 13 },
});
