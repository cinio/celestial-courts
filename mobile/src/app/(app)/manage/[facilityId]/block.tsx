import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { StyleSheet, Text, View } from 'react-native';

import { DateStrip } from '@/components/DateStrip';
import { Button, Card, Chip, ChipRow, ErrorView, LoadingView, Notice, Screen, SectionTitle, SwitchRow, TextField } from '@/components/ui';
import { api, ApiError, errorMessage, fieldErrors } from '@/lib/api';
import { Alert } from '@/lib/alert';
import { formatDate, formatTime, upcomingDates, WEEKDAYS } from '@/lib/format';
import { font, spacing } from '@/lib/theme';
import type { Court, FacilityBlock } from '@/lib/types';

const DATES = upcomingDates(60);
/** "HH:MM" on the hour and half hour, 5 AM to 11:30 PM. */
const TIMES = Array.from({ length: 38 }, (_, i) => `${String(5 + Math.floor(i / 2)).padStart(2, '0')}:${i % 2 ? '30' : '00'}`);
const WEEK_CHOICES = [2, 4, 8, 12, 26, 52];

/**
 * Take courts out of booking for an event, maintenance or a regular group:
 * once, or the same time every week. No payment is involved. Times that are
 * already booked are listed, and the owner can skip them.
 */
