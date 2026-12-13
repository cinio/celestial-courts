import { useInfiniteQuery, useQuery } from '@tanstack/react-query';
import { router, useFocusEffect } from 'expo-router';
import { useCallback, useState } from 'react';
import { ActivityIndicator, FlatList, RefreshControl, StyleSheet, Text, View } from 'react-native';

import { BookingCard } from '@/components/BookingCard';
import { ManagedBookings } from '@/components/ManagedBookings';
import { seesOnlyOwnFacilities, useAuth } from '@/lib/auth';
import { Button, Card, Chip, ChipRow, EmptyState, ErrorView, LoadingView, SectionTitle } from '@/components/ui';
import { api, errorMessage } from '@/lib/api';
import { formatDate, formatTime, formatTimeRange, peso, WEEKDAYS } from '@/lib/format';
import { font, spacing } from '@/lib/theme';
import type { Booking, BookingSeries } from '@/lib/types';

const SCOPES = [
  { value: 'upcoming', label: 'Upcoming' },
  { value: 'past', label: 'Past' },
  { value: 'cancelled', label: 'Cancelled' },
] as const;

type Scope = (typeof SCOPES)[number]['value'];

/** Customers see their own bookings; owners and staff see customers' bookings at their venues. */
export default function BookingsTab() {
  const { user } = useAuth();

  return seesOnlyOwnFacilities(user) ? <ManagedBookings /> : <MyBookings />;
}

function MyBookings() {
  const [scope, setScope] = useState<Scope>('upcoming');

  const bookings = useInfiniteQuery({
    queryKey: ['bookings', scope],
    queryFn: ({ pageParam }) => api.get<Booking[]>('/bookings', { scope, page: pageParam }),
    initialPageParam: 1,
    getNextPageParam: (last) => (last.meta && last.meta.current_page < last.meta.last_page ? last.meta.current_page + 1 : undefined),
  });

  const series = useQuery({
    queryKey: ['booking-series'],
    queryFn: async () => (await api.get<BookingSeries[]>('/booking-series')).data,
  });

  // Statuses change elsewhere (confirm, cancel, check-in): refresh on return.
  const { refetch } = bookings;
  const { refetch: refetchSeries } = series;
  useFocusEffect(
    useCallback(() => {
      refetch();
      refetchSeries();
    }, [refetch, refetchSeries]),
  );

  const running = (series.data ?? []).filter((s) => s.status === 'active' && s.upcoming_weeks > 0);

  const items = bookings.data?.pages.flatMap((page) => page.data) ?? [];

  const header = (
    <View style={styles.header}>
      <ChipRow>
        {SCOPES.map((s) => (
          <Chip key={s.value} label={s.label} selected={scope === s.value} onPress={() => setScope(s.value)} />
        ))}
      </ChipRow>
      {scope === 'upcoming' && running.length ? (
        <View style={styles.weekly}>
          <SectionTitle>Weekly</SectionTitle>
          {running.map((s) => (
            <Card key={s.id} onPress={() => router.push(`/weekly/${s.id}`)}>
              <Text style={font.heading}>
                {WEEKDAYS[s.day_of_week]}s, {formatTimeRange(s.start_time, s.end_time)}
              </Text>
              <Text style={font.small}>
                {s.facility?.name} · {s.court?.name}
              </Text>
              <Text style={font.small}>
                {s.upcoming_weeks} {s.upcoming_weeks === 1 ? 'week' : 'weeks'} left
                {s.next_start_at ? ` · next ${formatDate(s.next_start_at.slice(0, 10))} ${formatTime(s.next_start_at)}` : ''} · {peso(s.per_week_total)} a week
              </Text>
            </Card>
          ))}
          <SectionTitle>All bookings</SectionTitle>
        </View>
      ) : null}
    </View>
  );

  if (bookings.isPending) {
    return (
      <View style={styles.flex}>
        {header}
        <LoadingView />
      </View>
    );
  }

  if (bookings.isError && !items.length) {
    return (
      <View style={styles.flex}>
        {header}
        <ErrorView message={errorMessage(bookings.error)} onRetry={() => bookings.refetch()} />
      </View>
    );
  }

  return (
    <FlatList
      data={items}
      keyExtractor={(booking) => String(booking.id)}
      ListHeaderComponent={header}
      contentContainerStyle={styles.list}
      renderItem={({ item }) => (
        <View style={styles.item}>
          <BookingCard booking={item} onPress={() => router.push(`/booking/${item.id}`)} />
        </View>
      )}
      ItemSeparatorComponent={() => <View style={styles.separator} />}
      ListEmptyComponent={
        <EmptyState
          icon="calendar-outline"
          title={scope === 'upcoming' ? 'No upcoming bookings' : scope === 'past' ? 'No past bookings' : 'Nothing cancelled'}
          action={scope === 'upcoming' ? <Button title="Find a court" variant="secondary" onPress={() => router.navigate('/')} /> : undefined}
        />
      }
      onEndReached={() => bookings.hasNextPage && !bookings.isFetchingNextPage && bookings.fetchNextPage()}
      onEndReachedThreshold={0.4}
      ListFooterComponent={bookings.isFetchingNextPage ? <ActivityIndicator style={styles.more} /> : undefined}
      refreshControl={<RefreshControl refreshing={bookings.isRefetching && !bookings.isFetchingNextPage} onRefresh={() => void bookings.refetch()} />}
    />
  );
}

const styles = StyleSheet.create({
  flex: { flex: 1 },
  header: { padding: spacing.lg, paddingBottom: spacing.sm },
  weekly: { gap: spacing.md, marginTop: spacing.md },
  list: { paddingBottom: spacing.xxl },
  item: { paddingHorizontal: spacing.lg },
  separator: { height: spacing.md },
  more: { margin: spacing.lg },
});
