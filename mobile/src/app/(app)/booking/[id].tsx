import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { router, useLocalSearchParams } from 'expo-router';
import { useEffect, useState } from 'react';
import { StyleSheet, Text, View } from 'react-native';

import { Alert } from '@/lib/alert';
import { StatusBadge } from '@/components/StatusBadge';
import { Button, Card, ErrorView, InfoRow, LoadingView, Notice, Screen, SectionTitle } from '@/components/ui';
import { api, errorMessage } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { customerCanCancel, describeRefundRules, refundIfCancelledNow } from '@/lib/booking';
import { countdown, formatDate, formatTimeRange, peso } from '@/lib/format';
import { methodName, usePayOnline } from '@/lib/payments';
import { useTicker } from '@/lib/useTicker';
import { colors, font, spacing } from '@/lib/theme';
import type { Booking } from '@/lib/types';

export default function BookingScreen() {
  const params = useLocalSearchParams<{ id: string; pay?: string }>();
  const id = Number(params.id);
  const { user } = useAuth();
  const queryClient = useQueryClient();

  const booking = useQuery({
    queryKey: ['booking', id],
    queryFn: async () => (await api.get<Booking>(`/bookings/${id}`)).data,
  });

  const isPending = booking.data?.status === 'pending';
  const now = useTicker(isPending);
  const timeLeft = isPending && booking.data?.hold_expires_at ? countdown(booking.data.hold_expires_at, now) : null;

  const onChanged = (updated: Booking) => {
    queryClient.setQueryData(['booking', id], updated);
    queryClient.invalidateQueries({ queryKey: ['bookings'] });
    queryClient.invalidateQueries({ queryKey: ['availability'] });
  };

  // Paying confirms the booking.
  const [justPaid, setJustPaid] = useState(false);
  const pay = usePayOnline(() => setJustPaid(true));

  // Opened right after booking (?pay=1): go straight to the payment page, once.
  const startPaying = params.pay === '1' && booking.data?.status === 'pending' && !booking.data.series_id;
  useEffect(() => {
    if (!startPaying) return;
    router.setParams({ pay: undefined });
    pay.mutate({ booking: id });
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [startPaying]);

  const cancel = useMutation({
    mutationFn: async () => (await api.post<Booking>(`/bookings/${id}/cancel`)).data,
    onSuccess: onChanged,
  });

  if (booking.isPending) return <LoadingView />;
  if (booking.isError) return <ErrorView message={errorMessage(booking.error)} onRetry={() => booking.refetch()} />;

  const b = booking.data;
  const isMine = b.customer?.id === user?.id;
  const holdLapsed = isPending && !timeLeft;

  const askCancel = () => {
    const refund = refundIfCancelledNow(b);
    const paidOnline = b.payment && !b.payment.at_the_desk && b.payment.status !== 'pending' && b.payment.status !== 'expired';

    Alert.alert(
      'Cancel this booking?',
      b.status === 'pending'
        ? 'The time will be released. Nothing has been charged.'
        : paidOnline
          ? `You'll get ${peso((Number(b.total_amount) * refund) / 100)} back (${refund}%) to your ${methodName(b.payment?.method)}.`
          : `You'll get a ${refund}% refund of anything you've paid.`,
      [
        { text: 'Keep it', style: 'cancel' },
        { text: 'Cancel booking', style: 'destructive', onPress: () => cancel.mutate() },
      ],
    );
  };

  const actionError = cancel.error;
  const weekOfSeries = !!b.series_id;

  return (
    <Screen
      refreshing={booking.isRefetching}
      onRefresh={() => booking.refetch()}
      footer={
        isMine && (isPending || customerCanCancel(b)) ? (
          <>
            {isPending && !holdLapsed && !weekOfSeries ? (
              <Button
                title={`Pay ${peso(b.total_amount)}`}
                icon="card-outline"
                onPress={() => pay.mutate({ booking: b.id })}
                loading={pay.isPending}
                disabled={cancel.isPending}
              />
            ) : null}
            {isPending && !holdLapsed && weekOfSeries ? (
              <Button title="Pay for all the weeks" icon="card-outline" onPress={() => router.push(`/weekly/${b.series_id}`)} />
            ) : null}
            {isPending && holdLapsed ? (
              <Button title="Pick another time" onPress={() => router.replace(`/facility/${b.facility?.id}/book`)} />
            ) : null}
            {customerCanCancel(b) && !holdLapsed ? (
              <Button title={isPending ? 'Don’t book' : 'Cancel booking'} variant="ghost" onPress={askCancel} loading={cancel.isPending} />
            ) : null}
          </>
        ) : null
      }
    >
      {isPending ? (
        <Notice
          tone={holdLapsed ? 'danger' : 'warning'}
          message={
            holdLapsed
              ? 'The time to pay ran out and the time was released. Nothing was charged.'
              : `We're holding this time for ${timeLeft}. Pay to book it: GCash, Maya, QR Ph or card.`
          }
        />
      ) : null}
      {b.status === 'confirmed' && justPaid ? <Notice tone="success" message={`You're booked! Paid with ${methodName(b.payment?.method)}.`} /> : null}
      <Notice message={actionError ? errorMessage(actionError) : null} />

      <Card>
        <StatusBadge status={b.status} />
        <Text style={font.title}>{b.facility?.name}</Text>
        <InfoRow icon="calendar-outline">
          {formatDate(b.start_at.slice(0, 10), false)} · {formatTimeRange(b.start_at, b.end_at)}
        </InfoRow>
        <InfoRow icon="tennisball-outline">
          {b.court?.name}
          {b.court?.sport ? ` · ${b.court.sport}` : ''}
        </InfoRow>
        <InfoRow icon="receipt-outline">{b.booking_number}</InfoRow>
        {!isMine && b.customer ? (
          <InfoRow icon="person-outline">{[b.customer.name, b.customer.phone].filter(Boolean).join(' · ')}</InfoRow>
        ) : null}
        {b.notes ? <InfoRow icon="chatbox-outline">{b.notes}</InfoRow> : null}
        {b.series_id ? (
          <Button title="Part of a weekly booking" icon="repeat-outline" variant="ghost" compact onPress={() => router.push(`/weekly/${b.series_id}`)} />
        ) : null}
      </Card>

      <SectionTitle>Price</SectionTitle>
      <Card>
        {b.price_breakdown.map((slot) => (
          <View key={slot.start_at} style={styles.line}>
            <Text style={font.body}>{formatTimeRange(slot.start_at, slot.end_at)}</Text>
            <Text style={font.body}>{peso(slot.price)}</Text>
          </View>
        ))}
        <View style={[styles.line, styles.totalLine]}>
          <Text style={font.heading}>Total</Text>
          <Text style={font.heading}>{peso(b.total_amount)}</Text>
        </View>
        <Text style={font.small}>
          {b.payment && b.payment.status !== 'pending' && b.payment.status !== 'expired'
            ? `${b.payment.status_label} · ${methodName(b.payment.method)}${b.payment.for_weekly_booking ? ', with the other weeks' : ''}`
            : b.status === 'pending'
              ? 'Pay online to book: GCash, Maya, QR Ph or card.'
              : b.booked_by_staff
                ? 'Paid at the desk.'
                : ''}
        </Text>
      </Card>

      {b.status === 'cancelled' ? (
        <>
          <SectionTitle>Cancellation</SectionTitle>
          <Card>
            <Text style={font.body}>Refund: {b.refund_percentage ?? 0}%</Text>
            {b.payment && Number(b.payment.refunded_amount) > 0 && !b.payment.at_the_desk ? (
              <Text style={font.small}>
                {peso(b.payment.refunded_amount)} refunded to your {methodName(b.payment.method)}
                {b.payment.for_weekly_booking ? ' (all refunded weeks)' : ''}
              </Text>
            ) : null}
            {b.cancellation_reason ? <Text style={font.small}>Reason: {b.cancellation_reason}</Text> : null}
          </Card>
        </>
      ) : (
        <>
          <SectionTitle>Cancellation policy</SectionTitle>
          <Card>
            {describeRefundRules(b.cancellation_rules).map((line) => (
              <Text key={line} style={font.body}>
                • {line}
              </Text>
            ))}
            <Text style={font.small}>These are the terms from when you booked.</Text>
          </Card>
        </>
      )}
    </Screen>
  );
}

const styles = StyleSheet.create({
  line: { flexDirection: 'row', justifyContent: 'space-between' },
  totalLine: { borderTopWidth: StyleSheet.hairlineWidth, borderTopColor: colors.border, paddingTop: spacing.sm, marginTop: spacing.xs },
});
