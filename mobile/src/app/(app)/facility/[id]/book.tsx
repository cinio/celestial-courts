import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { StyleSheet, Text, View } from 'react-native';

import { DateStrip } from '@/components/DateStrip';
import { selectedSlots, SlotPicker, slotsTotal, type SlotSelection } from '@/components/SlotPicker';
import { Button, Chip, ChipRow, EmptyState, ErrorView, LoadingView, Notice, Screen, TextField } from '@/components/ui';
import { api, ApiError, errorMessage } from '@/lib/api';
import { formatDate, formatTimeRange, peso, upcomingDates } from '@/lib/format';
import { useFacility } from '@/lib/queries';
import { font } from '@/lib/theme';
import type { Booking, FacilityAvailability } from '@/lib/types';

const DATES = upcomingDates(14);

export default function BookScreen() {
  const facilityId = Number(useLocalSearchParams<{ id: string }>().id);
  const queryClient = useQueryClient();
  const facility = useFacility(facilityId);
  const [date, setDate] = useState(DATES[0]);
  const [sportId, setSportId] = useState<number | null>(null);
  const [selection, setSelection] = useState<SlotSelection | null>(null);
  const [notes, setNotes] = useState('');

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
      router.replace(`/booking/${booking.id}`);
    },
    onError: (error) => {
      // Someone else got there first: show the fresh slots.
      if (error instanceof ApiError && (error.status === 409 || error.status === 422)) {
        setSelection(null);
        availability.refetch();
      }
    },
  });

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
              <Text style={font.small}> · pay at the venue</Text>
            </Text>
          ) : (
            <Text style={font.small}>Tap a time to select it. Tap the next one to make it longer.</Text>
          )}
          <Button title="Hold this time" onPress={() => hold.mutate()} loading={hold.isPending} disabled={!picked} />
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
        <TextField label="Note for the facility (optional)" value={notes} onChangeText={setNotes} maxLength={500} multiline />
      ) : null}
    </Screen>
  );
}

const styles = StyleSheet.create({
  loading: { minHeight: 200 },
  total: { fontSize: 17, fontWeight: '700' },
});
