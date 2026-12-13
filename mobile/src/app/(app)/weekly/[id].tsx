import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { router, useFocusEffect, useLocalSearchParams } from 'expo-router';
import { useCallback, useEffect, useState } from 'react';
import { StyleSheet, Text, View } from 'react-native';

import { StatusBadge } from '@/components/StatusBadge';
import { Button, Card, ErrorView, InfoRow, LoadingView, Notice, Screen, SectionTitle } from '@/components/ui';
import { Alert } from '@/lib/alert';
import { api, errorMessage } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { countdown, formatDate, formatTimeRange, hoursUntil, peso, WEEKDAYS } from '@/lib/format';
import { methodName, usePayOnline } from '@/lib/payments';
import { useTicker } from '@/lib/useTicker';
import { font, spacing } from '@/lib/theme';
import type { BookingSeries } from '@/lib/types';

/** A weekly booking: its weeks, and cancelling the ones left. */
export default function WeeklyBookingScreen() {
  const params = useLocalSearchParams<{ id: string; pay?: string }>();
  const id = Number(params.id);
  const { user } = useAuth();
  const queryClient = useQueryClient();

  const series = useQuery({
    queryKey: ['booking-series', id],
    queryFn: async () => (await api.get<BookingSeries>(`/booking-series/${id}`)).data,
  });

  const { refetch } = series;
  useFocusEffect(
    useCallback(() => {
      refetch();
    }, [refetch]),
  );

  // All the weeks are paid at once; paying confirms them.
  const [justPaid, setJustPaid] = useState(false);
  const pay = usePayOnline(() => setJustPaid(true));

  // Opened right after booking (?pay=1): go straight to the payment page, once.
  const now = useTicker(series.data?.status === 'active' && !!series.data.awaiting_payment);
  const startPaying = params.pay === '1' && !!series.data?.awaiting_payment;
  useEffect(() => {
    if (!startPaying) return;
    router.setParams({ pay: undefined });
    pay.mutate({ series: id });
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [startPaying]);

  const cancel = useMutation({
    mutationFn: async () => (await api.post<BookingSeries>(`/booking-series/${id}/cancel`, {})).data,
    onSuccess: (data) => {
      queryClient.setQueryData(['booking-series', id], data);
      queryClient.invalidateQueries({ queryKey: ['bookings'] });
      queryClient.invalidateQueries({ queryKey: ['booking-series'] });
      queryClient.invalidateQueries({ queryKey: ['availability'] });
    },
    onError: (error) => Alert.alert("Couldn't cancel", errorMessage(error)),
  });

  if (series.isPending) return <LoadingView />;
  if (series.isError) return <ErrorView message={errorMessage(series.error)} onRetry={() => series.refetch()} />;

  const s = series.data;
  const bookings = s.bookings ?? [];
  const isMine = bookings[0]?.customer?.id === user?.id;
  const upcoming = bookings.filter((b) => ['confirmed', 'pending'].includes(b.status) && hoursUntil(b.start_at) > 0);

  const waiting = s.status === 'active' && s.awaiting_payment;
  const timeLeft = waiting && s.pay_by ? countdown(s.pay_by, now) : null;

  const confirmCancel = () =>
    Alert.alert(
      `Cancel the ${upcoming.length} weeks left?`,
      isMine ? 'Each week is refunded under the venue’s cancellation rules. Weeks already played stay as they are.' : 'The customer is told their weeks are cancelled.',
      [
        { text: 'Keep them', style: 'cancel' },
        { text: 'Cancel weeks', style: 'destructive', onPress: () => cancel.mutate() },
      ],
    );

  return (
    <Screen
      refreshing={series.isRefetching}
      onRefresh={() => series.refetch()}
      footer={
        s.status === 'active' && upcoming.length ? (
          <>
            {waiting && isMine && timeLeft ? (
              <Button
                title={`Pay ${peso(s.total_amount)} for ${s.booked_weeks} weeks`}
                icon="card-outline"
                onPress={() => pay.mutate({ series: id })}
                loading={pay.isPending}
              />
            ) : null}
            <Button
              title={waiting ? 'Don’t book these weeks' : `Cancel the ${upcoming.length} weeks left`}
              variant={waiting ? 'ghost' : 'danger'}
              onPress={confirmCancel}
              loading={cancel.isPending}
            />
          </>
        ) : undefined
      }
    >
      {s.status === 'cancelled' ? <Notice tone="info" message="This weekly booking was cancelled." /> : null}
      {s.status === 'expired' ? <Notice tone="info" message="These weeks weren’t paid for in time, so they were released. Nothing was charged." /> : null}
      {waiting && timeLeft ? (
        <Notice tone="warning" message={`We're holding these weeks for ${timeLeft}. Pay for all of them to book them.`} />
      ) : null}
      {justPaid ? <Notice tone="success" message={`You're booked for every week! Paid with ${methodName(s.payment?.method)}.`} /> : null}

      <Card>
        <Text style={font.title}>
          Every {WEEKDAYS[s.day_of_week]}, {formatTimeRange(s.start_time, s.end_time)}
        </Text>
        <InfoRow icon="business-outline">{s.facility?.name}</InfoRow>
        <InfoRow icon="tennisball-outline">{s.court?.name}</InfoRow>
        <InfoRow icon="repeat-outline">
          {s.booked_weeks} of {s.weeks} weeks booked · {s.upcoming_weeks} to go
        </InfoRow>
        <InfoRow icon="cash-outline">
          {peso(s.per_week_total)} a week ·{' '}
          {s.payment && s.payment.status !== 'pending' && s.payment.status !== 'expired'
            ? `${peso(s.payment.amount)} ${s.payment.status_label.toLowerCase()} with ${methodName(s.payment.method)}${Number(s.payment.refunded_amount) > 0 ? `, ${peso(s.payment.refunded_amount)} refunded` : ''}`
            : 'all weeks paid upfront, online'}
        </InfoRow>
        {s.notes ? <InfoRow icon="chatbox-outline">{s.notes}</InfoRow> : null}
      </Card>

      <SectionTitle>Weeks</SectionTitle>
      {bookings.map((booking) => (
        <Card key={booking.id} onPress={() => router.push(`/booking/${booking.id}`)}>
          <View style={styles.rowBetween}>
            <Text style={font.heading}>{formatDate(booking.start_at.slice(0, 10), false)}</Text>
            <StatusBadge status={booking.status} />
          </View>
          <Text style={font.small}>
            {formatTimeRange(booking.start_at, booking.end_at)} · {peso(booking.total_amount)} · {booking.booking_number}
          </Text>
        </Card>
      ))}
    </Screen>
  );
}

const styles = StyleSheet.create({
  rowBetween: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', gap: spacing.sm },
});
