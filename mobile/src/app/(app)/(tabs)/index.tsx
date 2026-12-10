import { Ionicons } from '@expo/vector-icons';
import { useInfiniteQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { router } from 'expo-router';
import { useEffect, useState } from 'react';
import { ActivityIndicator, Alert, FlatList, RefreshControl, StyleSheet, Text, TextInput, View } from 'react-native';

import { CourtPhoto } from '@/components/CourtPhoto';
import { DateStrip } from '@/components/DateStrip';
import { FacilityCard } from '@/components/FacilityCard';
import { PhotoViewer, type ViewerState } from '@/components/PhotoViewer';
import { TimeRangePicker, type TimeRange } from '@/components/TimeRangePicker';
import { Button, Chip, ChipRow, EmptyState, ErrorView, LoadingView } from '@/components/ui';
import { api, ApiError, errorMessage } from '@/lib/api';
import { facilityNow, formatDate, formatTimeRange, peso, upcomingDates } from '@/lib/format';
import { useSports } from '@/lib/queries';
import { colors, font, radius, spacing } from '@/lib/theme';
import type { AvailableCourt, Booking, Facility } from '@/lib/types';

const DATES = upcomingDates(14);

/** The next full hour today, e.g. "18:00" at 5:20 PM. */
function nextHourToday(): string {
  const hour = Number(facilityNow().slice(11, 13)) + 1;

  return `${String(Math.min(hour, 23)).padStart(2, '0')}:00`;
}

export default function ExploreScreen() {
  const queryClient = useQueryClient();
  const [text, setText] = useState('');
  const [q, setQ] = useState('');
  const [sportId, setSportId] = useState<number | null>(null);
  const [date, setDate] = useState(DATES[0]);
  const [time, setTime] = useState<TimeRange | null>(null);
  const [viewer, setViewer] = useState<ViewerState>(null);
  const sports = useSports();

  // Search as the user types, without a request per keystroke.
  useEffect(() => {
    const timer = setTimeout(() => setQ(text.trim()), 350);
    return () => clearTimeout(timer);
  }, [text]);

  const isToday = date === DATES[0];
  const earliestStart = isToday ? nextHourToday() : undefined;

  const changeDate = (d: string) => {
    setDate(d);

    // Drop a time that has already passed on the new day.
    if (time && d === DATES[0] && time.start < nextHourToday()) setTime(null);
  };

  const search = useInfiniteQuery({
    queryKey: ['facilities', 'search', { q, sportId, date, time }],
    queryFn: ({ pageParam }) =>
      api.get<Facility[]>('/facilities', {
        q,
        sport_id: sportId,
        date,
        start_time: time?.start,
        end_time: time?.end,
        page: pageParam,
        per_page: 20,
      }),
    initialPageParam: 1,
    getNextPageParam: (last) => (last.meta && last.meta.current_page < last.meta.last_page ? last.meta.current_page + 1 : undefined),
  });

  // Hold the exact searched time on one court, then confirm on the booking screen.
  // Swipe through the free courts' photos at this venue.
  const openCourtPhotos = (facility: Facility, courtId: number) => {
    const withPhotos = (facility.available_courts ?? []).filter((court) => court.image_url);
    setViewer({
      photos: withPhotos.map((court) => ({ url: court.image_url!, caption: `${court.name} · ${facility.name}` })),
      index: Math.max(0, withPhotos.findIndex((court) => court.id === courtId)),
    });
  };

  const hold = useMutation({
    mutationFn: async (court: AvailableCourt) =>
      (await api.post<Booking>('/bookings', { court_id: court.id, start_at: court.start_at, end_at: court.end_at })).data,
    onSuccess: (booking) => {
      queryClient.invalidateQueries({ queryKey: ['facilities', 'search'] });
      queryClient.invalidateQueries({ queryKey: ['bookings'] });
      router.push(`/booking/${booking.id}`);
    },
    onError: (error) => {
      const taken = error instanceof ApiError && (error.status === 409 || error.status === 422);
      Alert.alert(taken ? 'Just taken' : "Couldn't hold the court", taken ? 'Someone booked that court a moment ago. Here are the courts still free.' : errorMessage(error));
      search.refetch();
    },
  });

  const facilities = search.data?.pages.flatMap((page) => page.data) ?? [];

  const header = (
    <View style={styles.filters}>
      <View style={styles.searchBox}>
        <Ionicons name="search" size={18} color={colors.muted} />
        <TextInput
          value={text}
          onChangeText={setText}
          placeholder="Search facilities"
          placeholderTextColor={colors.muted}
          style={styles.searchInput}
          returnKeyType="search"
          accessibilityLabel="Search facilities"
          clearButtonMode="while-editing"
        />
      </View>

      <ChipRow>
        <Chip label="All sports" selected={sportId === null} onPress={() => setSportId(null)} />
        {sports.data?.map((sport) => (
          <Chip key={sport.id} label={sport.name} selected={sportId === sport.id} onPress={() => setSportId(sport.id)} />
        ))}
      </ChipRow>

      <Text style={styles.label}>Day</Text>
      <DateStrip dates={DATES} selected={date} onSelect={changeDate} />

      <Text style={styles.label}>Time</Text>
      <TimeRangePicker value={time} onChange={setTime} earliestStart={earliestStart} />

      {time ? (
        <Text style={font.small}>
          Courts free {formatDate(date)}, {formatTimeRange(time.start, time.end)}
        </Text>
      ) : null}
    </View>
  );

  if (search.isPending) {
    return (
      <View style={styles.flex}>
        {header}
        <LoadingView />
      </View>
    );
  }

  if (search.isError && !facilities.length) {
    return (
      <View style={styles.flex}>
        {header}
        <ErrorView message={errorMessage(search.error)} onRetry={() => search.refetch()} />
      </View>
    );
  }

  return (
    <>
      <FlatList
        data={facilities}
        keyExtractor={(facility) => String(facility.id)}
        ListHeaderComponent={header}
        contentContainerStyle={styles.list}
        renderItem={({ item }) => (
          <View style={styles.item}>
            <FacilityCard facility={item} onPress={() => router.push(`/facility/${item.id}`)}>
              {time && item.available_courts?.length ? (
                <View style={styles.courts}>
                  {item.available_courts.map((court) => (
                    <View key={court.id} style={styles.court}>
                      <CourtPhoto
                        url={court.image_url}
                        size={44}
                        label={court.name}
                        onPress={() => openCourtPhotos(item, court.id)}
                      />
                      <View style={styles.flex}>
                        <Text style={font.body}>{court.name}</Text>
                        <Text style={font.small}>
                          {court.sport?.name ? `${court.sport.name} · ` : ''}
                          {peso(court.total_price)}
                        </Text>
                      </View>
                      <Button
                        title="Hold"
                        compact
                        onPress={() => hold.mutate(court)}
                        loading={hold.isPending && hold.variables?.id === court.id}
                        disabled={hold.isPending}
                      />
                    </View>
                  ))}
                </View>
              ) : null}
            </FacilityCard>
          </View>
        )}
        ItemSeparatorComponent={() => <View style={styles.separator} />}
        ListEmptyComponent={
          <EmptyState
            title={time ? 'No courts free then' : 'No facilities found'}
            message={
              time
                ? `Nothing is free ${formatDate(date)} from ${formatTimeRange(time.start, time.end)}. Try a shorter time, another hour or another day.`
                : 'Nothing has a free court that day. Try another day or sport.'
            }
          />
        }
        onEndReached={() => search.hasNextPage && !search.isFetchingNextPage && search.fetchNextPage()}
        onEndReachedThreshold={0.4}
        ListFooterComponent={search.isFetchingNextPage ? <ActivityIndicator style={styles.more} /> : undefined}
        refreshControl={<RefreshControl refreshing={search.isRefetching && !search.isFetchingNextPage} onRefresh={() => void search.refetch()} />}
        keyboardShouldPersistTaps="handled"
      />
      <PhotoViewer state={viewer} onClose={() => setViewer(null)} />
    </>
  );
}

const styles = StyleSheet.create({
  flex: { flex: 1 },
  list: { paddingBottom: spacing.xxl },
  filters: { padding: spacing.lg, paddingBottom: spacing.sm, gap: spacing.sm },
  label: { fontSize: 14, fontWeight: '600', color: colors.text, marginTop: spacing.xs },
  searchBox: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: spacing.sm,
    backgroundColor: colors.card,
    borderRadius: radius.md,
    borderWidth: 1,
    borderColor: colors.border,
    paddingHorizontal: spacing.md,
  },
  searchInput: { flex: 1, minHeight: 44, fontSize: 16, color: colors.text },
  item: { paddingHorizontal: spacing.lg },
  separator: { height: spacing.md },
  more: { margin: spacing.lg },
  courts: { borderTopWidth: StyleSheet.hairlineWidth, borderTopColor: colors.border, paddingHorizontal: spacing.lg, paddingBottom: spacing.md },
  court: { flexDirection: 'row', alignItems: 'center', gap: spacing.md, paddingTop: spacing.md },
});
