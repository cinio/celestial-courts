import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { StyleSheet, Text, View } from 'react-native';

import { DateStrip } from '@/components/DateStrip';
import { selectedSlots, SlotPicker, slotsTotal, type SlotSelection } from '@/components/SlotPicker';
import { Button, Chip, ChipRow, EmptyState, ErrorView, LoadingView, Notice, Screen, SwitchRow, TextField } from '@/components/ui';
import { api, errorMessage, isSlotTaken } from '@/lib/api';
import { formatDate, formatTimeRange, peso, upcomingDates, WEEKDAYS } from '@/lib/format';
import { useFacility } from '@/lib/queries';
import { font } from '@/lib/theme';
import type { Booking, FacilityAvailability } from '@/lib/types';

const DATES = upcomingDates(14);
/** Weekly bookings: 2 to 8 weeks (the API's series_max_weeks). */
const WEEK_CHOICES = [2, 3, 4, 6, 8];

export default function BookScreen() {
  const facilityId = Number(useLocalSearchParams<{ id: string }>().id);
  const queryClient = useQueryClient();
  const facility = useFacility(facilityId);
  const [date, setDate] = useState(DATES[0]);
  const [sportId, setSportId] = useState<number | null>(null);
  const [selection, setSelection] = useState<SlotSelection | null>(null);
  const [notes, setNotes] = useState('');
  const [weekly, setWeekly] = useState(false);
  const [weeks, setWeeks] = useState(4);

  const availability = useQuery({
    queryKey: ['availability', facilityId, date, sportId],
    queryFn: async () => (await api.get<FacilityAvailability>(`/facilities/${facilityId}/availability`, { date, sport_id: sportId })).data,
  });

  const picked = selectedSlots(availability.data?.courts ?? [], selection);

  const hold = useMutation({
    mutationFn: async () => {
      if (!picked) throw new Error('Pick a time first.');

      const { data } = await api.post<Booking>('/bookings', {
        court_id: picked.court.id,
        start_at: picked.slots[0].start_at,
        end_at: picked.slots[picked.slots.length - 1].end_at,
        notes: notes.trim() || undefined,
      });

      return data;
    },
    onSuccess: (booking) => {
      queryClient.invalidateQueries({ queryKey: ['bookings'] });
      // Straight on to paying for it.
      router.replace(`/booking/${booking.id}?pay=1`);
    },
    onError: (error) => {
      // Someone else got there first: show the fresh slots.
      if (isSlotTaken(error)) {
        setSelection(null);
        availability.refetch();
      }
    },
  });

  const seeWeeks = () => {
    if (!picked) return;

    router.push({
      pathname: '/facility/[id]/weekly',
      params: {
        id: String(facilityId),
        courtId: String(picked.court.id),
        courtName: picked.court.name,
        startAt: picked.slots[0].start_at,
        endAt: picked.slots[picked.slots.length - 1].end_at,
        weeks: String(weeks),
        notes: notes.trim(),
      },
    });
  };

  const weekday = WEEKDAYS[((new Date(`${date}T00:00:00`).getDay() + 6) % 7) + 1];

  const changeDate = (d: string) => {
    setDate(d);
    setSelection(null);
    hold.reset();
  };

  const sports = facility.data?.sports ?? [];

  return (
    <Screen
      refreshing={availability.isRefetching}
      onRefresh={() => availability.refetch()}
      footer={
        <>
          {picked ? (
            <Text style={font.body}>
              {picked.court.name} · {formatDate(date)} · {formatTimeRange(picked.slots[0].start_at, picked.slots[picked.slots.length - 1].end_at)}
              {'\n'}
              <Text style={styles.total}>{peso(slotsTotal(picked.slots))}</Text>
              <Text style={font.small}>{weekly ? ` a week · ${weeks} weeks · all paid now, online` : ' · pay online: GCash, Maya, QR Ph or card'}</Text>
            </Text>
          ) : (
            <Text style={font.small}>Tap a time to select it. Tap the next one to make it longer.</Text>
          )}
          {weekly ? (
            <Button title={`Check ${weeks} ${weekday}s`} icon="repeat-outline" onPress={seeWeeks} disabled={!picked} />
          ) : (
            <Button title="Book and pay" icon="card-outline" onPress={() => hold.mutate()} loading={hold.isPending} disabled={!picked} />
          )}
        </>
      }
    >
      <DateStrip dates={DATES} selected={date} onSelect={changeDate} />

      {sports.length > 1 ? (
        <ChipRow>
          <Chip label="All sports" selected={sportId === null} onPress={() => { setSportId(null); setSelection(null); }} />
          {sports.map((sport) => (
            <Chip key={sport.id} label={sport.name} selected={sportId === sport.id} onPress={() => { setSportId(sport.id); setSelection(null); }} />
          ))}
        </ChipRow>
      ) : null}

      <Notice message={hold.isError ? errorMessage(hold.error) : null} />

      {availability.isPending ? (
        <View style={styles.loading}>
          <LoadingView />
        </View>
      ) : availability.isError ? (
        <ErrorView message={errorMessage(availability.error)} onRetry={() => availability.refetch()} />
      ) : availability.data.courts.every((court) => court.slots.length === 0) ? (
        <EmptyState icon="moon-outline" title="Closed on this day" message="Pick another day." />
      ) : (
        <SlotPicker courts={availability.data.courts} selection={selection} onChange={setSelection} />
      )}

      {picked ? (
        <>
          <SwitchRow label={`Repeat every ${weekday}`} value={weekly} onValueChange={setWeekly} />
          {weekly ? (
            <>
              <Text style={font.small}>Same court and time every week, all weeks paid now in one payment. Each week can be cancelled on its own, under the venue’s rules.</Text>
              <ChipRow>
                {WEEK_CHOICES.map((count) => (
                  <Chip key={count} label={`${count} weeks`} selected={weeks === count} onPress={() => setWeeks(count)} />
                ))}
              </ChipRow>
            </>
          ) : null}
          <TextField label="Note for the facility (optional)" value={notes} onChangeText={setNotes} maxLength={500} multiline />
        </>
      ) : null}
    </Screen>
  );
}

const styles = StyleSheet.create({
  loading: { minHeight: 200 },
  total: { fontSize: 17, fontWeight: '700' },
});
