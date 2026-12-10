import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Stack, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { Alert, StyleSheet, Text, View } from 'react-native';

import { Button, Card, Chip, ChipRow, EmptyState, ErrorView, LoadingView, Notice, Screen, SectionTitle, TextField } from '@/components/ui';
import { api, errorMessage, fieldErrors } from '@/lib/api';
import { hasRole, useAuth } from '@/lib/auth';
import { formatTime, peso, WEEKDAYS, WEEKDAYS_SHORT } from '@/lib/format';
import { useFacilityAccess } from '@/lib/queries';
import { colors, font, spacing } from '@/lib/theme';
import type { Court, PricingRule } from '@/lib/types';

function describe(rule: PricingRule): string {
  const day = rule.day_of_week ? WEEKDAYS[rule.day_of_week] : 'Every day';
  const time = rule.start_time ? `${formatTime(rule.start_time)} – ${formatTime(rule.end_time)}` : 'all day';
  const season = rule.effective_from || rule.effective_until ? ` · ${rule.effective_from ?? '…'} to ${rule.effective_until ?? '…'}` : '';

  return `${day}, ${time}${season}`;
}

const EMPTY = { name: '', price: '', day_of_week: null as number | null, start_time: '', end_time: '' };

export default function PricingScreen() {
  const courtId = Number(useLocalSearchParams<{ courtId: string }>().courtId);
  const { user } = useAuth();
  const queryClient = useQueryClient();
  const [form, setForm] = useState(EMPTY);

  const court = useQuery({
    queryKey: ['court', courtId],
    queryFn: async () => (await api.get<Court>(`/courts/${courtId}`)).data,
  });
  const access = useFacilityAccess(court.data?.facility_id ?? 0, hasRole(user, 'admin'));
  const canEdit = !!court.data && access.can('manage-pricing');

  const rules = useQuery({
    queryKey: ['pricing-rules', courtId],
    queryFn: async () => (await api.get<PricingRule[]>(`/courts/${courtId}/pricing-rules`)).data,
  });

  const refresh = () => {
    queryClient.invalidateQueries({ queryKey: ['pricing-rules', courtId] });
    queryClient.invalidateQueries({ queryKey: ['availability'] });
  };

  const add = useMutation({
    mutationFn: () =>
      api.post(`/courts/${courtId}/pricing-rules`, {
        name: form.name.trim(),
        price: form.price,
        day_of_week: form.day_of_week,
        start_time: form.start_time || null,
        end_time: form.end_time || null,
      }),
    onSuccess: () => {
      setForm(EMPTY);
      refresh();
    },
  });

  const remove = useMutation({
    mutationFn: (rule: PricingRule) => api.delete(`/courts/${courtId}/pricing-rules/${rule.id}`),
    onSuccess: refresh,
    onError: (error) => Alert.alert("Couldn't delete the price", errorMessage(error)),
  });

  if (rules.isPending || court.isPending) return <LoadingView />;
  if (rules.isError || court.isError) {
    return <ErrorView message={errorMessage(rules.error ?? court.error)} onRetry={() => { rules.refetch(); court.refetch(); }} />;
  }

  const errors = fieldErrors(add.error);
  const set = (key: 'name' | 'price' | 'start_time' | 'end_time') => (value: string) => setForm((f) => ({ ...f, [key]: value }));

  return (
    <>
      <Stack.Screen options={{ title: `${court.data.name} prices` }} />
      <Screen refreshing={rules.isRefetching} onRefresh={() => rules.refetch()}>
        <Text style={font.small}>
          Each hour uses the most specific price that matches: a day and time, then a day, then a time, then the base price.
        </Text>

        {rules.data.length === 0 ? (
          <EmptyState icon="pricetag-outline" title="No prices yet" message="Customers can't book this court until it has a price." />
        ) : (
          rules.data.map((rule) => (
            <Card key={rule.id}>
              <View style={styles.row}>
                <View style={styles.flex}>
                  <Text style={font.heading}>{rule.name}</Text>
                  <Text style={font.small}>
                    {describe(rule)}
                    {rule.is_active ? '' : ' · off'}
                  </Text>
                </View>
                <Text style={styles.price}>{peso(rule.price)}</Text>
              </View>
              {canEdit ? (
                <Button
                  title="Delete"
                  variant="ghost"
                  compact
                  icon="trash-outline"
                  onPress={() =>
                    Alert.alert(`Delete "${rule.name}"?`, undefined, [
                      { text: 'Keep', style: 'cancel' },
                      { text: 'Delete', style: 'destructive', onPress: () => remove.mutate(rule) },
                    ])
                  }
                />
              ) : null}
            </Card>
          ))
        )}

        {canEdit ? (
          <>
            <SectionTitle>Add a price</SectionTitle>
            <Notice message={add.isError && !Object.keys(errors).length ? errorMessage(add.error) : null} />
            <TextField label="Name" placeholder="e.g. Base price, Weekday evening" value={form.name} onChangeText={set('name')} error={errors.name} />
            <TextField
              label="Price per hour (₱)"
              value={form.price}
              onChangeText={(price) => set('price')(price.replace(/[^\d.]/g, ''))}
              keyboardType="decimal-pad"
              error={errors.price}
            />
            <Text style={styles.label}>Day</Text>
            <ChipRow>
              <Chip label="Every day" selected={form.day_of_week === null} onPress={() => setForm((f) => ({ ...f, day_of_week: null }))} />
              {[1, 2, 3, 4, 5, 6, 7].map((day) => (
                <Chip
                  key={day}
                  label={WEEKDAYS_SHORT[day]}
                  selected={form.day_of_week === day}
                  onPress={() => setForm((f) => ({ ...f, day_of_week: day }))}
                />
              ))}
            </ChipRow>
            <View style={styles.row}>
              <View style={styles.flex}>
                <TextField label="From (optional)" placeholder="18:00" value={form.start_time} onChangeText={set('start_time')} maxLength={5} error={errors.start_time} />
              </View>
              <View style={styles.flex}>
                <TextField label="Until" placeholder="22:00" value={form.end_time} onChangeText={set('end_time')} maxLength={5} error={errors.end_time} />
              </View>
            </View>
            <Text style={font.small}>Leave the times empty for all day. Use 24-hour HH:MM.</Text>
            <Button title="Add price" icon="add" onPress={() => add.mutate()} loading={add.isPending} disabled={!form.name || !form.price} />
          </>
        ) : null}
      </Screen>
    </>
  );
}

const styles = StyleSheet.create({
  flex: { flex: 1 },
  row: { flexDirection: 'row', alignItems: 'center', gap: spacing.md },
  price: { fontSize: 17, fontWeight: '700', color: colors.text },
  label: { fontSize: 14, fontWeight: '500', color: colors.text },
});
