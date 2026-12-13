import { useInfiniteQuery } from '@tanstack/react-query';
import { router, useFocusEffect } from 'expo-router';
import { useCallback, useEffect, useState } from 'react';
import { ActivityIndicator, FlatList, RefreshControl, StyleSheet, View } from 'react-native';

import { api, errorMessage } from '@/lib/api';
import { useMyFacilities } from '@/lib/queries';
import { spacing } from '@/lib/theme';
import type { Booking, Facility, StaffPermission } from '@/lib/types';

import { BookingCard } from './BookingCard';
import { Button, Chip, ChipRow, EmptyState, ErrorView, LoadingView, TextField } from './ui';

const SCOPES = [
  { value: 'upcoming', label: 'Upcoming' },
  { value: 'past', label: 'Past' },
  { value: 'cancelled', label: 'Cancelled' },
] as const;

type Scope = (typeof SCOPES)[number]['value'];

/**
 * The Bookings tab of owners and staff: what customers booked at the
 * facilities they run (staff: where they may see bookings), with a facility
 * filter, a search, and New booking for walk-ins and callers.
 */
export function ManagedBookings() {
  const facilities = useMyFacilities();
  const [scope, setScope] = useState<Scope>('upcoming');
  const [facilityId, setFacilityId] = useState<number | null>(null);
  const [text, setText] = useState('');
  const [search, setSearch] = useState('');

  useEffect(() => {
    const timer = setTimeout(() => setSearch(text.trim()), 350);
    return () => clearTimeout(timer);
  }, [text]);

  const bookings = useInfiniteQuery({
    queryKey: ['owner-bookings', scope, facilityId, search],
    queryFn: ({ pageParam }) => api.get<Booking[]>('/managed-bookings', { scope, facility_id: facilityId, search, page: pageParam }),
    initialPageParam: 1,
    getNextPageParam: (last) => (last.meta && last.meta.current_page < last.meta.last_page ? last.meta.current_page + 1 : undefined),
  });

  // Staff check in, confirm and cancel elsewhere: refresh on return.
  const { refetch } = bookings;
  useFocusEffect(
    useCallback(() => {
      refetch();
    }, [refetch]),
  );

  const items = bookings.data?.pages.flatMap((page) => page.data) ?? [];
  const [picking, setPicking] = useState(false);
  const may = (facility: Facility, ...permissions: StaffPermission[]) =>
    facility.membership?.role === 'owner' || permissions.some((p) => facility.membership?.permissions.includes(p));
  const visible = facilities.data?.filter((facility) => may(facility, 'manage-bookings', 'check-in')) ?? [];
  // Where they can book walk-ins (any front-desk staff) and callers.
  const bookable = facilities.data?.filter((facility) => may(facility, 'manage-bookings', 'check-in')) ?? [];
  const selected = bookable.find((facility) => facility.id === facilityId);

  const newBooking = () => {
    const only = selected ?? (bookable.length === 1 ? bookable[0] : null);

    if (only) router.push(`/manage/${only.id}/new-booking`);
    else setPicking((open) => !open);
  };

  const header = (
    <View style={styles.header}>
      <ChipRow>
        {SCOPES.map((s) => (
          <Chip key={s.value} label={s.label} selected={scope === s.value} onPress={() => setScope(s.value)} />
        ))}
      </ChipRow>
      {bookable.length ? (
        <Button title={selected ? `Walk-in booking at ${selected.name}` : 'Walk-in booking'} icon="add-circle-outline" onPress={newBooking} />
      ) : null}
      {picking && !selected && bookable.length > 1 ? (
        <View style={styles.picker}>
          {bookable.map((facility) => (
            <Button
              key={facility.id}
              title={facility.name}
              variant="secondary"
              compact
              onPress={() => {
                setPicking(false);
                router.push(`/manage/${facility.id}/new-booking`);
              }}
            />
          ))}
        </View>
      ) : null}
      {visible.length > 1 ? (
        <ChipRow>
          <Chip label="All facilities" selected={facilityId === null} onPress={() => setFacilityId(null)} />
          {visible.map((facility) => (
            <Chip key={facility.id} label={facility.name} selected={facilityId === facility.id} onPress={() => setFacilityId(facility.id)} />
          ))}
        </ChipRow>
      ) : null}
      <TextField
        label="Search"
        value={text}
        onChangeText={setText}
        placeholder="Customer name, phone or booking number"
        autoCapitalize="none"
        autoCorrect={false}
        clearButtonMode="while-editing"
      />
    </View>
  );

  return (
    <FlatList
      data={items}
      keyExtractor={(booking) => String(booking.id)}
      ListHeaderComponent={header}
      contentContainerStyle={styles.list}
      keyboardShouldPersistTaps="handled"
      renderItem={({ item }) => (
        <View style={styles.item}>
          <BookingCard booking={item} showCustomer onPress={() => router.push(`/booking/${item.id}`)} />
        </View>
      )}
      ItemSeparatorComponent={() => <View style={styles.separator} />}
      ListEmptyComponent={
        bookings.isPending ? (
          <LoadingView />
        ) : bookings.isError ? (
          <ErrorView message={errorMessage(bookings.error)} onRetry={() => bookings.refetch()} />
        ) : facilities.data && visible.length === 0 ? (
          <EmptyState icon="lock-closed-outline" title="Bookings aren’t part of your role" message="Ask the owner for the Check in or Manage bookings permission." />
        ) : (
          <EmptyState
            icon="calendar-outline"
            title={search ? 'No bookings match' : scope === 'upcoming' ? 'No upcoming bookings' : scope === 'past' ? 'No past bookings' : 'Nothing cancelled'}
          />
        )
      }
      onEndReached={() => bookings.hasNextPage && !bookings.isFetchingNextPage && bookings.fetchNextPage()}
      onEndReachedThreshold={0.4}
      ListFooterComponent={bookings.isFetchingNextPage ? <ActivityIndicator style={styles.more} /> : undefined}
      refreshControl={<RefreshControl refreshing={bookings.isRefetching && !bookings.isFetchingNextPage} onRefresh={() => void bookings.refetch()} />}
    />
  );
}

const styles = StyleSheet.create({
  header: { padding: spacing.lg, paddingBottom: spacing.sm, gap: spacing.sm },
  list: { paddingBottom: spacing.xxl },
  item: { paddingHorizontal: spacing.lg },
  separator: { height: spacing.md },
  more: { margin: spacing.lg },
  picker: { gap: spacing.sm },
});
