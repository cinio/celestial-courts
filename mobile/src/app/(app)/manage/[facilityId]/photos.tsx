import { useMutation, useQueryClient } from '@tanstack/react-query';
import { useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { Image, Pressable, StyleSheet, Text, View } from 'react-native';

import { Alert } from '@/lib/alert';
import { PhotoViewer, type ViewerState } from '@/components/PhotoViewer';
import { Button, Card, EmptyState, ErrorView, LoadingView, Notice, Screen } from '@/components/ui';
import { api, errorMessage } from '@/lib/api';
import { imageUrl } from '@/lib/format';
import { pickPhoto } from '@/lib/photos';
import { useFacility } from '@/lib/queries';
import { colors, font, radius, spacing } from '@/lib/theme';
import type { FacilityImage } from '@/lib/types';

/**
 * The facility's gallery (owner only). The cover photo is shown first and
 * on search results; the first upload becomes the cover.
 */
export default function PhotosScreen() {
  const facilityId = Number(useLocalSearchParams<{ facilityId: string }>().facilityId);
  const queryClient = useQueryClient();
  const facility = useFacility(facilityId);
  const [viewer, setViewer] = useState<ViewerState>(null);

  const refresh = () => {
    queryClient.invalidateQueries({ queryKey: ['facility', facilityId] });
    // My facilities and search results show the cover.
    queryClient.invalidateQueries({ queryKey: ['facilities'] });
  };

  const add = useMutation({
    mutationFn: async () => {
      const photo = await pickPhoto();

      return photo ? api.upload<FacilityImage>(`/facilities/${facilityId}/images`, photo) : null;
    },
    onSuccess: refresh,
  });

  const makeCover = useMutation({
    mutationFn: (image: FacilityImage) => api.put<FacilityImage>(`/facilities/${facilityId}/images/${image.id}`, { is_primary: true }),
    onSuccess: refresh,
    onError: (error) => Alert.alert("Couldn't change the cover", errorMessage(error)),
  });

  const remove = useMutation({
    mutationFn: (image: FacilityImage) => api.delete(`/facilities/${facilityId}/images/${image.id}`),
    onSuccess: refresh,
    onError: (error) => Alert.alert("Couldn't delete the photo", errorMessage(error)),
  });

  if (facility.isPending) return <LoadingView />;
  if (facility.isError) return <ErrorView message={errorMessage(facility.error)} onRetry={() => facility.refetch()} />;

  const images = facility.data.images ?? [];
  const busy = makeCover.isPending || remove.isPending;

  const confirmRemove = (image: FacilityImage) =>
    Alert.alert('Delete this photo?', image.is_primary && images.length > 1 ? 'The next photo becomes the cover.' : undefined, [
      { text: 'Keep it', style: 'cancel' },
      { text: 'Delete', style: 'destructive', onPress: () => remove.mutate(image) },
    ]);

  return (
    <Screen
      refreshing={facility.isRefetching}
      onRefresh={() => facility.refetch()}
      footer={<Button title="Add a photo" icon="image-outline" onPress={() => add.mutate()} loading={add.isPending} />}
    >
      <Notice message={add.isError ? errorMessage(add.error) : null} />

      {images.length === 0 ? (
        <EmptyState
          icon="images-outline"
          title="No photos yet"
          message="Facilities with photos stand out in search. Add a few of the courts, the entrance and the amenities."
        />
      ) : (
        <>
          <Text style={font.small}>The cover shows first and on search results. JPEG, PNG or WebP, up to 5 MB.</Text>
          {images.map((image, index) => (
            <Card key={image.id} style={styles.card}>
              <Pressable
                onPress={() => setViewer({ photos: images.map((i) => ({ url: i.url, caption: i.alt_text })), index })}
                accessibilityRole="imagebutton"
                accessibilityLabel={`View ${image.alt_text ?? 'facility photo'}`}
              >
                <Image source={{ uri: imageUrl(image.url) }} style={styles.image} />
              </Pressable>
              {image.is_primary ? <Text style={styles.cover}>Cover</Text> : null}
              <View style={styles.actions}>
                {!image.is_primary ? (
                  <Button
                    title="Make cover"
                    icon="star-outline"
                    variant="secondary"
                    compact
                    disabled={busy}
                    loading={makeCover.isPending && makeCover.variables?.id === image.id}
                    onPress={() => makeCover.mutate(image)}
                  />
                ) : null}
                <Button
                  title="Delete"
                  icon="trash-outline"
                  variant="ghost"
                  compact
                  disabled={busy}
                  loading={remove.isPending && remove.variables?.id === image.id}
                  onPress={() => confirmRemove(image)}
                />
              </View>
            </Card>
          ))}
        </>
      )}
      <PhotoViewer state={viewer} onClose={() => setViewer(null)} />
    </Screen>
  );
}

const styles = StyleSheet.create({
  card: { padding: 0, overflow: 'hidden' },
  image: { width: '100%', aspectRatio: 16 / 10, backgroundColor: colors.border },
  cover: {
    position: 'absolute',
    top: spacing.sm,
    left: spacing.sm,
    fontSize: 12,
    fontWeight: '700',
    color: '#fff',
    backgroundColor: colors.primary,
    borderRadius: radius.pill,
    paddingHorizontal: spacing.sm,
    paddingVertical: 2,
    overflow: 'hidden',
  },
  actions: { flexDirection: 'row', justifyContent: 'flex-end', gap: spacing.sm, padding: spacing.md },
});
