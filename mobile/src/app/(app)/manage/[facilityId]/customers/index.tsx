import { useInfiniteQuery } from '@tanstack/react-query';
import { router, useLocalSearchParams } from 'expo-router';
import { useEffect, useState } from 'react';
import { ActivityIndicator, FlatList, RefreshControl, StyleSheet, Text, View } from 'react-native';

import { Card, EmptyState, ErrorView, LoadingView, TextField } from '@/components/ui';
import { api, errorMessage } from '@/lib/api';
import { formatDate, peso } from '@/lib/format';
import { font, spacing } from '@/lib/theme';
import type { FacilityCustomer } from '@/lib/types';

/** Everyone who booked here: accounts and walk-in guests, most recent first. */
export default function CustomersScreen() {
  const facilityId = Number(useLocalSearchParams<{ facilityId: string }>().facilityId);
  const [text, setText] = useState('');
  const [search, setSearch] = useState('');

  // Search once typing pauses.
  useEffect(() => {
    const timer = setTimeout(() => setSearch(text.trim()), 350);
    return () => clearTimeout(timer);
  }, [text]);

  const customers = useInfiniteQuery({
    queryKey: ['facility-customers', facilityId, search],
    queryFn: ({ pageParam }) => api.get<FacilityCustomer[]>(`/facilities/${facilityId}/customers`, { search, page: pageParam }),
    initialPageParam: 1,
    getNextPageParam: (last) => (last.meta && last.meta.current_page < last.meta.last_page ? last.meta.current_page + 1 : undefined),
  });

  const items = customers.data?.pages.flatMap((page) => page.data) ?? [];

  const header = (
    <View style={styles.header}>
      <TextField
        label="Search"
        value={text}
        onChangeText={setText}
        placeholder="Name, email, phone or booking number"
        autoCapitalize="none"
        autoCorrect={false}
        clearButtonMode="while-editing"
      />
    </View>
  );

  const open = (customer: FacilityCustomer) =>
    router.push({
      pathname: '/manage/[facilityId]/customers/bookings',
      params: {
        facilityId: String(facilityId),
        name: customer.name,
        ...(customer.user_id ? { userId: String(customer.user_id) } : { guestName: customer.name }),
      },
    });

  return (
    <FlatList
      data={items}
      keyExtractor={(customer, index) => `${customer.user_id ?? 'guest'}-${customer.name}-${index}`}
      ListHeaderComponent={header}
      contentContainerStyle={styles.list}
      keyboardShouldPersistTaps="handled"
      renderItem={({ item }) => (
        <View style={styles.item}>
          <Card onPress={() => open(item)}>
            <View style={styles.rowBetween}>
              <Text style={font.heading}>{item.name}</Text>
              <Text style={font.body}>{peso(item.total_spent)}</Text>
            </View>
            <Text style={font.small}>
              {item.walk_in ? 'Walk-in · ' : ''}
              {[item.phone, item.email].filter(Boolean).join(' · ') || 'No contact details'}
            </Text>
            <Text style={font.small}>
              {item.bookings} {item.bookings === 1 ? 'booking' : 'bookings'}
              {item.upcoming ? ` · ${item.upcoming} upcoming` : ''}
              {item.no_shows ? ` · ${item.no_shows} no-show` : ''}
              {item.cancelled ? ` · ${item.cancelled} cancelled` : ''}
              {item.last_booking_at ? ` · last ${formatDate(item.last_booking_at.slice(0, 10))}` : ''}
            </Text>
          </Card>
        </View>
      )}
      ItemSeparatorComponent={() => <View style={styles.separator} />}
      ListEmptyComponent={
        customers.isPending ? (
          <LoadingView />
        ) : customers.isError ? (
          <ErrorView message={errorMessage(customers.error)} onRetry={() => customers.refetch()} />
        ) : (
          <EmptyState icon="people-outline" title={search ? 'No one matches' : 'No customers yet'} />
        )
      }
      onEndReached={() => customers.hasNextPage && !customers.isFetchingNextPage && customers.fetchNextPage()}
      onEndReachedThreshold={0.4}
      ListFooterComponent={customers.isFetchingNextPage ? <ActivityIndicator style={styles.more} /> : undefined}
      refreshControl={<RefreshControl refreshing={customers.isRefetching && !customers.isFetchingNextPage} onRefresh={() => void customers.refetch()} />}
    />
  );
}

const styles = StyleSheet.create({
  header: { padding: spacing.lg, paddingBottom: spacing.sm },
  list: { paddingBottom: spacing.xxl },
  item: { paddingHorizontal: spacing.lg },
  separator: { height: spacing.md },
  rowBetween: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', gap: spacing.sm },
  more: { margin: spacing.lg },
});
