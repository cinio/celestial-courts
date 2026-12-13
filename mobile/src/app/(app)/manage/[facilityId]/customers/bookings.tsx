import { useInfiniteQuery } from '@tanstack/react-query';
import { router, Stack, useFocusEffect, useLocalSearchParams } from 'expo-router';
import { useCallback } from 'react';
import { ActivityIndicator, FlatList, RefreshControl, StyleSheet, View } from 'react-native';

import { BookingCard } from '@/components/BookingCard';
import { EmptyState, ErrorView, LoadingView } from '@/components/ui';
import { api, errorMessage } from '@/lib/api';
import { spacing } from '@/lib/theme';
import type { Booking } from '@/lib/types';

/** One customer's (or walk-in guest's) bookings at this facility, newest first. */
export default function CustomerBookingsScreen() {
  const params = useLocalSearchParams<{ facilityId: string; userId?: string; guestName?: string; name?: string }>();
  const facilityId = Number(params.facilityId);

  const bookings = useInfiniteQuery({
    queryKey: ['facility-bookings', facilityId, 'customer', params.userId ?? null, params.guestName ?? null],
    queryFn: ({ pageParam }) =>
      api.get<Booking[]>(`/facilities/${facilityId}/bookings`, {
        customer_id: params.userId,
        guest_name: params.userId ? undefined : params.guestName,
        page: pageParam,
        per_page: 30,
      }),
    initialPageParam: 1,
    getNextPageParam: (last) => (last.meta && last.meta.current_page < last.meta.last_page ? last.meta.current_page + 1 : undefined),
  });

  const { refetch } = bookings;
  useFocusEffect(
    useCallback(() => {
      refetch();
    }, [refetch]),
  );

  const items = bookings.data?.pages.flatMap((page) => page.data) ?? [];

  return (
    <>
      <Stack.Screen options={{ title: params.name ?? 'Customer' }} />
      {bookings.isPending ? (
        <LoadingView />
      ) : bookings.isError && !items.length ? (
        <ErrorView message={errorMessage(bookings.error)} onRetry={() => bookings.refetch()} />
      ) : (
        <FlatList
          data={items}
          keyExtractor={(booking) => String(booking.id)}
          contentContainerStyle={styles.list}
          renderItem={({ item }) => <BookingCard booking={item} onPress={() => router.push(`/booking/${item.id}`)} />}
          ItemSeparatorComponent={() => <View style={styles.separator} />}
          ListEmptyComponent={<EmptyState icon="calendar-outline" title="No bookings" />}
          onEndReached={() => bookings.hasNextPage && !bookings.isFetchingNextPage && bookings.fetchNextPage()}
          onEndReachedThreshold={0.4}
          ListFooterComponent={bookings.isFetchingNextPage ? <ActivityIndicator style={styles.more} /> : undefined}
          refreshControl={<RefreshControl refreshing={bookings.isRefetching && !bookings.isFetchingNextPage} onRefresh={() => void bookings.refetch()} />}
        />
      )}
    </>
  );
}

const styles = StyleSheet.create({
  list: { padding: spacing.lg, paddingBottom: spacing.xxl },
  separator: { height: spacing.md },
  more: { margin: spacing.lg },
});
