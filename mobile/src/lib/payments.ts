import { useMutation, useQueryClient } from '@tanstack/react-query';
import * as Linking from 'expo-linking';
import * as WebBrowser from 'expo-web-browser';
import { Platform } from 'react-native';

import { Alert } from '@/lib/alert';
import { api, errorMessage } from '@/lib/api';
import type { Payment } from '@/lib/types';

/** What to pay for: one booking, or every week of a weekly booking. */
export type PayFor = { booking: number } | { series: number };

/** Names of the payment methods, as the API reports them. */
export const PAYMENT_METHODS: Record<string, string> = {
  gcash: 'GCash',
  paymaya: 'Maya',
  qrph: 'QR Ph',
  card: 'Card',
  cash: 'Cash at the desk',
};

export function methodName(method: string | null | undefined): string {
  return method ? (PAYMENT_METHODS[method] ?? method) : 'Online';
}

/** Where the checkout sends the customer back to: this app's payment-return screen. */
function returnUrl(): string {
  return Platform.OS === 'web' ? `${globalThis.location.origin}/payment-return` : Linking.createURL('payment-return');
}

/**
 * Open the checkout for `target`. On a phone it opens in an in-app browser
 * and, when that closes, asks the API whether it was paid. On the web the
 * page itself goes to the checkout and comes back to /payment-return, so
 * this resolves with null.
 */
export async function payOnline(target: PayFor): Promise<Payment | null> {
  const path = 'booking' in target ? `/bookings/${target.booking}/pay` : `/booking-series/${target.series}/pay`;
  const { data: payment } = await api.post<Payment>(path, { return_url: returnUrl() });

  if (!payment.checkout_url) {
    throw new Error('The payment page is not available. Please try again.');
  }

  if (Platform.OS === 'web') {
    globalThis.location.assign(payment.checkout_url);
    return null;
  }

  await WebBrowser.openAuthSessionAsync(payment.checkout_url, returnUrl());

  return checkPayment(payment.id);
}

/** Ask the API (and through it, the gateway) whether a payment went through. */
export async function checkPayment(paymentId: number): Promise<Payment> {
  return (await api.post<Payment>(`/payments/${paymentId}/refresh`)).data;
}

/** Refresh everything a payment can change. */
export function useRefreshAfterPayment() {
  const queryClient = useQueryClient();

  return () => {
    queryClient.invalidateQueries({ queryKey: ['booking'] });
    queryClient.invalidateQueries({ queryKey: ['bookings'] });
    queryClient.invalidateQueries({ queryKey: ['booking-series'] });
    queryClient.invalidateQueries({ queryKey: ['availability'] });
    queryClient.invalidateQueries({ queryKey: ['facilities', 'search'] });
  };
}

/**
 * Pay online, then say how it went. `onPaid` runs once the payment is
 * confirmed (on a phone; on the web the payment-return screen takes over).
 */
export function usePayOnline(onPaid?: (payment: Payment) => void) {
  const refresh = useRefreshAfterPayment();

  return useMutation({
    mutationFn: payOnline,
    onSuccess: (payment) => {
      refresh();
      if (!payment) return;

      if (payment.status === 'paid') {
        onPaid?.(payment);
      } else {
        Alert.alert('Not paid yet', 'The payment wasn’t finished. You can try again before your booking’s time to pay runs out.');
      }
    },
    onError: (error) => Alert.alert('Couldn’t open the payment page', errorMessage(error)),
  });
}
