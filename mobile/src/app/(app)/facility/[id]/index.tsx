import { router, Stack, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { Image, Linking, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';

import { CourtPhoto } from '@/components/CourtPhoto';
import { PhotoViewer, type ViewerPhoto, type ViewerState } from '@/components/PhotoViewer';
import { Button, Card, Chip, ErrorView, InfoRow, LoadingView, Screen, SectionTitle } from '@/components/ui';
import { errorMessage } from '@/lib/api';
import { describeRefundRules } from '@/lib/booking';
import { formatTime, imageUrl, peso, WEEKDAYS } from '@/lib/format';
import { useFacility } from '@/lib/queries';
import { colors, font, radius, spacing } from '@/lib/theme';

export default function FacilityScreen() {
  const id = Number(useLocalSearchParams<{ id: string }>().id);
  const facility = useFacility(id);
  const [viewer, setViewer] = useState<ViewerState>(null);

  if (facility.isPending) return <LoadingView />;
  if (facility.isError) return <ErrorView message={errorMessage(facility.error)} onRetry={() => facility.refetch()} />;

  const f = facility.data;
  const courts = (f.courts ?? []).filter((court) => court.is_active);
  const hours = [...(f.operating_hours ?? [])].sort((a, b) => a.day_of_week - b.day_of_week);

  const galleryPhotos: ViewerPhoto[] = (f.images ?? []).map((image) => ({ url: image.url, caption: image.alt_text ?? f.name }));
  // Court photos open as their own set, so swiping goes court to court.
  const courtsWithPhotos = courts.filter((court) => court.image_url);
  const courtPhotos: ViewerPhoto[] = courtsWithPhotos.map((court) => ({
    url: court.image_url!,
    caption: [court.name, court.sport?.name].filter(Boolean).join(' · '),
  }));

  return (
    <>
      <Stack.Screen options={{ title: f.name }} />
      <Screen
        refreshing={facility.isRefetching}
        onRefresh={() => facility.refetch()}
        footer={
          <Button
            title={courts.length ? 'Check availability' : 'No courts to book yet'}
            icon="calendar-outline"
            disabled={!courts.length || !f.is_active}
            onPress={() => router.push(`/facility/${f.id}/book`)}
          />
        }
      >
        {f.images?.length ? (
          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.images}>
            {f.images.map((image, index) => (
              <Pressable
                key={image.id}
                onPress={() => setViewer({ photos: galleryPhotos, index })}
                accessibilityRole="imagebutton"
                accessibilityLabel={`View photo ${index + 1} of ${f.images!.length}: ${image.alt_text ?? f.name}`}
              >
                <Image source={{ uri: imageUrl(image.url) }} style={styles.image} />
              </Pressable>
            ))}
          </ScrollView>
        ) : null}

        <View style={styles.header}>
          <Text style={font.title}>{f.name}</Text>
          {f.price_range ? <Text style={styles.price}>From {peso(f.price_range.min)}/hr</Text> : null}
          {f.sports?.length ? (
            <View style={styles.wrap}>
              {f.sports.map((sport) => (
                <Chip key={sport.id} label={sport.name} />
              ))}
            </View>
          ) : null}
        </View>

        <Card>
          <InfoRow icon="location-outline">{[f.address, f.city, f.province].filter(Boolean).join(', ')}</InfoRow>
          {f.phone ? (
            <Text style={styles.link} onPress={() => Linking.openURL(`tel:${f.phone}`)}>
              Call {f.phone}
            </Text>
          ) : null}
          {f.latitude !== null && f.longitude !== null ? (
            <Text
              style={styles.link}
              onPress={() => Linking.openURL(`https://www.google.com/maps/search/?api=1&query=${f.latitude},${f.longitude}`)}
            >
              Open in Maps
            </Text>
          ) : null}
        </Card>

        {f.description ? <Text style={font.body}>{f.description}</Text> : null}

        {f.amenities?.length ? (
          <>
            <SectionTitle>Amenities</SectionTitle>
            <View style={styles.wrap}>
              {f.amenities.map((amenity) => (
                <Chip key={amenity.id} label={amenity.name} />
              ))}
            </View>
          </>
        ) : null}

        <SectionTitle>Courts</SectionTitle>
        <Card>
          {courts.length ? (
            courts.map((court) => (
              <View key={court.id} style={styles.court}>
                <CourtPhoto
                  url={court.image_url}
                  size={48}
                  label={court.name}
                  onPress={() => setViewer({ photos: courtPhotos, index: courtsWithPhotos.indexOf(court) })}
                />
                <View style={styles.flex}>
                  <Text style={font.body}>{court.name}</Text>
                  {court.sport ? <Text style={font.small}>{court.sport.name}</Text> : null}
                </View>
              </View>
            ))
          ) : (
            <Text style={font.small}>No courts yet.</Text>
          )}
        </Card>

        {hours.length ? (
          <>
            <SectionTitle>Opening hours</SectionTitle>
            <Card>
              {hours.map((day) => (
                <View key={day.id} style={styles.hourRow}>
                  <Text style={font.body}>{WEEKDAYS[day.day_of_week]}</Text>
                  <Text style={day.is_closed || !day.open_time ? styles.closed : font.body}>
                    {day.is_closed || !day.open_time ? 'Closed' : `${formatTime(day.open_time)} – ${formatTime(day.close_time)}`}
                  </Text>
                </View>
              ))}
            </Card>
          </>
        ) : null}

        <SectionTitle>Cancellation policy</SectionTitle>
        <Card>
          {describeRefundRules(f.cancellation_policy?.rules).map((line) => (
            <Text key={line} style={font.body}>
              • {line}
            </Text>
          ))}
          <Text style={font.small}>Pay online when you book: GCash, Maya, QR Ph or card. Unpaid bookings can always be cancelled.</Text>
        </Card>
      </Screen>
      <PhotoViewer state={viewer} onClose={() => setViewer(null)} />
    </>
  );
}

const styles = StyleSheet.create({
  images: { gap: spacing.sm },
  image: { width: 280, height: 170, borderRadius: radius.lg, backgroundColor: colors.border },
  header: { gap: spacing.sm },
  price: { fontSize: 16, fontWeight: '600', color: colors.primary },
  wrap: { flexDirection: 'row', flexWrap: 'wrap', gap: spacing.sm },
  link: { color: colors.primary, fontWeight: '600', fontSize: 15 },
  court: { flexDirection: 'row', alignItems: 'center', gap: spacing.md },
  flex: { flex: 1 },
  hourRow: { flexDirection: 'row', justifyContent: 'space-between' },
  closed: { fontSize: 15, color: colors.muted },
});
