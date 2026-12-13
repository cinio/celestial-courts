import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { router, useLocalSearchParams } from 'expo-router';
import { StyleSheet, Text, View } from 'react-native';
import { Ionicons } from '@expo/vector-icons';

import { Button, Card, ErrorView, InfoRow, LoadingView, Notice, Screen, SectionTitle } from '@/components/ui';
import { Alert } from '@/lib/alert';
import { api, ApiError, errorMessage } from '@/lib/api';
import { formatDate, formatTimeRange, peso, WEEKDAYS } from '@/lib/format';
import { colors, font, spacing } from '@/lib/theme';
import type { BookingSeries, SeriesPreview } from '@/lib/types';

/**
 * Before a weekly booking: every week with whether it's free and its price.
 * Taken weeks are left out when the customer books the rest.
 */
export default function WeeklyPreviewScreen() {
  const params = useLocalSearchParams<{ id: string; courtId: string; courtName: string; startAt: string; endAt: string; weeks: string; notes?: string }>();
  const queryClient = useQueryClient();
  const body = { court_id: Number(params.courtId), start_at: params.startAt, end_at: params.endAt, weeks: Number(params.weeks) };

  const preview = useQuery({
    queryKey: ['series-preview', body],
    queryFn: async () => (await api.post<SeriesPreview>('/booking-series/preview', body)).data,
  });

  const book = useMutation({
    mutationFn: async () =>
      api.post<{ series: BookingSeries; skipped: string[] }>('/booking-series', {
        ...body,
        notes: params.notes || undefined,
        skip_unavailable: true,
      }),
    onSuccess: ({ data }) => {
      queryClient.invalidateQueries({ queryKey: ['bookings'] });
      queryClient.invalidateQueries({ queryKey: ['booking-series'] });
      queryClient.invalidateQueries({ queryKey: ['availability'] });
      if (data.skipped.length) {
        Alert.alert('Some weeks were left out', data.skipped.join('\n'));
      }
      // Straight on to paying for all the weeks.
      router.replace({ pathname: '/weekly/[id]', params: { id: String(data.series.id), pay: '1' } });
    },
    onError: (error) => {
      if (error instanceof ApiError && error.status === 422) preview.refetch();
    },
  });

  if (preview.isPending) return <LoadingView />;
  if (preview.isError) return <ErrorView message={errorMessage(preview.error)} onRetry={() => preview.refetch()} />;

  const p = preview.data;
  const weekday = WEEKDAYS[((new Date(`${params.startAt.slice(0, 10)}T00:00:00`).getDay() + 6) % 7) + 1];
  const taken = p.weeks.length - p.available;

  return (
    <Screen
      refreshing={preview.isRefetching}
      onRefresh={() => preview.refetch()}
      footer={
        <>
          <Text style={font.body}>
            {p.available} of {p.weeks.length} weeks · <Text style={styles.total}>{peso(p.total)}</Text>
            <Text style={font.small}> in all, paid now in one payment</Text>
          </Text>
          <Button
            title={p.available === 0 ? 'No free weeks' : taken ? `Book and pay for the ${p.available} free weeks` : `Book and pay for ${p.available} weeks`}
            icon="card-outline"
            onPress={() => book.mutate()}
            loading={book.isPending}
            disabled={p.available === 0}
          />
        </>
      }
    >
      <Card>
        <Text style={font.title}>Every {weekday}</Text>
        <InfoRow icon="time-outline">{formatTimeRange(params.startAt, params.endAt)}</InfoRow>
        <InfoRow icon="tennisball-outline">{params.courtName}</InfoRow>
        <InfoRow icon="card-outline">Pay for every week now, in one payment: GCash, Maya, QR Ph or card.</InfoRow>
        <InfoRow icon="close-circle-outline">Cancel any week on its own, or all the weeks left, and get that week’s refund under the venue’s cancellation rules.</InfoRow>
      </Card>

      {taken ? <Notice tone="warning" message={`${taken} ${taken === 1 ? 'week is' : 'weeks are'} not free and will be left out.`} /> : null}
      <Notice message={book.isError ? errorMessage(book.error) : null} />

      <SectionTitle>Weeks</SectionTitle>
      <Card>
        {p.weeks.map((week) => (
          <View key={week.start_at} style={styles.week}>
            <Ionicons name={week.available ? 'checkmark-circle' : 'close-circle'} size={20} color={week.available ? colors.success : colors.danger} />
            <Text style={[font.body, styles.flex, !week.available && styles.taken]}>{formatDate(week.start_at.slice(0, 10), false)}</Text>
            <Text style={week.available ? font.body : font.small}>{week.available ? peso(week.price) : week.reason}</Text>
          </View>
        ))}
      </Card>
    </Screen>
  );
}

const styles = StyleSheet.create({
  flex: { flex: 1 },
  total: { fontSize: 17, fontWeight: '700' },
  week: { flexDirection: 'row', alignItems: 'center', gap: spacing.sm, paddingVertical: spacing.xs },
  taken: { color: colors.muted, textDecorationLine: 'line-through' },
});
