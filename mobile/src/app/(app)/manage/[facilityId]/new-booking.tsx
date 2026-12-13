import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { StyleSheet, Text, View } from 'react-native';

import { Alert } from '@/lib/alert';
import { DateStrip } from '@/components/DateStrip';
import { selectedSlots, SlotPicker, slotsTotal, type SlotSelection } from '@/components/SlotPicker';
import { Button, Chip, ChipRow, EmptyState, ErrorView, LoadingView, Notice, Screen, SectionTitle, TextField } from '@/components/ui';
import { api, ApiError, errorMessage, fieldErrors } from '@/lib/api';
import { formatDate, formatTimeRange, peso, upcomingDates } from '@/lib/format';
import { hasRole, useAuth } from '@/lib/auth';
import { useFacilityAccess } from '@/lib/queries';
import { font, spacing } from '@/lib/theme';
import type { Booking, FacilityAvailability } from '@/lib/types';

const DATES = upcomingDates(14);

export default function ManualBookingScreen() {
  const facilityId = Number(useLocalSearchParams<{ facilityId: string }>().facilityId);
  const queryClient = useQueryClient();
  const { user } = useAuth();
  // Any front-desk staff can book a walk-in; booking for an account needs manage-bookings.
  const canBookAccounts = useFacilityAccess(facilityId, hasRole(user, 'admin')).can('manage-bookings');
  const [date, setDate] = useState(DATES[0]);
  const [selection, setSelection] = useState<SlotSelection | null>(null);
  const [customerType, setCustomerType] = useState<'guest' | 'account'>('guest');
  const [customer, setCustomer] = useState({ guest_name: '', guest_phone: '', customer_email: '', notes: '' });

  const availability = useQuery({
    queryKey: ['availability', facilityId, date, null],
    queryFn: async () => (await api.get<FacilityAvailability>(`/facilities/${facilityId}/availability`, { date })).data,
  });

  const picked = selectedSlots(availability.data?.courts ?? [], selection);

  const book = useMutation({
    mutationFn: async () => {
      if (!picked) throw new Error('Pick a time first.');

      return (
        await api.post<Booking>(`/facilities/${facilityId}/bookings`, {
          court_id: picked.court.id,
          start_at: picked.slots[0].start_at,
          end_at: picked.slots[picked.slots.length - 1].end_at,
          notes: customer.notes.trim() || undefined,
          ...(customerType === 'guest'
            ? { guest_name: customer.guest_name.trim(), guest_phone: customer.guest_phone.trim() || undefined }
            : { customer_email: customer.customer_email.trim() }),
        })
      ).data;
    },
    onSuccess: (booking) => {
      queryClient.invalidateQueries({ queryKey: ['facility-bookings', facilityId] });
      queryClient.invalidateQueries({ queryKey: ['availability'] });
      Alert.alert('Booked', `${booking.booking_number} is confirmed.`);
      router.back();
    },
    onError: (error) => {
      if (error instanceof ApiError && error.status === 409) {
        setSelection(null);
        availability.refetch();
      }
    },
  });

  const errors = fieldErrors(book.error);
  const customerReady = customerType === 'guest' ? !!customer.guest_name.trim() : !!customer.customer_email.trim();
  const set = (key: keyof typeof customer) => (value: string) => setCustomer((c) => ({ ...c, [key]: value }));

  return (
    <Screen
      footer={
        <>
          {picked ? (
            <Text style={font.body}>
              {picked.court.name} · {formatDate(date)} · {formatTimeRange(picked.slots[0].start_at, picked.slots[picked.slots.length - 1].end_at)} ·{' '}
              {peso(slotsTotal(picked.slots))}
            </Text>
          ) : null}
          <Button title="Book and confirm" onPress={() => book.mutate()} loading={book.isPending} disabled={!picked || !customerReady} />
        </>
      }
    >
      <Notice message={book.isError && !errors.guest_name && !errors.customer_email ? errorMessage(book.error) : null} />

      <SectionTitle>Customer</SectionTitle>
      <ChipRow>
        <Chip label="Walk-in guest" selected={customerType === 'guest'} onPress={() => setCustomerType('guest')} />
        {canBookAccounts ? <Chip label="Has an account" selected={customerType === 'account'} onPress={() => setCustomerType('account')} /> : null}
      </ChipRow>
      {customerType === 'guest' ? (
        <View style={styles.fields}>
          <TextField label="Name" value={customer.guest_name} onChangeText={set('guest_name')} error={errors.guest_name} />
          <TextField label="Mobile number (optional)" value={customer.guest_phone} onChangeText={set('guest_phone')} keyboardType="phone-pad" error={errors.guest_phone} />
        </View>
      ) : (
        <TextField
          label="Account email"
          value={customer.customer_email}
          onChangeText={set('customer_email')}
          autoCapitalize="none"
          keyboardType="email-address"
          error={errors.customer_email}
        />
      )}

      <SectionTitle>Time</SectionTitle>
      <DateStrip
        dates={DATES}
        selected={date}
        onSelect={(d) => {
          setDate(d);
          setSelection(null);
        }}
      />
      {availability.isPending ? (
        <LoadingView />
      ) : availability.isError ? (
        <ErrorView message={errorMessage(availability.error)} onRetry={() => availability.refetch()} />
      ) : availability.data.courts.every((court) => court.slots.length === 0) ? (
        <EmptyState icon="moon-outline" title="Closed on this day" />
      ) : (
        <SlotPicker courts={availability.data.courts} selection={selection} onChange={setSelection} />
      )}

      <TextField label="Note (optional)" value={customer.notes} onChangeText={set('notes')} maxLength={500} />
    </Screen>
  );
}

const styles = StyleSheet.create({ fields: { gap: spacing.md } });
