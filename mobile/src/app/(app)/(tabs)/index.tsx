import { Ionicons } from '@expo/vector-icons';
import { useInfiniteQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { Redirect, router } from 'expo-router';
import * as Location from 'expo-location';
import { useEffect, useState } from 'react';
import { ActivityIndicator, FlatList, Platform, Pressable, RefreshControl, StyleSheet, Text, TextInput, View } from 'react-native';

import { Alert } from '@/lib/alert';
import { CourtPhoto } from '@/components/CourtPhoto';
import { DateStrip } from '@/components/DateStrip';
import { FacilityCard } from '@/components/FacilityCard';
import { PhotoViewer, type ViewerState } from '@/components/PhotoViewer';
import { TimeRangePicker, type TimeRange } from '@/components/TimeRangePicker';
import { Button, Chip, ChipRow, EmptyState, ErrorView, LoadingView } from '@/components/ui';
import { api, ApiError, errorMessage, isSlotTaken } from '@/lib/api';
import { seesOnlyOwnFacilities, useAuth } from '@/lib/auth';
import { facilityNow, formatDate, formatTimeRange, peso, upcomingDates } from '@/lib/format';
import { useFacilityCities, usePlaces, useSports } from '@/lib/queries';
import { colors, font, radius, spacing } from '@/lib/theme';
import type { AvailableCourt, Booking, Facility } from '@/lib/types';

const DATES = upcomingDates(14);
/** "Near me" lists facilities within this distance, nearest first. */
const NEAR_ME_KM = 10;

/** Where to look: anywhere, one city, near the user, or near a place they searched for. */
type Area =
  | { kind: 'anywhere' }
  | { kind: 'city'; city: string }
  | { kind: 'near'; lat: number; lng: number }
  | { kind: 'place'; lat: number; lng: number; label: string };

/** The next full hour today, e.g. "18:00" at 5:20 PM. */
function nextHourToday(): string {
  const hour = Number(facilityNow().slice(11, 13)) + 1;

  return `${String(Math.min(hour, 23)).padStart(2, '0')}:00`;
}

/** Owners and staff have no Explore tab: they only see their own facilities, in Manage. */
export default function ExploreTab() {
  const { user } = useAuth();

  return seesOnlyOwnFacilities(user) ? <Redirect href="/manage" /> : <ExploreScreen />;
}

function ExploreScreen() {
  const queryClient = useQueryClient();
  const [text, setText] = useState('');
  const [q, setQ] = useState('');
  const [sportId, setSportId] = useState<number | null>(null);
  const [date, setDate] = useState(DATES[0]);
  const [time, setTime] = useState<TimeRange | null>(null);
  const [viewer, setViewer] = useState<ViewerState>(null);
  const [area, setArea] = useState<Area>({ kind: 'anywhere' });
  const [locating, setLocating] = useState(false);
  const sports = useSports();
  const cities = useFacilityCities();
  // Places matching what is typed, to search near one ("IT Park", "SM Seaside").
  const places = usePlaces(q, area.kind !== 'place');

  // Ask for the location once, when "Near me" is chosen; nothing is sent until then.
  const searchNearMe = async () => {
    if (area.kind === 'near') return;
    setLocating(true);

    try {
      const permission = await Location.requestForegroundPermissionsAsync();
      if (!permission.granted) {
        Alert.alert('Location is off', 'Allow Celestial Courts to use your location to find courts near you, or pick a city instead.');
        return;
      }

      const position =
        (Platform.OS !== 'web' ? await Location.getLastKnownPositionAsync({ maxAge: 5 * 60_000 }) : null) ??
        (await Location.getCurrentPositionAsync({ accuracy: Location.Accuracy.Balanced }));
      setArea({ kind: 'near', lat: position.coords.latitude, lng: position.coords.longitude });
    } catch {
      Alert.alert("Couldn't find you", 'Your location is not available right now. Pick a city instead, or try again.');
    } finally {
      setLocating(false);
    }
  };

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
    queryKey: ['facilities', 'search', { q, sportId, date, time, area }],
    queryFn: ({ pageParam }) =>
      api.get<Facility[]>('/facilities', {
        q,
        sport_id: sportId,
        city: area.kind === 'city' ? area.city : undefined,
        lat: area.kind === 'near' || area.kind === 'place' ? area.lat : undefined,
        lng: area.kind === 'near' || area.kind === 'place' ? area.lng : undefined,
        radius_km: area.kind === 'near' || area.kind === 'place' ? NEAR_ME_KM : undefined,
        date,
        start_time: time?.start,
        end_time: time?.end,
        page: pageParam,
        per_page: 20,
      }),
    initialPageParam: 1,
    getNextPageParam: (last) => (last.meta && last.meta.current_page < last.meta.last_page ? last.meta.current_page + 1 : undefined),
  });

  // Hold the exact searched time on one court, then pay for it on the booking screen.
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
      // Straight on to paying for it.
      router.push(`/booking/${booking.id}?pay=1`);
    },
    onError: (error) => {
      if (isSlotTaken(error)) {
        Alert.alert('Just taken', 'Someone booked that court a moment ago. Here are the courts still free.');
        search.refetch();
        return;
      }

      // Not about the court, e.g. too many unconfirmed bookings: say why, and where to fix it.
      const tooManyHolds = error instanceof ApiError && !!error.errors.court_id;
      Alert.alert(
        "Couldn't book the court",
        errorMessage(error),
        tooManyHolds
          ? [
              { text: 'OK', style: 'cancel' },
              { text: 'My bookings', onPress: () => router.navigate('/bookings') },
            ]
          : undefined,
      );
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
          placeholder="Name, area or city"
          placeholderTextColor={colors.muted}
          style={styles.searchInput}
          returnKeyType="search"
          accessibilityLabel="Search facilities"
          clearButtonMode="while-editing"
        />
      </View>

      {area.kind !== 'place' && places.data?.length ? (
        <View style={styles.places}>
          {places.data.slice(0, 3).map((place) => (
            <Pressable
              key={place.label}
              accessibilityRole="button"
              accessibilityLabel={`Courts near ${place.label}`}
              style={({ pressed }) => [styles.place, pressed && styles.placePressed]}
              onPress={() => {
                // Search near the place itself, not for facilities named after it.
                setArea({ kind: 'place', lat: place.lat, lng: place.lng, label: place.label });
                setText('');
                setQ('');
              }}
            >
              <Ionicons name="location-outline" size={18} color={colors.primary} />
              <Text style={[font.body, styles.flex]} numberOfLines={1}>
                Near <Text style={styles.placeName}>{place.label}</Text>
              </Text>
            </Pressable>
          ))}
        </View>
      ) : null}

      <ChipRow>
        {area.kind === 'place' ? (
          <Chip
            label={`Near ${area.label.split(',')[0]}`}
            icon="close-circle"
            selected
            onPress={() => setArea({ kind: 'anywhere' })}
          />
        ) : null}
        <Chip label="Anywhere" selected={area.kind === 'anywhere'} onPress={() => setArea({ kind: 'anywhere' })} />
        <Chip
          label={locating ? 'Finding you…' : 'Near me'}
          icon="locate-outline"
          selected={area.kind === 'near'}
          onPress={locating ? undefined : searchNearMe}
        />
        {cities.data?.map((entry) => (
          <Chip
            key={entry.city}
            label={entry.city}
            selected={area.kind === 'city' && area.city === entry.city}
            onPress={() => setArea({ kind: 'city', city: entry.city })}
          />
        ))}
      </ChipRow>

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
                        title="Book"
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
                : area.kind === 'near' || area.kind === 'place'
                  ? `Nothing within ${NEAR_ME_KM} km${area.kind === 'place' ? ` of ${area.label.split(',')[0]}` : ''} has a free court that day. Try another day, or pick a city.`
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
  places: { backgroundColor: colors.card, borderRadius: radius.md, borderWidth: 1, borderColor: colors.border, overflow: 'hidden' },
  place: { flexDirection: 'row', alignItems: 'center', gap: spacing.sm, paddingHorizontal: spacing.md, minHeight: 44 },
  placePressed: { backgroundColor: colors.border },
  placeName: { fontWeight: '600' },
  item: { paddingHorizontal: spacing.lg },
  separator: { height: spacing.md },
  more: { margin: spacing.lg },
  courts: { borderTopWidth: StyleSheet.hairlineWidth, borderTopColor: colors.border, paddingHorizontal: spacing.lg, paddingBottom: spacing.md },
  court: { flexDirection: 'row', alignItems: 'center', gap: spacing.md, paddingTop: spacing.md },
});
