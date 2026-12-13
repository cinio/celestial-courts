import { useInfiniteQuery } from '@tanstack/react-query';
import { useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { ActivityIndicator, FlatList, RefreshControl, StyleSheet, Text, View } from 'react-native';
import { Ionicons } from '@expo/vector-icons';

import { Chip, ChipRow, EmptyState, ErrorView, LoadingView, type IconName } from '@/components/ui';
import { api, errorMessage } from '@/lib/api';
import { FACILITY_UTC_OFFSET_HOURS } from '@/lib/config';
import { formatDate, formatTime } from '@/lib/format';
import { useFacility, useFacilityStaff } from '@/lib/queries';
import { colors, font, spacing } from '@/lib/theme';
import type { ActivityEntry } from '@/lib/types';

const AREAS: { value: string | null; label: string }[] = [
  { value: null, label: 'Everything' },
  { value: 'booking', label: 'Bookings' },
  { value: 'block', label: 'Blocks' },
  { value: 'court', label: 'Courts' },
  { value: 'pricing', label: 'Prices' },
  { value: 'hours', label: 'Hours' },
  { value: 'staff', label: 'Staff' },
  { value: 'facility', label: 'Details' },
];

const ICONS: Record<string, IconName> = {
  booking: 'calendar-outline',
  block: 'ban-outline',
  court: 'grid-outline',
  pricing: 'pricetag-outline',
  hours: 'time-outline',
  staff: 'people-outline',
  facility: 'business-outline',
};

/** What the owner and staff did at this facility, newest first (owner only). */
export default function ActivityScreen() {
  const facilityId = Number(useLocalSearchParams<{ facilityId: string }>().facilityId);
  const facility = useFacility(facilityId);
  const staff = useFacilityStaff(facilityId);
  const [area, setArea] = useState<string | null>(null);
  const [userId, setUserId] = useState<number | null>(null);

  const activity = useInfiniteQuery({
    queryKey: ['facility-activity', facilityId, area, userId],
    queryFn: ({ pageParam }) => api.get<ActivityEntry[]>(`/facilities/${facilityId}/activity`, { area, user_id: userId, page: pageParam }),
    initialPageParam: 1,
    getNextPageParam: (last) => (last.meta && last.meta.current_page < last.meta.last_page ? last.meta.current_page + 1 : undefined),
  });

  const people = [
    ...(facility.data ? [{ id: facility.data.owner_id, name: 'Owner' }] : []),
    ...(staff.data ?? []).map((member) => ({ id: member.user.id, name: member.user.name })),
  ];

  const header = (
    <View style={styles.header}>
      <ChipRow>
        {AREAS.map((a) => (
          <Chip key={a.label} label={a.label} selected={area === a.value} onPress={() => setArea(a.value)} />
        ))}
      </ChipRow>
      {people.length > 1 ? (
        <ChipRow>
          <Chip label="Everyone" selected={userId === null} onPress={() => setUserId(null)} />
          {people.map((person) => (
            <Chip key={person.id} label={person.name} selected={userId === person.id} onPress={() => setUserId(person.id)} />
          ))}
        </ChipRow>
      ) : null}
    </View>
  );

  if (activity.isPending) {
    return (
      <View style={styles.flex}>
        {header}
        <LoadingView />
      </View>
    );
  }

  const items = activity.data?.pages.flatMap((page) => page.data) ?? [];

  if (activity.isError && !items.length) {
    return (
      <View style={styles.flex}>
        {header}
        <ErrorView message={errorMessage(activity.error)} onRetry={() => activity.refetch()} />
      </View>
    );
  }

  return (
    <FlatList
      data={items}
      keyExtractor={(entry) => String(entry.id)}
      ListHeaderComponent={header}
      contentContainerStyle={styles.list}
      renderItem={({ item, index }) => {
        const day = dayLabel(item.created_at);
        const showDay = index === 0 || dayLabel(items[index - 1].created_at) !== day;

        return (
          <View style={styles.item}>
            {showDay ? <Text style={styles.day}>{day}</Text> : null}
            <View style={styles.entry}>
              <Ionicons name={ICONS[item.action.split('.')[0]] ?? 'ellipse-outline'} size={18} color={colors.primary} style={styles.icon} />
              <View style={styles.flex}>
                <Text style={font.body}>{item.description}</Text>
                <Text style={font.small}>
                  {item.user?.name ?? 'Someone'} · {timeLabel(item.created_at)}
                </Text>
              </View>
            </View>
          </View>
        );
      }}
      ListEmptyComponent={<EmptyState icon="list-outline" title="Nothing yet" message="Bookings, blocks, price and staff changes by you and your staff show up here." />}
      onEndReached={() => activity.hasNextPage && !activity.isFetchingNextPage && activity.fetchNextPage()}
      onEndReachedThreshold={0.4}
      ListFooterComponent={activity.isFetchingNextPage ? <ActivityIndicator style={styles.more} /> : undefined}
      refreshControl={<RefreshControl refreshing={activity.isRefetching && !activity.isFetchingNextPage} onRefresh={() => void activity.refetch()} />}
    />
  );
}

/** Activity times are instants: show them on the facilities' wall clock, like booking times. */
function wallClock(iso: string): string {
  return new Date(Date.parse(iso) + FACILITY_UTC_OFFSET_HOURS * 3600_000).toISOString().slice(0, 16).replace('T', ' ');
}

function dayLabel(iso: string): string {
  return formatDate(wallClock(iso).slice(0, 10));
}

function timeLabel(iso: string): string {
  return formatTime(wallClock(iso));
}

const styles = StyleSheet.create({
  flex: { flex: 1 },
  header: { padding: spacing.lg, paddingBottom: spacing.sm, gap: spacing.sm },
  list: { paddingBottom: spacing.xxl },
  item: { paddingHorizontal: spacing.lg },
  day: { ...font.small, fontWeight: '700', marginTop: spacing.md, marginBottom: spacing.xs },
  entry: { flexDirection: 'row', gap: spacing.md, paddingVertical: spacing.sm, borderBottomWidth: StyleSheet.hairlineWidth, borderBottomColor: colors.border },
  icon: { marginTop: 2 },
  more: { margin: spacing.lg },
});
