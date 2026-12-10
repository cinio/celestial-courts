import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { router, Stack, useFocusEffect, useLocalSearchParams } from 'expo-router';
import { useCallback, useState } from 'react';
import { Alert, StyleSheet, Text, View } from 'react-native';

import { DateStrip } from '@/components/DateStrip';
import { StatusBadge } from '@/components/StatusBadge';
import { Button, Card, EmptyState, ErrorView, LoadingView, Notice, Screen, SectionTitle, type IconName } from '@/components/ui';
import { api, errorMessage } from '@/lib/api';
import { hasRole, useAuth } from '@/lib/auth';
import { formatDate, formatTimeRange, hoursUntil, peso, upcomingDates } from '@/lib/format';
import { useFacility, useFacilityAccess } from '@/lib/queries';
import { colors, font, radius, spacing } from '@/lib/theme';
import type { Booking } from '@/lib/types';

// Yesterday through two weeks ahead.
const DATES = upcomingDates(15, -1);

export default function FacilityDashboard() {
  const facilityId = Number(useLocalSearchParams<{ facilityId: string }>().facilityId);
  const { user } = useAuth();
  const queryClient = useQueryClient();
  const facility = useFacility(facilityId);
  const access = useFacilityAccess(facilityId, hasRole(user, 'admin'));
  const [date, setDate] = useState(DATES[1]);

  const bookings = useQuery({
    queryKey: ['facility-bookings', facilityId, date],
    queryFn: async () => (await api.get<Booking[]>(`/facilities/${facilityId}/bookings`, { date, per_page: 100 })).data,
    enabled: access.canSeeBookings,
  });

  const { refetch } = bookings;
  useFocusEffect(
    useCallback(() => {
      if (access.canSeeBookings) refetch();
    }, [access.canSeeBookings, refetch]),
  );

  const act = useMutation({
    mutationFn: async ({ booking, action }: { booking: Booking; action: 'check-in' | 'no-show' | 'cancel' }) =>
      (await api.post<Booking>(`/bookings/${booking.id}/${action}`, action === 'cancel' ? { reason: 'Cancelled by the facility' } : {})).data,
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['facility-bookings', facilityId] });
      queryClient.invalidateQueries({ queryKey: ['availability'] });
    },
    onError: (error) => Alert.alert("Couldn't update the booking", errorMessage(error)),
  });

  if (facility.isPending) return <LoadingView />;
  if (facility.isError) return <ErrorView message={errorMessage(facility.error)} onRetry={() => facility.refetch()} />;

  const canCheckIn = access.can('check-in') || access.can('manage-bookings');
  const canManageBookings = access.can('manage-bookings');

  const confirmCancel = (booking: Booking) =>
    Alert.alert('Cancel this booking?', `${booking.customer?.name ?? 'The customer'} gets a full refund.`, [
      { text: 'Keep it', style: 'cancel' },
      { text: 'Cancel booking', style: 'destructive', onPress: () => act.mutate({ booking, action: 'cancel' }) },
    ]);

  const links: { title: string; icon: IconName; href: string; show: boolean }[] = [
    { title: 'New booking', icon: 'add-circle-outline', href: `/manage/${facilityId}/new-booking`, show: canManageBookings },
    { title: 'Courts & prices', icon: 'grid-outline', href: `/manage/${facilityId}/courts`, show: true },
    { title: 'Opening hours', icon: 'time-outline', href: `/manage/${facilityId}/hours`, show: access.can('manage-schedules') },
    { title: 'Photos', icon: 'images-outline', href: `/manage/${facilityId}/photos`, show: access.isOwner },
    { title: 'Facility details', icon: 'create-outline', href: `/manage/${facilityId}/edit`, show: access.isOwner },
  ];

  return (
    <>
      <Stack.Screen options={{ title: facility.data.name }} />
      <Screen refreshing={bookings.isRefetching} onRefresh={() => (access.canSeeBookings ? bookings.refetch() : facility.refetch())}>
        {!facility.data.is_active ? <Notice tone="warning" message="This facility is hidden from customers. Turn it on in Facility details." /> : null}

        <View style={styles.links}>
          {links
            .filter((link) => link.show)
            .map((link) => (
              <Button
                key={link.href}
                title={link.title}
                icon={link.icon}
                variant="secondary"
                compact
                style={styles.link}
                onPress={() => router.push(link.href as never)}
              />
            ))}
        </View>

        <SectionTitle>Bookings</SectionTitle>
        {!access.canSeeBookings ? (
          <Notice tone="info" message="Your staff role here doesn't include bookings." />
        ) : (
          <>
            <DateStrip dates={DATES} selected={date} onSelect={setDate} />
            <Text style={font.small}>{formatDate(date)}</Text>
            {bookings.isPending ? (
              <LoadingView />
            ) : bookings.isError ? (
              <ErrorView message={errorMessage(bookings.error)} onRetry={() => bookings.refetch()} />
            ) : bookings.data.length === 0 ? (
              <EmptyState icon="calendar-clear-outline" title="No bookings this day" />
            ) : (
              bookings.data.map((booking) => {
                const started = hoursUntil(booking.start_at) <= 0;
                const busy = act.isPending && act.variables?.booking.id === booking.id;

                return (
                  <Card key={booking.id} style={booking.status === 'checked_in' && styles.checkedIn}>
                    <View style={styles.rowBetween}>
                      <Text style={font.heading}>{formatTimeRange(booking.start_at, booking.end_at)}</Text>
                      <Text style={font.body}>{peso(booking.total_amount)}</Text>
                    </View>
                    <Text style={font.body}>
                      {booking.court?.name} · {booking.customer?.name ?? 'Guest'}
                      {booking.customer?.phone ? <Text style={font.small}> · {booking.customer.phone}</Text> : null}
                    </Text>
                    {booking.notes ? <Text style={font.small}>“{booking.notes}”</Text> : null}
                    <View style={styles.rowBetween}>
                      <StatusBadge status={booking.status} />
                      <Text style={font.small}>{booking.booking_number}</Text>
                    </View>
                    {booking.status === 'confirmed' && (canCheckIn || canManageBookings) ? (
                      <View style={styles.actions}>
                        {canCheckIn ? (
                          <Button
                            title="Check in"
                            icon="checkmark-circle-outline"
                            compact
                            loading={busy && act.variables?.action === 'check-in'}
                            disabled={busy}
                            onPress={() => act.mutate({ booking, action: 'check-in' })}
                          />
                        ) : null}
                        {canCheckIn && started ? (
                          <Button
                            title="No-show"
                            variant="secondary"
                            compact
                            loading={busy && act.variables?.action === 'no-show'}
                            disabled={busy}
                            onPress={() => act.mutate({ booking, action: 'no-show' })}
                          />
                        ) : null}
                        {canManageBookings ? <Button title="Cancel" variant="ghost" compact disabled={busy} onPress={() => confirmCancel(booking)} /> : null}
                      </View>
                    ) : null}
                    {booking.status === 'pending' && canManageBookings ? (
                      <View style={styles.actions}>
                        <Button title="Release hold" variant="ghost" compact disabled={busy} onPress={() => confirmCancel(booking)} />
                      </View>
                    ) : null}
                  </Card>
                );
              })
            )}
          </>
        )}
      </Screen>
    </>
  );
}

const styles = StyleSheet.create({
  links: { flexDirection: 'row', flexWrap: 'wrap', gap: spacing.sm },
  link: { flexGrow: 1 },
  rowBetween: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  actions: { flexDirection: 'row', gap: spacing.sm, marginTop: spacing.xs },
  checkedIn: { borderColor: colors.success, borderWidth: 1, borderRadius: radius.lg },
});
