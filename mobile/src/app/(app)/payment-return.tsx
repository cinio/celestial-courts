import { useQuery } from '@tanstack/react-query';
import { router, useLocalSearchParams } from 'expo-router';
import { useEffect } from 'react';
import { Text } from 'react-native';

import { Button, Card, ErrorView, LoadingView, Notice, Screen } from '@/components/ui';
import { errorMessage } from '@/lib/api';
import { formatDate } from '@/lib/format';
import { checkPayment, methodName, useRefreshAfterPayment } from '@/lib/payments';
import { font } from '@/lib/theme';

/**
 * Where the checkout sends the customer back to (the web app, or a deep link
 * the in-app browser didn't catch): check the payment, then show the booking.
 */
export default function PaymentReturnScreen() {
  const params = useLocalSearchParams<{ payment?: string; result?: string }>();
  const paymentId = Number(params.payment);
  const refreshAll = useRefreshAfterPayment();

  const payment = useQuery({
    queryKey: ['payment', paymentId],
    queryFn: () => checkPayment(paymentId),
    enabled: paymentId > 0,
  });

  useEffect(() => {
    if (payment.data) refreshAll();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [payment.data?.status]);

  if (!paymentId) return <ErrorView message="This payment link is incomplete." onRetry={() => router.replace('/bookings')} />;
  if (payment.isPending) return <LoadingView />;
  if (payment.isError) return <ErrorView message={errorMessage(payment.error)} onRetry={() => payment.refetch()} />;

  const p = payment.data;
  const paid = p.status === 'paid';
  const open = () =>
    p.series_id ? router.replace(`/weekly/${p.series_id}`) : p.booking_id ? router.replace(`/booking/${p.booking_id}`) : router.replace('/bookings');

  return (
    <Screen footer={<Button title={p.series_id ? 'See my weekly booking' : 'See my booking'} onPress={open} />}>
      <Notice
        tone={paid ? 'success' : 'warning'}
        message={paid ? 'Payment received. You’re booked!' : 'The payment wasn’t finished, so nothing was charged. You can pay from your booking before its time runs out.'}
      />
      <Card>
        <Text style={font.title}>₱{Number(p.amount).toLocaleString('en-PH', { minimumFractionDigits: 2 })}</Text>
        <Text style={font.body}>{p.status_label}</Text>
        {paid ? (
          <Text style={font.small}>
            {methodName(p.method)}
            {p.paid_at ? ` · ${formatDate(p.paid_at.slice(0, 10), false)}` : ''}
          </Text>
        ) : null}
      </Card>
    </Screen>
  );
}
