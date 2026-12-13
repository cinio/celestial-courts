import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { router, Stack, useFocusEffect } from 'expo-router';
import { useCallback, useState } from 'react';
import { StyleSheet, Text, View } from 'react-native';

import { Alert } from '@/lib/alert';
import { DateStrip } from '@/components/DateStrip';
import { StatusBadge } from '@/components/StatusBadge';
import { Button, Card, EmptyState, ErrorView, LoadingView, Notice, Screen, SectionTitle, type IconName } from '@/components/ui';
import { api, errorMessage } from '@/lib/api';
import { hasRole, useAuth } from '@/lib/auth';
import { formatDate, formatTimeRange, hoursUntil, peso, upcomingDates } from '@/lib/format';
import { methodName } from '@/lib/payments';
import { useFacility, useFacilityAccess } from '@/lib/queries';
import { colors, font, radius, spacing } from '@/lib/theme';
import type { Booking, FacilityBlock } from '@/lib/types';

// Yesterday through two weeks ahead.
const DATES = upcomingDates(15, -1);

/**
 * A facility's day: bookings, blocks and the links to manage it. Shown at
 * /manage/[facilityId], and as the Manage tab itself for staff who work at
 * only one facility.
 */
export function FacilityDashboard({ facilityId }: { facilityId: number }) {
  const { user } = useAuth();
  const queryClient = useQueryClient();
  const facility = useFacility(facilityId);
  const access = useFacilityAccess(facilityId, hasRole(user, 'admin'));
  const [date, setDate] = useState(DATES[1]);
  const [choosingScope, setChoosingScope] = useState<number | null>(null);

  const bookings = useQuery({
    queryKey: ['facility-bookings', facilityId, date],
    queryFn: async () => (await api.get<Booking[]>(`/facilities/${facilityId}/bookings`, { date, per_page: 100 })).data,
    enabled: access.canSeeBookings,
  });

  const canManageSchedules = access.can('manage-schedules');

  const blocks = useQuery({
    queryKey: ['facility-blocks', facilityId, date],
    queryFn: async () => (await api.get<FacilityBlock[]>(`/facilities/${facilityId}/blocks`, { date })).data,
    enabled: access.canSeeBookings || canManageSchedules,
  });

  const { refetch } = bookings;
  const { refetch: refetchBlocks } = blocks;
  useFocusEffect(
    useCallback(() => {
      if (access.canSeeBookings) refetch();
      if (access.canSeeBookings || canManageSchedules) refetchBlocks();
    }, [access.canSeeBookings, canManageSchedules, refetch, refetchBlocks]),
  );

  const removeBlock = useMutation({
    mutationFn: async ({ block, scope }: { block: FacilityBlock; scope: 'one' | 'following' | 'series' }) =>
      (await api.delete<{ removed: number }>(`/facilities/${facilityId}/blocks/${block.id}?scope=${scope}`)).data,
    onSuccess: () => {
      setChoosingScope(null);
      queryClient.invalidateQueries({ queryKey: ['facility-blocks', facilityId] });
      queryClient.invalidateQueries({ queryKey: ['availability'] });
    },
    onError: (error) => Alert.alert("Couldn't remove the block", errorMessage(error)),
  });

  const act = useMutation({
    mutationFn: async ({ booking, action }: { booking: Booking; action: 'check-in' | 'no-show' | 'cancel' | 'confirm' }) =>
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

  // The customer hasn't paid online yet and pays here instead.
  const confirmPaidAtDesk = (booking: Booking) =>
    Alert.alert(
      `Took ${peso(booking.total_amount)} at the desk?`,
      `Confirms ${booking.customer?.name ?? 'the guest'}’s booking as paid in cash. Their online payment page is closed.`,
      [
        { text: 'Not yet', style: 'cancel' },
        { text: 'Paid, confirm', onPress: () => act.mutate({ booking, action: 'confirm' }) },
      ],
    );

  const confirmRemoveBlock = (block: FacilityBlock) => {
    const what = `${block.court?.name ?? 'Court'}, ${formatTimeRange(block.start_at, block.end_at)}`;
    const remove = (scope: 'one' | 'following' | 'series') => () => removeBlock.mutate({ block, scope });

    if (block.series_size <= 1) {
      Alert.alert('Remove this block?', `${what} opens for booking again.`, [
        { text: 'Keep it', style: 'cancel' },
        { text: 'Remove', style: 'destructive', onPress: remove('one') },
      ]);
      return;
    }

    // Several choices: shown on the card (Android alerts take three buttons at most).
    setChoosingScope(block.id);
  };

  const links: { title: string; icon: IconName; href: string; show: boolean }[] = [
    { title: 'New booking', icon: 'add-circle-outline', href: `/manage/${facilityId}/new-booking`, show: canCheckIn },
    { title: 'Block courts', icon: 'ban-outline', href: `/manage/${facilityId}/block`, show: canManageSchedules },
    { title: 'Customers', icon: 'person-circle-outline', href: `/manage/${facilityId}/customers`, show: access.canSeeBookings },
    { title: 'Reports', icon: 'bar-chart-outline', href: `/manage/${facilityId}/reports`, show: access.isOwner },
    { title: 'Activity', icon: 'list-outline', href: `/manage/${facilityId}/activity`, show: access.isOwner },
    { title: 'Courts & prices', icon: 'grid-outline', href: `/manage/${facilityId}/courts`, show: true },
    // Opening hours are the owner's only.
    { title: 'Opening hours', icon: 'time-outline', href: `/manage/${facilityId}/hours`, show: access.isOwner },
    { title: 'Photos', icon: 'images-outline', href: `/manage/${facilityId}/photos`, show: access.isOwner },
    { title: 'Staff', icon: 'people-outline', href: `/manage/${facilityId}/staff`, show: access.isOwner },
    { title: 'Facility details', icon: 'create-outline', href: `/manage/${facilityId}/edit`, show: access.isOwner },
  ];

  return (
    <>
      <Stack.Screen options={{ title: facility.data.name }} />
      <Screen refreshing={bookings.isRefetching} onRefresh={() => {
          if (access.canSeeBookings) bookings.refetch();
          else facility.refetch();
          if (access.canSeeBookings || canManageSchedules) blocks.refetch();
        }}>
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
            {blocks.data?.length ? (
              blocks.data.map((block) => (
                <Card key={block.id} style={styles.block}>
                  <View style={styles.rowBetween}>
                    <Text style={font.heading}>{formatTimeRange(block.start_at, block.end_at)}</Text>
                    <Text style={styles.blockedLabel}>Blocked</Text>
                  </View>
                  <Text style={font.body}>
                    {block.court?.name}
                    {block.reason ? ` · ${block.reason}` : ''}
                  </Text>
                  {block.series_size > 1 ? <Text style={font.small}>One of {block.series_size} blocks made together</Text> : null}
                  {block.notes ? <Text style={font.small}>“{block.notes}”</Text> : null}
                  {canManageSchedules && choosingScope === block.id ? (
                    <View style={styles.scopes}>
                      <Text style={font.small}>Remove which blocks?</Text>
                      <Button title="Only this one" variant="secondary" compact disabled={removeBlock.isPending} onPress={() => removeBlock.mutate({ block, scope: 'one' })} />
                      <Button title="This and later ones" variant="secondary" compact disabled={removeBlock.isPending} onPress={() => removeBlock.mutate({ block, scope: 'following' })} />
                      <Button
                        title={`All ${block.series_size}`}
                        variant="danger"
                        compact
                        loading={removeBlock.isPending && removeBlock.variables?.scope === 'series'}
                        disabled={removeBlock.isPending}
                        onPress={() => removeBlock.mutate({ block, scope: 'series' })}
                      />
                      <Button title="Keep them" variant="ghost" compact onPress={() => setChoosingScope(null)} />
                    </View>
                  ) : canManageSchedules ? (
                    <View style={styles.actions}>
                      <Button
                        title="Remove"
                        variant="ghost"
                        compact
                        loading={removeBlock.isPending && removeBlock.variables?.block.id === block.id}
                        onPress={() => confirmRemoveBlock(block)}
                      />
                    </View>
                  ) : null}
                </Card>
              ))
            ) : null}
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
                    {booking.series_id ? <Text style={font.small}>Weekly booking</Text> : null}
                    <View style={styles.rowBetween}>
                      <StatusBadge status={booking.status} />
                      <Text style={font.small}>{booking.booking_number}</Text>
                    </View>
                    <Text style={font.small}>{paymentLine(booking)}</Text>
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
                        <Button
                          title="Paid at the desk"
                          icon="cash-outline"
                          compact
                          loading={busy && act.variables?.action === 'confirm'}
                          disabled={busy}
                          onPress={() => confirmPaidAtDesk(booking)}
                        />
                        <Button title="Release" variant="ghost" compact disabled={busy} onPress={() => confirmCancel(booking)} />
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
  block: { backgroundColor: colors.background, borderStyle: 'dashed', borderWidth: 1, borderColor: colors.border },
  scopes: { gap: spacing.sm, marginTop: spacing.xs },
  blockedLabel: { ...font.small, fontWeight: '700' },
  checkedIn: { borderColor: colors.success, borderWidth: 1, borderRadius: radius.lg },
});

/** How a booking is paid, for the front desk. */
function paymentLine(booking: Booking): string {
  const payment = booking.payment;

  if (booking.status === 'pending') return 'Waiting for online payment';
  if (!payment || payment.status === 'expired' || payment.status === 'pending') return booking.booked_by_staff ? 'Pay at the desk' : '';
  if (payment.at_the_desk) return 'Paid at the desk';

  return `${payment.status_label} online · ${methodName(payment.method)}${payment.for_weekly_booking ? ' (weekly booking)' : ''}`;
}
