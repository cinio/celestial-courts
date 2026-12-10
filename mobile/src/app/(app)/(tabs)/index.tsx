import { Ionicons } from '@expo/vector-icons';
import { useInfiniteQuery } from '@tanstack/react-query';
import { router } from 'expo-router';
import { useEffect, useState } from 'react';
import { ActivityIndicator, FlatList, RefreshControl, StyleSheet, TextInput, View } from 'react-native';

import { FacilityCard } from '@/components/FacilityCard';
import { Chip, ChipRow, EmptyState, ErrorView, LoadingView } from '@/components/ui';
import { api, errorMessage } from '@/lib/api';
import { formatDate, upcomingDates } from '@/lib/format';
import { useSports } from '@/lib/queries';
import { colors, radius, spacing } from '@/lib/theme';
import type { Facility } from '@/lib/types';

const DATE_CHOICES = upcomingDates(7);

export default function ExploreScreen() {
  const [text, setText] = useState('');
  const [q, setQ] = useState('');
  const [sportId, setSportId] = useState<number | null>(null);
  const [date, setDate] = useState<string | null>(null);
  const sports = useSports();

  // Search as the user types, without a request per keystroke.
  useEffect(() => {
    const timer = setTimeout(() => setQ(text.trim()), 350);
    return () => clearTimeout(timer);
  }, [text]);

  const search = useInfiniteQuery({
    queryKey: ['facilities', 'search', { q, sportId, date }],
    queryFn: ({ pageParam }) => api.get<Facility[]>('/facilities', { q, sport_id: sportId, date, page: pageParam, per_page: 20 }),
    initialPageParam: 1,
    getNextPageParam: (last) => (last.meta && last.meta.current_page < last.meta.last_page ? last.meta.current_page + 1 : undefined),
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
      <ChipRow>
        <Chip label="Any day" selected={date === null} onPress={() => setDate(null)} />
        {DATE_CHOICES.map((d) => (
          <Chip key={d} label={formatDate(d)} selected={date === d} onPress={() => setDate(d)} />
        ))}
      </ChipRow>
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
    <FlatList
      data={facilities}
      keyExtractor={(facility) => String(facility.id)}
      ListHeaderComponent={header}
      contentContainerStyle={styles.list}
      renderItem={({ item }) => (
        <View style={styles.item}>
          <FacilityCard facility={item} onPress={() => router.push(`/facility/${item.id}`)} />
        </View>
      )}
      ItemSeparatorComponent={() => <View style={styles.separator} />}
      ListEmptyComponent={
        <EmptyState
          title="No facilities found"
          message={date ? 'Nothing has a free court that day. Try another day or sport.' : 'Try another search or sport.'}
        />
      }
      onEndReached={() => search.hasNextPage && !search.isFetchingNextPage && search.fetchNextPage()}
      onEndReachedThreshold={0.4}
      ListFooterComponent={search.isFetchingNextPage ? <ActivityIndicator style={styles.more} /> : undefined}
      refreshControl={<RefreshControl refreshing={search.isRefetching && !search.isFetchingNextPage} onRefresh={() => void search.refetch()} />}
      keyboardShouldPersistTaps="handled"
    />
  );
}

const styles = StyleSheet.create({
  flex: { flex: 1 },
  list: { paddingBottom: spacing.xxl },
  filters: { padding: spacing.lg, paddingBottom: spacing.sm, gap: spacing.sm },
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
});
