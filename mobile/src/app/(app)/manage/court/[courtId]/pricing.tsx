import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Stack, useLocalSearchParams } from 'expo-router';
import { useEffect, useRef, useState } from 'react';
import { StyleSheet, Text, View } from 'react-native';

import { Alert } from '@/lib/alert';
import { Button, Card, Chip, ChipRow, EmptyState, ErrorView, FieldError, LoadingView, Notice, Screen, SectionTitle, SwitchRow, TextField, type TextFieldHandle } from '@/components/ui';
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

interface PriceValues {
  name: string;
  price: string;
  day_of_week: number | null;
  start_time: string;
  end_time: string;
  is_active: boolean;
}

const EMPTY: PriceValues = { name: '', price: '', day_of_week: null, start_time: '', end_time: '', is_active: true };

const valuesOf = (rule: PricingRule): PriceValues => ({
  name: rule.name,
  price: String(Number(rule.price)),
  day_of_week: rule.day_of_week,
  start_time: rule.start_time?.slice(0, 5) ?? '',
  end_time: rule.end_time?.slice(0, 5) ?? '',
  is_active: rule.is_active,
});

/** "6", "6:00", "600", "18:30" -> "06:00", "18:30"; anything else as typed (the API explains). */
function normalizeTime(value: string): string {
  const text = value.trim();
  const match = text.match(/^(\d{1,2})(?::?(\d{2}))?$/);

  if (!match) return text;

  const hour = Number(match[1]);
  const minute = match[2] ?? '00';

  return hour <= 24 && Number(minute) < 60 ? `${String(hour).padStart(2, '0')}:${minute}` : text;
}

/** A name from the day and times when none is given: "Base price", "Sunday", "Sunday 6:00 AM – 8:00 AM". */
function autoName(values: PriceValues): string {
  const start = normalizeTime(values.start_time);
  const end = normalizeTime(values.end_time);
  const day = values.day_of_week ? WEEKDAYS[values.day_of_week] : '';
  const time = start && end ? `${formatTime(start)} – ${formatTime(end)}` : '';

  return [day, time].filter(Boolean).join(' ') || 'Base price';
}

const payload = (values: PriceValues) => ({
  name: values.name.trim() || autoName(values),
  price: values.price,
  day_of_week: values.day_of_week,
  start_time: normalizeTime(values.start_time) || null,
  end_time: normalizeTime(values.end_time) || null,
  is_active: values.is_active,
});

export default function PricingScreen() {
  const courtId = Number(useLocalSearchParams<{ courtId: string }>().courtId);
  const { user } = useAuth();
  const queryClient = useQueryClient();
  const [editingId, setEditingId] = useState<number | null>(null);
  // Remounts the add form after a save, so it starts empty again.
  const [addKey, setAddKey] = useState(0);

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
    mutationFn: (values: PriceValues) => api.post(`/courts/${courtId}/pricing-rules`, payload(values)),
    onSuccess: () => {
      setAddKey((key) => key + 1);
      refresh();
    },
  });

  const save = useMutation({
    mutationFn: ({ rule, values }: { rule: PricingRule; values: PriceValues }) => api.put(`/courts/${courtId}/pricing-rules/${rule.id}`, payload(values)),
    onSuccess: () => {
      setEditingId(null);
      refresh();
    },
  });

  const toggle = useMutation({
    mutationFn: (rule: PricingRule) => api.put(`/courts/${courtId}/pricing-rules/${rule.id}`, { is_active: !rule.is_active }),
    onSuccess: refresh,
    onError: (error) => Alert.alert("Couldn't turn the price on", errorMessage(error)),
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

  const startEditing = (rule: PricingRule) => {
    save.reset();
    setEditingId(rule.id);
  };

  return (
    <>
      <Stack.Screen options={{ title: `${court.data.name} prices` }} />
      <Screen refreshing={rules.isRefetching} onRefresh={() => rules.refetch()}>
        <Text style={font.small}>
          Each hour uses the most specific price that matches: a day and time, then a day, then a time, then the base price. Two prices of the
          same kind can’t cover the same hours: edit the one that’s there, or turn it off.
        </Text>

        {rules.data.length === 0 ? (
          <EmptyState icon="pricetag-outline" title="No prices yet" message="Customers can't book this court until it has a price." />
        ) : (
          rules.data.map((rule) =>
            editingId === rule.id ? (
              <Card key={rule.id}>
                <Text style={font.heading}>Edit “{rule.name}”</Text>
                <PriceForm
                  initial={valuesOf(rule)}
                  submitLabel="Save"
                  showActive
                  saving={save.isPending}
                  error={save.error}
                  onSubmit={(values) => save.mutate({ rule, values })}
                  onCancel={() => setEditingId(null)}
                />
              </Card>
            ) : (
              <Card key={rule.id} style={!rule.is_active && styles.off}>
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
                  <View style={styles.actions}>
                    <Button title="Edit" variant="secondary" compact icon="create-outline" onPress={() => startEditing(rule)} />
                    <Button
                      title={rule.is_active ? 'Turn off' : 'Turn on'}
                      variant="ghost"
                      compact
                      loading={toggle.isPending && toggle.variables?.id === rule.id}
                      onPress={() => toggle.mutate(rule)}
                    />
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
                  </View>
                ) : null}
              </Card>
            ),
          )
        )}

        {canEdit ? (
          <>
            <SectionTitle>Add a price</SectionTitle>
            <PriceForm key={addKey} initial={EMPTY} submitLabel="Add price" saving={add.isPending} error={add.error} onSubmit={(values) => add.mutate(values)} />
          </>
        ) : null}
      </Screen>
    </>
  );
}

