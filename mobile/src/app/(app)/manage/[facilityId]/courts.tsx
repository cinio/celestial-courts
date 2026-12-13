import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { StyleSheet, Switch, Text, View } from 'react-native';

import { Alert } from '@/lib/alert';
import { CourtPhoto } from '@/components/CourtPhoto';
import { PhotoViewer, type ViewerState } from '@/components/PhotoViewer';
import { Button, Card, Chip, ChipRow, EmptyState, ErrorView, LoadingView, Notice, Screen, SectionTitle, TextField } from '@/components/ui';
import { api, errorMessage, fieldErrors } from '@/lib/api';
import { hasRole, useAuth } from '@/lib/auth';
import { pickPhoto } from '@/lib/photos';
import { useFacilityAccess, useSports } from '@/lib/queries';
import { colors, font, spacing } from '@/lib/theme';
import type { Court } from '@/lib/types';

export default function CourtsScreen() {
  const facilityId = Number(useLocalSearchParams<{ facilityId: string }>().facilityId);
  const { user } = useAuth();
  const queryClient = useQueryClient();
  const access = useFacilityAccess(facilityId, hasRole(user, 'admin'));
  const sports = useSports();
  const canEdit = access.can('manage-courts');

  const courts = useQuery({
    queryKey: ['courts', facilityId],
    queryFn: async () => (await api.get<Court[]>(`/facilities/${facilityId}/courts`)).data,
  });

  const [viewer, setViewer] = useState<ViewerState>(null);
  const [form, setForm] = useState({ name: '', court_number: '', sport_id: null as number | null });

  const refresh = () => {
    queryClient.invalidateQueries({ queryKey: ['courts', facilityId] });
    queryClient.invalidateQueries({ queryKey: ['facility', facilityId] });
  };

  const add = useMutation({
    mutationFn: () =>
      api.post<Court>(`/facilities/${facilityId}/courts`, {
        name: form.name.trim(),
        sport_id: form.sport_id,
        court_number: form.court_number ? Number(form.court_number) : null,
      }),
    onSuccess: () => {
      setForm((f) => ({ ...f, name: '', court_number: '' }));
      refresh();
    },
  });

  const toggle = useMutation({
    mutationFn: (court: Court) =>
      api.put<Court>(`/courts/${court.id}`, {
        name: court.name,
        sport_id: court.sport_id,
        court_number: court.court_number,
        description: court.description,
        is_active: !court.is_active,
      }),
    onSuccess: refresh,
    onError: (error) => Alert.alert("Couldn't update the court", errorMessage(error)),
  });

  // One photo per court: picking a new one replaces the old.
  const setPhoto = useMutation({
    mutationFn: async (court: Court) => {
      const photo = await pickPhoto();

      return photo ? api.upload<Court>(`/courts/${court.id}/image`, photo) : null;
    },
    onSuccess: refresh,
    onError: (error) => Alert.alert("Couldn't save the photo", errorMessage(error)),
  });

  const removePhoto = useMutation({
    mutationFn: (court: Court) => api.delete<Court>(`/courts/${court.id}/image`),
    onSuccess: refresh,
    onError: (error) => Alert.alert("Couldn't remove the photo", errorMessage(error)),
  });

  const photoBusy = setPhoto.isPending || removePhoto.isPending;

  const confirmRemovePhoto = (court: Court) =>
    Alert.alert(`Remove the photo of ${court.name}?`, undefined, [
      { text: 'Keep it', style: 'cancel' },
      { text: 'Remove', style: 'destructive', onPress: () => removePhoto.mutate(court) },
    ]);

  if (courts.isPending) return <LoadingView />;
  if (courts.isError) return <ErrorView message={errorMessage(courts.error)} onRetry={() => courts.refetch()} />;

  const errors = fieldErrors(add.error);

  return (
    <Screen refreshing={courts.isRefetching} onRefresh={() => courts.refetch()}>
      {courts.data.length === 0 ? (
        <EmptyState icon="grid-outline" title="No courts yet" message={canEdit ? 'Add your first court below.' : undefined} />
      ) : (
        courts.data.map((court) => (
          <Card key={court.id}>
            <View style={styles.row}>
              <CourtPhoto
                url={court.image_url}
                size={52}
                label={court.name}
                onPress={() => setViewer({ photos: [{ url: court.image_url!, caption: court.name }], index: 0 })}
              />
              <View style={styles.flex}>
                <Text style={font.heading}>{court.name}</Text>
                <Text style={font.small}>
                  {court.sport?.name ?? 'Sport'}
                  {court.court_number ? ` · #${court.court_number}` : ''}
                  {court.is_active ? '' : ' · Closed to bookings'}
                </Text>
              </View>
              {canEdit ? (
                <Switch
                  value={court.is_active}
                  onValueChange={() => toggle.mutate(court)}
                  disabled={toggle.isPending}
                  trackColor={{ true: colors.primary }}
                  accessibilityLabel={`${court.name} open for bookings`}
                />
              ) : null}
            </View>
            <View style={styles.actions}>
              <Button
                title={access.can('manage-pricing') ? 'Set prices' : 'View prices'}
                icon="pricetag-outline"
                variant="secondary"
                compact
                style={styles.flex}
                onPress={() => router.push(`/manage/court/${court.id}/pricing`)}
              />
              {canEdit ? (
                <Button
                  title={court.image_url ? 'Change photo' : 'Add photo'}
                  icon="camera-outline"
                  variant="secondary"
                  compact
                  style={styles.flex}
                  disabled={photoBusy}
                  loading={setPhoto.isPending && setPhoto.variables?.id === court.id}
                  onPress={() => setPhoto.mutate(court)}
                />
              ) : null}
            </View>
            {canEdit && court.image_url ? (
              <Button
                title="Remove photo"
                variant="ghost"
                compact
                disabled={photoBusy}
                loading={removePhoto.isPending && removePhoto.variables?.id === court.id}
                onPress={() => confirmRemovePhoto(court)}
              />
            ) : null}
          </Card>
        ))
      )}

      {canEdit ? (
        <>
          <SectionTitle>Add a court</SectionTitle>
          <Notice message={add.isError && !Object.keys(errors).length ? errorMessage(add.error) : null} />
          <Text style={styles.label}>Sport</Text>
          <ChipRow>
            {sports.data?.map((sport) => (
              <Chip key={sport.id} label={sport.name} selected={form.sport_id === sport.id} onPress={() => setForm((f) => ({ ...f, sport_id: sport.id }))} />
            ))}
          </ChipRow>
          {errors.sport_id ? <Text style={styles.error}>{errors.sport_id}</Text> : null}
          <TextField label="Court name" placeholder="e.g. Court 1" value={form.name} onChangeText={(name) => setForm((f) => ({ ...f, name }))} error={errors.name} />
          <TextField
            label="Court number (optional)"
            value={form.court_number}
            onChangeText={(court_number) => setForm((f) => ({ ...f, court_number: court_number.replace(/\D/g, '') }))}
            keyboardType="number-pad"
            error={errors.court_number}
          />
          <Button title="Add court" icon="add" onPress={() => add.mutate()} loading={add.isPending} disabled={!form.name || !form.sport_id} />
          <Text style={font.small}>A court needs opening hours and a price before customers can book it.</Text>
        </>
      ) : null}
      <PhotoViewer state={viewer} onClose={() => setViewer(null)} />
    </Screen>
  );
}

const styles = StyleSheet.create({
  flex: { flex: 1 },
  row: { flexDirection: 'row', alignItems: 'center', gap: spacing.md },
  actions: { flexDirection: 'row', gap: spacing.sm },
  label: { fontSize: 14, fontWeight: '500', color: colors.text },
  error: { color: colors.danger, fontSize: 13 },
});