export default function BlockCourtsScreen() {
  const facilityId = Number(useLocalSearchParams<{ facilityId: string }>().facilityId);
  const queryClient = useQueryClient();

  const courts = useQuery({
    queryKey: ['courts', facilityId],
    queryFn: async () => (await api.get<Court[]>(`/facilities/${facilityId}/courts`)).data,
  });

  const [courtIds, setCourtIds] = useState<number[]>([]);
  const [date, setDate] = useState(DATES[0]);
  const [start, setStart] = useState('17:00');
  const [end, setEnd] = useState('20:00');
  const [repeat, setRepeat] = useState(false);
  const [weeks, setWeeks] = useState(4);
  const [reason, setReason] = useState('');
  const [notes, setNotes] = useState('');
  const [conflicts, setConflicts] = useState<string[]>([]);

  const save = useMutation({
    mutationFn: async (skipConflicts: boolean) =>
      api.post<{ blocks: FacilityBlock[]; skipped: string[] }>(`/facilities/${facilityId}/blocks`, {
        court_ids: courtIds,
        date,
        start_time: start,
        end_time: end,
        repeat_weeks: repeat ? weeks : 1,
        reason: reason.trim() || undefined,
        notes: notes.trim() || undefined,
        skip_conflicts: skipConflicts,
      }),
    onMutate: () => setConflicts([]),
    onSuccess: ({ message, data }) => {
      queryClient.invalidateQueries({ queryKey: ['facility-blocks', facilityId] });
      queryClient.invalidateQueries({ queryKey: ['availability'] });
      const skipped = data.skipped.length ? `\n\nSkipped (already taken):\n${data.skipped.join('\n')}` : '';
      Alert.alert(message, `${data.blocks.length} ${data.blocks.length === 1 ? 'time is' : 'times are'} closed to customers.${skipped}`);
      router.back();
    },
    onError: (error) => {
      if (error instanceof ApiError && error.errors.conflicts?.length) setConflicts(error.errors.conflicts);
    },
  });

  if (courts.isPending) return <LoadingView />;
  if (courts.isError) return <ErrorView message={errorMessage(courts.error)} onRetry={() => courts.refetch()} />;

  const errors = fieldErrors(save.error);
  const endChoices = TIMES.filter((time) => time > start);
  const toggleCourt = (id: number) => setCourtIds((ids) => (ids.includes(id) ? ids.filter((x) => x !== id) : [...ids, id]));
  const allSelected = courtIds.length === courts.data.length;
  const weekday = WEEKDAYS[((new Date(`${date}T00:00:00`).getDay() + 6) % 7) + 1];

  const pickStart = (time: string) => {
    setStart(time);
    if (end <= time) setEnd(TIMES[Math.min(TIMES.indexOf(time) + 2, TIMES.length - 1)]);
  };

  const summary = `${courtIds.length === 0 ? 'No courts' : allSelected ? 'All courts' : `${courtIds.length} ${courtIds.length === 1 ? 'court' : 'courts'}`} · ${
    repeat ? `${weekday}s for ${weeks} weeks from ${formatDate(date, false)}` : formatDate(date, false)
  } · ${formatTime(start)}–${formatTime(end)}`;

  return (
    <Screen
      footer={
        <>
          <Text style={font.small}>{summary}</Text>
          <Button title="Block these times" icon="ban-outline" onPress={() => save.mutate(false)} loading={save.isPending && !save.variables} disabled={courtIds.length === 0} />
        </>
      }
    >
      <Notice tone="info" message="Blocked times can't be booked by customers. Use it for events, tournaments, maintenance or a regular group that pays you directly." />

      <SectionTitle
        action={
          <Button title={allSelected ? 'Clear' : 'All courts'} variant="ghost" compact onPress={() => setCourtIds(allSelected ? [] : courts.data.map((court) => court.id))} />
        }
      >
        Courts
      </SectionTitle>
      <View style={styles.wrap}>
        {courts.data.map((court) => (
          <Chip key={court.id} label={court.name} selected={courtIds.includes(court.id)} onPress={() => toggleCourt(court.id)} />
        ))}
      </View>
      {errors.court_ids ? <Notice message={errors.court_ids} /> : null}

      <SectionTitle>{repeat ? 'First day' : 'Day'}</SectionTitle>
      <DateStrip dates={DATES} selected={date} onSelect={setDate} />
      <Text style={font.small}>{formatDate(date, false)}</Text>
      {errors.date ? <Notice message={errors.date} /> : null}

      <SectionTitle>From</SectionTitle>
      <ChipRow>
        {TIMES.slice(0, -1).map((time) => (
          <Chip key={time} label={formatTime(time)} selected={start === time} onPress={() => pickStart(time)} />
        ))}
      </ChipRow>
      <SectionTitle>To</SectionTitle>
      <ChipRow>
        {endChoices.map((time) => (
          <Chip key={time} label={formatTime(time)} selected={end === time} onPress={() => setEnd(time)} />
        ))}
      </ChipRow>

      <SwitchRow label="Repeat every week" value={repeat} onValueChange={setRepeat} />
      {repeat ? (
        <>
          <Text style={font.small}>Every {weekday}, for</Text>
          <ChipRow>
            {WEEK_CHOICES.map((count) => (
              <Chip key={count} label={`${count} weeks`} selected={weeks === count} onPress={() => setWeeks(count)} />
            ))}
          </ChipRow>
        </>
      ) : null}

      <TextField label="Reason (customers don't see this)" value={reason} onChangeText={setReason} placeholder="Tournament, maintenance, league night…" maxLength={255} error={errors.reason} />
      <TextField label="Notes (optional)" value={notes} onChangeText={setNotes} maxLength={2000} multiline />

      {conflicts.length ? (
        <Card>
          <Text style={font.heading}>Some of these times are taken</Text>
          {conflicts.map((conflict) => (
            <Text key={conflict} style={font.small}>
              • {conflict}
            </Text>
          ))}
          <Text style={font.small}>Cancel those bookings first, or block every other time and leave these out.</Text>
          <Button title="Skip those, block the rest" variant="secondary" onPress={() => save.mutate(true)} loading={save.isPending && save.variables === true} />
        </Card>
      ) : save.isError && !Object.keys(errors).length ? (
        <Notice message={errorMessage(save.error)} />
      ) : null}
    </Screen>
  );
}

const styles = StyleSheet.create({
  wrap: { flexDirection: 'row', flexWrap: 'wrap', gap: spacing.sm },
});
