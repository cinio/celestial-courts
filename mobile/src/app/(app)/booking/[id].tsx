import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { router, useLocalSearchParams } from 'expo-router';
import { useEffect, useState } from 'react';
import { Alert, StyleSheet, Text, View } from 'react-native';

import { StatusBadge } from '@/components/StatusBadge';
import { Button, Card, ErrorView, InfoRow, LoadingView, Notice, Screen, SectionTitle } from '@/components/ui';
import { api, errorMessage } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { customerCanCancel, describeRefundRules, refundIfCancelledNow } from '@/lib/booking';
import { countdown, formatDate, formatTimeRange, peso } from '@/lib/format';
import { colors, font, spacing } from '@/lib/theme';
import type { Booking } from '@/lib/types';

/** Re-renders every second while `active`, for the hold countdown. */
function useTicker(active: boolean) {
  const [now, setNow] = useState(() => Date.now());

  useEffect(() => {
    if (!active) return;
    const timer = setInterval(() => setNow(Date.now()), 1000);
    return () => clearInterval(timer);
  }, [active]);

  return now;
}

export default function BookingScreen() {
  const id = Number(useLocalSearchParams<{ id: string }>().id);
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

  const confirm = useMutation({
    mutationFn: async () => (await api.post<Booking>(`/bookings/${id}/confirm`)).data,
    onSuccess: onChanged,
  });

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

    Alert.alert(
      'Cancel this booking?',
      b.status === 'pending' ? 'Your hold will be released.' : `You'll get a ${refund}% refund of anything you've paid.`,
      [
        { text: 'Keep it', style: 'cancel' },
        { text: 'Cancel booking', style: 'destructive', onPress: () => cancel.mutate() },
      ],
    );
  };

  const actionError = confirm.error ?? cancel.error;

  return (
    <Screen
      refreshing={booking.isRefetching}
      onRefresh={() => booking.refetch()}
      footer={
        isMine && (isPending || customerCanCancel(b)) ? (
          <>
            {isPending && !holdLapsed ? (
              <Button title="Confirm booking" onPress={() => confirm.mutate()} loading={confirm.isPending} disabled={cancel.isPending} />
            ) : null}
            {isPending && holdLapsed ? (
              <Button title="Pick another time" onPress={() => router.replace(`/facility/${b.facility?.id}/book`)} />
            ) : null}
            {customerCanCancel(b) && !holdLapsed ? (
              <Button title={isPending ? 'Release hold' : 'Cancel booking'} variant="ghost" onPress={askCancel} loading={cancel.isPending} />
            ) : null}
          </>
        ) : null
      }
    >
      {isPending ? (
        <Notice
          tone={holdLapsed ? 'danger' : 'warning'}
          message={holdLapsed ? 'This hold has expired and the time was released.' : `We're holding this time for ${timeLeft}. Confirm to keep it.`}
        />
      ) : null}
      {b.status === 'confirmed' && confirm.isSuccess ? <Notice tone="success" message="You're booked! Pay at the venue when you arrive." /> : null}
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
        <Text style={font.small}>Pay at the venue.</Text>
      </Card>

      {b.status === 'cancelled' ? (
        <>
          <SectionTitle>Cancellation</SectionTitle>
          <Card>
            <Text style={font.body}>Refund: {b.refund_percentage ?? 0}%</Text>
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