type Field = 'name' | 'price' | 'day' | 'start_time' | 'end_time';
type FieldErrors = Partial<Record<Field, string>>;

/** The API's 422 as errors on the fields they belong to. */
function serverErrors(error: unknown, form: PriceValues): FieldErrors {
  const errors = fieldErrors(error);
  const result: FieldErrors = {
    name: errors.name,
    price: errors.price,
    day: errors.day_of_week,
    start_time: errors.start_time,
    end_time: errors.end_time,
  };

  // An overlap comes back on start_time. All-day prices overlap by day, so point at the day.
  if (errors.start_time?.includes('overlaps') && !form.start_time.trim()) {
    result.day = errors.start_time;
    result.start_time = undefined;
  }

  return result;
}

function PriceForm({
  initial,
  submitLabel,
  showActive,
  saving,
  error,
  onSubmit,
  onCancel,
}: {
  initial: PriceValues;
  submitLabel: string;
  showActive?: boolean;
  saving: boolean;
  error: unknown;
  onSubmit: (values: PriceValues) => void;
  onCancel?: () => void;
}) {
  const [form, setForm] = useState(initial);
  const [shown, setShown] = useState<FieldErrors>({});
  const [lastError, setLastError] = useState<unknown>(null);
  const priceRef = useRef<TextFieldHandle>(null);
  const startRef = useRef<TextFieldHandle>(null);
  const endRef = useRef<TextFieldHandle>(null);
  const nameRef = useRef<TextFieldHandle>(null);

  // A new answer from the API replaces what's shown.
  if (error !== lastError) {
    setLastError(error);
    setShown(error ? serverErrors(error, form) : {});
  }

  // Take the user to the first field with a problem.
  const focusFirst = (errors: FieldErrors) => {
    const first = (['name', 'price', 'start_time', 'end_time'] as const).find((field) => errors[field]);
    if (first) ({ name: nameRef, price: priceRef, start_time: startRef, end_time: endRef } as const)[first].current?.focus();
  };

  useEffect(() => {
    if (error) focusFirst(serverErrors(error, form));
    // Only when a new error arrives.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [error]);

  const update = (field: Field, change: Partial<PriceValues>) => {
    setForm((f) => ({ ...f, ...change }));
    // Editing a field clears its error (a time range clears both ends).
    setShown((errors) => {
      const next = { ...errors, [field]: undefined };
      if (field === 'start_time' || field === 'end_time') {
        next.start_time = undefined;
        next.end_time = undefined;
      }
      return next;
    });
  };

  const submit = () => {
    const errors: FieldErrors = {};
    const hasStart = form.start_time.trim() !== '';
    const hasEnd = form.end_time.trim() !== '';

    if (!form.price) errors.price = 'Enter the price per hour.';
    else if (Number.isNaN(Number(form.price))) errors.price = 'Enter a number, like 350 or 350.50.';
    if (hasStart && !hasEnd) errors.end_time = 'Enter when this price ends, or clear From for all day.';
    if (hasEnd && !hasStart) errors.start_time = 'Enter when this price starts, or clear Until for all day.';

    setShown(errors);

    if (Object.values(errors).some(Boolean)) {
      focusFirst(errors);
      return;
    }

    onSubmit(form);
  };

  const fieldProblem = Object.values(shown).some(Boolean);
  const general = error && !fieldProblem && !Object.keys(fieldErrors(error)).length ? errorMessage(error) : null;

  return (
    <View style={styles.form}>
      <TextField
        ref={nameRef}
        label="Name (optional)"
        placeholder="Named from the day and time if empty"
        value={form.name}
        onChangeText={(name) => update('name', { name })}
        error={shown.name}
      />
      <TextField
        ref={priceRef}
        label="Price per hour (₱)"
        placeholder="350"
        value={form.price}
        onChangeText={(price) => update('price', { price: price.replace(/[^\d.]/g, '') })}
        keyboardType="decimal-pad"
        error={shown.price}
      />
      <Text style={[styles.label, shown.day && styles.labelError]}>Day</Text>
      <View style={[styles.chips, shown.day && styles.chipsError]}>
        <ChipRow>
          <Chip label="Every day" selected={form.day_of_week === null} onPress={() => update('day', { day_of_week: null })} />
          {[1, 2, 3, 4, 5, 6, 7].map((day) => (
            <Chip key={day} label={WEEKDAYS_SHORT[day]} selected={form.day_of_week === day} onPress={() => update('day', { day_of_week: day })} />
          ))}
        </ChipRow>
      </View>
      <FieldError message={shown.day} />
      <View style={styles.timeRow}>
        <View style={styles.flex}>
          <TextField
            ref={startRef}
            label="From (optional)"
            placeholder="e.g. 18:00"
            value={form.start_time}
            onChangeText={(start_time) => update('start_time', { start_time })}
            maxLength={5}
            invalid={!!shown.start_time}
          />
        </View>
        <View style={styles.flex}>
          <TextField
            ref={endRef}
            label="Until"
            placeholder="e.g. 22:00"
            value={form.end_time}
            onChangeText={(end_time) => update('end_time', { end_time })}
            maxLength={5}
            invalid={!!shown.end_time}
          />
        </View>
      </View>
      {/* Under both time fields: an overlap or a missing end is about the range. */}
      <FieldError message={shown.start_time ?? shown.end_time} />
      <Text style={font.small}>Leave the times empty for all day. 24-hour time: 6, 6:00 or 18:30.</Text>
      {showActive ? <SwitchRow label="Price is on" value={form.is_active} onValueChange={(is_active) => setForm((f) => ({ ...f, is_active }))} /> : null}
      {fieldProblem ? <Notice tone="danger" message="Check the field marked in red above." /> : <Notice message={general} />}
      <View style={styles.actions}>
        <Button title={submitLabel} icon={onCancel ? 'checkmark' : 'add'} onPress={submit} loading={saving} />
        {onCancel ? <Button title="Cancel" variant="ghost" onPress={onCancel} /> : null}
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  flex: { flex: 1 },
  row: { flexDirection: 'row', alignItems: 'center', gap: spacing.md },
  actions: { flexDirection: 'row', flexWrap: 'wrap', gap: spacing.sm, marginTop: spacing.xs },
  form: { gap: spacing.md },
  off: { opacity: 0.6 },
  price: { fontSize: 17, fontWeight: '700', color: colors.text },
  label: { fontSize: 14, fontWeight: '500', color: colors.text },
  labelError: { color: colors.danger },
  timeRow: { flexDirection: 'row', alignItems: 'flex-start', gap: spacing.md },
  chips: { borderRadius: 10, borderWidth: 2, borderColor: 'transparent', padding: 2 },
  chipsError: { borderColor: colors.danger, backgroundColor: colors.dangerSoft },
});
